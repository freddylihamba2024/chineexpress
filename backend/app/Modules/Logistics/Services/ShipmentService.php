<?php

namespace App\Modules\Logistics\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\CurrentUser;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Administration\Services\ReferenceService;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Attachments\Enums\AttachedTo;
use App\Modules\Attachments\Enums\Visibility;
use App\Modules\Attachments\Services\AttachmentService;
use App\Modules\Logistics\DTO\ShipmentData;
use App\Modules\Logistics\Enums\GroupStatus;
use App\Modules\Logistics\Enums\ShipmentStatus;
use App\Modules\Logistics\Models\DeliveryModel;
use App\Modules\Logistics\Models\ShipmentGroupModel;
use App\Modules\Logistics\Models\ShipmentModel;
use App\Modules\Orders\Enums\OrderStatus;
use App\Modules\Orders\Services\OrderProgressService;
use App\Modules\Orders\Services\OrderService;
use CodeIgniter\HTTP\Files\UploadedFile;

final class ShipmentService
{
    public function __construct(
        private readonly ShipmentModel $shipments,
        private readonly DeliveryModel $deliveries,
        private readonly ShipmentGroupModel $groups,
        private readonly OrderProgressService $orders,
        private readonly ShippingPartnerService $partners,
        private readonly AttachmentService $files,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(
            model(ShipmentModel::class),
            model(DeliveryModel::class),
            model(ShipmentGroupModel::class),
            OrderProgressService::create(),
            ShippingPartnerService::create(),
            AttachmentService::create(),
            AuditService::create(),
        );
    }

    /**
     * @param array<string, mixed> $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function page(array $filters, int $page, int $perPage): array
    {
        $result         = $this->shipments->pageOfShipments($filters, $page, $perPage);
        $result['rows'] = array_map(ShipmentData::staffRow(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function details(int $id): array
    {
        $deliveries = DeliveryService::create();

        return ShipmentData::staffRow($this->find($id)) + $this->content($id) + [
            'group_id'   => $this->groups->isInstalled() ? $this->groups->groupOf($id) : null,
            'deliveries' => array_map($deliveries->forStaff(...), $this->deliveries->listOf($id)),
            'files'      => $this->files->forStaff(AttachedTo::Shipment, $id),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function listForCustomer(int $orderId, int $customerId): array
    {
        OrderService::create()->assertOwned($orderId, $customerId);
        $deliveries = DeliveryService::create();

        return array_map(fn (array $row): array => ShipmentData::row($row) + $this->content((int) $row['id']) + [
            'deliveries' => array_map($deliveries->forCustomer(...), $this->deliveries->listOf((int) $row['id'])),
            'files'      => $this->files->forCustomer(AttachedTo::Shipment, (int) $row['id']),
        ], $this->shipments->listOfOrder($orderId));
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    public function open(int $orderId, array $data, array $items): int
    {
        $row = $this->row($data);

        return $this->shipments->atomic(function () use ($orderId, $row, $items): int {
            // Le verrou sur la commande évite d'expédier deux fois la même quantité.
            $order = $this->orders->lockActive($orderId);

            if ($order['confirmed_at'] === null) {
                throw ApiException::conflict('La marchandise et les frais ne sont pas entièrement payés.');
            }

            $this->orders->assertBalancePaid($order);

            $references = ReferenceService::create();
            $id         = $this->shipments->open([
                'order_id'               => $orderId,
                'origin_country_id'      => $references->countryId('CN'),
                'destination_country_id' => $references->countryId('CD'),
            ] + $row);
            $this->shipments->replaceItems($id, $this->lines($orderId, $items, 0));
            $this->shipments->addEvent($id, ShipmentStatus::Preparing->value, null, null, Dates::now());
            $this->audit->record('shipment.created', 'shipment', $id, null, ['order_id' => $orderId]);

            return $id;
        });
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    public function update(int $id, array $data, array $items): void
    {
        $orderId = (int) $this->find($id)['order_id'];
        $row     = $this->row($data);

        $this->shipments->atomic(function () use ($id, $orderId, $row, $items): void {
            $this->orders->lock($orderId);
            $before = $this->shipments->lock($id);

            if (ShipmentStatus::from($before['status'])->isFinal()) {
                throw ApiException::conflict('Cette expédition est close.');
            }

            // Le coût d'une expédition groupée vient de la répartition du groupage.
            if ($this->groups->isInstalled() && $this->groups->groupOf($id) !== null) {
                $row['shipping_cost'] = $before['shipping_cost'];
                $row['currency_code'] = $before['currency_code'];
            }

            $this->shipments->change($id, $row);

            // Une fois partie, la liste de colisage ne change plus.
            if ($before['status'] === ShipmentStatus::Preparing->value) {
                $this->shipments->replaceItems($id, $this->lines($orderId, $items, $id));
            }

            $this->audit->record('shipment.updated', 'shipment', $id, array_intersect_key($before, $row), $row);
        });
    }

    /** @param array<string, mixed> $data status, location, description, event_at */
    public function track(int $id, array $data, CurrentUser $actor): void
    {
        $status  = ShipmentStatus::from($data['status']);
        $eventAt = Dates::toSql($data['event_at']) ?? Dates::now();

        if ($eventAt > Dates::inDays(1)) {
            throw ApiException::validation(['event_at' => "La date de l'événement est dans le futur."]);
        }

        if ($status->isFinal()) {
            $actor->authorize('shipments.validate');
        }

        $orderId = (int) $this->find($id)['order_id'];

        $this->shipments->atomic(function () use ($id, $orderId, $status, $data, $eventAt): void {
            $this->orders->lock($orderId);
            $this->move($id, $status, $data['location'], $data['description'], $eventAt);
        });
    }

    /** À appeler dans une transaction qui a verrouillé la commande. */
    public function move(int $id, ShipmentStatus $status, ?string $location, ?string $description, string $eventAt): void
    {
        $shipment = $this->shipments->lock($id);
        $orderId  = (int) $shipment['order_id'];
        $current  = ShipmentStatus::from($shipment['status']);

        if ($current->isFinal()) {
            throw ApiException::conflict('Cette expédition est close.');
        }

        if ($status->isHandover()) {
            $this->assertTransportPaid($orderId);
        }

        if ($status === ShipmentStatus::Cancelled && $this->deliveries->hasActive($id)) {
            throw ApiException::conflict("Clôturez d'abord la livraison de cette expédition.");
        }

        if ($status === ShipmentStatus::Cancelled && $this->isInOpenGroup($id)) {
            throw ApiException::conflict("Retirez d'abord cette expédition de son groupage.");
        }

        $change = ['status' => $status->value];

        if ($shipment['departed_at'] === null && $status->orderStatus() !== null) {
            $change['departed_at'] = $eventAt;
        }

        if ($shipment['arrived_at'] === null && ($status === ShipmentStatus::Arrived || $status->isHandover())) {
            $change['arrived_at'] = $eventAt;
        }

        $this->shipments->change($id, $change);
        $this->shipments->addEvent($id, $status->value, $location, $description, $eventAt);
        $this->audit->record('shipment.status_changed', 'shipment', $id, ['status' => $current->value], ['status' => $status->value, 'location' => $location]);

        if ($status->orderStatus() !== null) {
            $this->orders->advanceTo($orderId, $status->orderStatus());
        }

        if ($status === ShipmentStatus::Delivered && $this->shipments->isOrderDelivered($orderId)) {
            $this->orders->advanceTo($orderId, OrderStatus::Completed);
        }
    }

    /** @return array<string, mixed> */
    public function attach(int $id, UploadedFile $file, bool $visibleToCustomer, int $actorId): array
    {
        $this->find($id);

        return $this->files->attach($file, AttachedTo::Shipment, $id, $visibleToCustomer ? Visibility::Customer : Visibility::Internal, $actorId);
    }

    /** @return array<string, mixed> */
    public function find(int $id): array
    {
        return $this->shipments->findShipment($id) ?? throw ApiException::notFound('Expédition introuvable.');
    }

    private function isInOpenGroup(int $id): bool
    {
        $groupId = $this->groups->isInstalled() ? $this->groups->groupOf($id) : null;

        return $groupId !== null && $this->groups->findGroup($groupId)['status'] === GroupStatus::Open->value;
    }

    private function assertTransportPaid(int $orderId): void
    {
        if (SettingService::create()->get(Setting::TransportPaidBeforeHandover) === true && ! $this->orders->isShippingPaid($this->orders->lock($orderId))) {
            throw ApiException::conflict("Le transport international n'est pas entièrement payé : la marchandise ne peut pas être remise.");
        }
    }

    /** @return array{items: list<array<string, mixed>>, events: list<array<string, mixed>>} */
    private function content(int $id): array
    {
        return [
            'items'  => array_map(ShipmentData::item(...), $this->shipments->items($id)),
            'events' => array_map(ShipmentData::event(...), $this->shipments->events($id)),
        ];
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function row(array $data): array
    {
        $partnerId = Cast::int($data['shipping_partner_id']);
        $this->partners->assertUsable($partnerId);

        return [
            'shipping_partner_id'    => $partnerId,
            'transport_mode'         => $data['transport_mode'],
            'tracking_number'        => Cast::text($data['tracking_number']),
            'shipping_cost'          => $data['shipping_cost'] === null ? null : Money::of($data['shipping_cost']),
            'currency_code'          => $data['shipping_cost'] === null ? null : ($data['currency_code'] ?? 'USD'),
            'estimated_departure_at' => Dates::toSql($data['estimated_departure_at']),
            'estimated_arrival_at'   => Dates::toSql($data['estimated_arrival_at']),
        ];
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<array<string, mixed>>
     */
    private function lines(int $orderId, array $items, int $exceptId): array
    {
        $ordered = array_column($this->shipments->orderItems($orderId, $exceptId), null, 'id');
        $lines   = [];

        foreach ($items as $index => $item) {
            $itemId = (int) $item['order_item_id'];
            $source = $ordered[$itemId] ?? throw ApiException::validation(["items.{$index}.order_item_id" => "Cet article n'appartient pas à la commande."]);
            $left   = (int) $source['quantity'] - (int) $source['shipped'];

            if ((int) $item['quantity'] > $left) {
                throw ApiException::validation(["items.{$index}.quantity" => "Il reste {$left} unité(s) à expédier pour cet article."]);
            }

            $ordered[$itemId]['shipped'] += (int) $item['quantity'];
            $lines[] = [
                'order_item_id' => $itemId,
                'quantity'      => (int) $item['quantity'],
                'package_count' => Cast::int($item['package_count']) ?? 1,
                'weight_kg'     => $item['weight_kg'],
                'volume_m3'     => $item['volume_m3'],
            ];
        }

        return $lines;
    }
}
