<?php

namespace App\Modules\Logistics\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Logistics\DTO\ShipmentGroupData;
use App\Modules\Logistics\Enums\GroupStatus;
use App\Modules\Logistics\Enums\ShipmentStatus;
use App\Modules\Logistics\Models\ShipmentGroupModel;
use App\Modules\Logistics\Models\ShipmentModel;
use App\Modules\Orders\Services\OrderProgressService;

/** Groupage : plusieurs expéditions voyagent ensemble et partagent le coût, au poids en avion, au volume sinon. */
final class GroupageService
{
    public function __construct(
        private readonly ShipmentGroupModel $groups,
        private readonly ShipmentModel $shipments,
        private readonly ShipmentService $shipmentService,
        private readonly OrderProgressService $orders,
        private readonly AuditService $audit,
    ) {
        if (! $groups->isInstalled()) {
            throw ApiException::conflict("Le groupage n'est pas encore activé : la migration M9 de la base de données est en attente.");
        }
    }

    public static function create(): self
    {
        return new self(model(ShipmentGroupModel::class), model(ShipmentModel::class), ShipmentService::create(), OrderProgressService::create(), AuditService::create());
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function page(?string $status, int $page, int $perPage): array
    {
        $result         = $this->groups->pageOfGroups($status, $page, $perPage);
        $result['rows'] = array_map(ShipmentGroupData::row(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function details(int $id): array
    {
        $row = $this->groups->findGroup($id) ?? throw ApiException::notFound('Groupage introuvable.');

        return ShipmentGroupData::row($row) + ['shipments' => array_map(ShipmentGroupData::member(...), $this->groups->members($id))];
    }

    /** @param array<string, mixed> $data */
    public function open(array $data, int $actorId): int
    {
        $row = $this->row($data);

        return $this->groups->atomic(function () use ($row, $actorId): int {
            $id = $this->groups->open(['created_by' => $actorId] + $row);
            $this->audit->record('shipment_group.created', 'shipment_group', $id, null, $row);

            return $id;
        });
    }

    /** @param array<string, mixed> $data */
    public function update(int $id, array $data): void
    {
        $row = $this->row($data);

        $this->groups->atomic(function () use ($id, $row): void {
            $before = $this->lockOpen($id);
            $this->groups->change($id, $row);
            $this->audit->record('shipment_group.updated', 'shipment_group', $id, array_intersect_key($before, $row), $row);
        });
    }

    public function addShipment(int $id, int $shipmentId): void
    {
        $this->shipmentService->find($shipmentId);

        $this->groups->atomic(function () use ($id, $shipmentId): void {
            $this->lockOpen($id);
            $shipment = $this->shipments->lock($shipmentId);

            if ($shipment['status'] !== ShipmentStatus::Preparing->value) {
                throw ApiException::conflict('Seule une expédition en préparation peut être groupée.');
            }

            if ($this->groups->groupOf($shipmentId) !== null) {
                throw ApiException::conflict("Cette expédition est déjà dans un groupage.");
            }

            $this->groups->addMember($id, $shipmentId);
            $this->audit->record('shipment_group.shipment_added', 'shipment_group', $id, null, ['shipment_id' => $shipmentId]);
        });
    }

    public function removeShipment(int $id, int $shipmentId): void
    {
        $this->groups->atomic(function () use ($id, $shipmentId): void {
            $this->lockOpen($id);
            $this->groups->removeMembers($id, $shipmentId);
            $this->audit->record('shipment_group.shipment_removed', 'shipment_group', $id, ['shipment_id' => $shipmentId]);
        });
    }

    /** Fige la liste et répartit le coût total entre les expéditions. */
    public function close(int $id, string $totalCost): void
    {
        $this->groups->atomic(function () use ($id, $totalCost): void {
            $group   = $this->lockOpen($id);
            $members = $this->groups->members($id);

            if ($members === []) {
                throw ApiException::conflict("Ajoutez au moins une expédition avant de clôturer.");
            }

            foreach (self::split($totalCost, $members, $group['transport_mode'] === 'air') as $shipmentId => $share) {
                $this->groups->setShare($shipmentId, $share);
                $this->shipments->change($shipmentId, [
                    'shipping_cost'       => $share,
                    'currency_code'       => $group['currency_code'],
                    'transport_mode'      => $group['transport_mode'],
                    'shipping_partner_id' => $group['shipping_partner_id'],
                ]);
            }

            $this->groups->change($id, ['status' => GroupStatus::Closed->value, 'total_cost' => Money::of($totalCost)]);
            $this->audit->record('shipment_group.closed', 'shipment_group', $id, ['status' => 'open'], ['status' => 'closed', 'total_cost' => $totalCost]);
        });
    }

    /** Départ ou arrivée : toutes les expéditions du groupage suivent. */
    public function move(int $id, GroupStatus $next, ?string $location): void
    {
        $this->groups->atomic(function () use ($id, $next, $location): void {
            $members = $this->groups->members($id);

            // Commandes d'abord, toujours dans le même ordre, comme partout ailleurs.
            $orderIds = array_unique(array_map(static fn (array $row): int => (int) $row['order_id'], $members));
            sort($orderIds);
            array_walk($orderIds, fn (int $orderId) => $this->orders->lock($orderId));

            $group    = $this->groups->lock($id) ?? throw ApiException::notFound('Groupage introuvable.');
            $expected = $next === GroupStatus::Departed ? GroupStatus::Closed : GroupStatus::Departed;

            if ($group['status'] !== $expected->value) {
                throw ApiException::conflict('Ce groupage ne peut pas passer à ce statut.');
            }

            $now = Dates::now();
            $this->groups->change($id, ['status' => $next->value, $next === GroupStatus::Departed ? 'departed_at' : 'arrived_at' => $now]);
            $this->audit->record('shipment_group.status_changed', 'shipment_group', $id, ['status' => $group['status']], ['status' => $next->value]);

            foreach ($members as $member) {
                if (! ShipmentStatus::from($member['status'])->isFinal()) {
                    $this->shipmentService->move((int) $member['shipment_id'], $next === GroupStatus::Departed ? ShipmentStatus::InTransit : ShipmentStatus::Arrived, $location, null, $now);
                }
            }
        });
    }

    public function cancel(int $id): void
    {
        $this->groups->atomic(function () use ($id): void {
            $this->lockOpen($id);
            $this->groups->removeMembers($id);
            $this->groups->change($id, ['status' => GroupStatus::Cancelled->value]);
            $this->audit->record('shipment_group.cancelled', 'shipment_group', $id, ['status' => 'open'], ['status' => 'cancelled']);
        });
    }

    /**
     * La dernière expédition reçoit le reste, pour que la somme des parts soit exacte.
     *
     * @param list<array<string, mixed>> $members
     *
     * @return array<int, string> Part de chaque expédition
     */
    public static function split(string $totalCost, array $members, bool $byWeight): array
    {
        $measure = $byWeight ? 'weight_kg' : 'volume_m3';
        $missing = $byWeight ? 'missing_weight' : 'missing_volume';
        $sum     = '0';

        foreach ($members as $member) {
            if ((int) $member[$missing] > 0) {
                throw ApiException::conflict(($byWeight ? 'Poids' : 'Volume') . " manquant sur l'expédition {$member['shipment_number']}.");
            }

            $sum = bcadd($sum, (string) $member[$measure], 4);
        }

        $shares = [];
        $left   = Money::of($totalCost);
        $last   = array_key_last($members);

        foreach ($members as $index => $member) {
            $share = $index === $last ? $left : Money::div(bcmul($totalCost, (string) $member[$measure], 6), $sum);
            // Les arrondis ne doivent jamais rendre la dernière part négative.
            $share = Money::compare($share, $left) > 0 ? $left : $share;
            $left  = Money::sub($left, $share);

            $shares[(int) $member['shipment_id']] = $share;
        }

        return $shares;
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function row(array $data): array
    {
        $partnerId = Cast::int($data['shipping_partner_id']);
        ShippingPartnerService::create()->assertUsable($partnerId);

        return [
            'transport_mode'      => $data['transport_mode'],
            'shipping_partner_id' => $partnerId,
            'closes_at'           => Dates::deadline($data['closes_at']),
            'notes'               => $data['notes'],
        ];
    }

    /** @return array<string, mixed> */
    private function lockOpen(int $id): array
    {
        $row = $this->groups->lock($id) ?? throw ApiException::notFound('Groupage introuvable.');

        return $row['status'] === GroupStatus::Open->value ? $row : throw ApiException::conflict("Ce groupage n'est plus ouvert.");
    }
}
