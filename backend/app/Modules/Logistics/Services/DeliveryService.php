<?php

namespace App\Modules\Logistics\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Libraries\PhoneNumber;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Attachments\Enums\AttachedTo;
use App\Modules\Attachments\Enums\Visibility;
use App\Modules\Attachments\Services\AttachmentService;
use App\Modules\Customers\Services\AddressService;
use App\Modules\Logistics\DTO\ShipmentData;
use App\Modules\Logistics\Enums\DeliveryStatus;
use App\Modules\Logistics\Enums\ShipmentStatus;
use App\Modules\Logistics\Models\DeliveryModel;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Services\OrderProgressService;
use CodeIgniter\HTTP\Files\UploadedFile;

/** Remise au client en RDC. */
final class DeliveryService
{
    public function __construct(
        private readonly DeliveryModel $deliveries,
        private readonly OrderProgressService $orders,
        private readonly AddressService $addresses,
        private readonly AttachmentService $files,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(
            model(DeliveryModel::class),
            OrderProgressService::create(),
            AddressService::create(),
            AttachmentService::create(),
            NotificationService::create(),
            AuditService::create(),
        );
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public function forCustomer(array $row): array
    {
        return ShipmentData::delivery($row, $this->addresses->recorded((int) $row['address_id']));
    }

    /**
     * @param array<string, mixed> $row
     *
     * @return array<string, mixed>
     */
    public function forStaff(array $row): array
    {
        return $this->forCustomer($row) + [
            'notes'              => $row['notes'],
            'confirmation_notes' => $row['confirmation_notes'],
            'files'              => $this->files->forStaff(AttachedTo::Delivery, (int) $row['id']),
        ];
    }

    /** @param array<string, mixed> $data */
    public function plan(int $shipmentId, array $data): void
    {
        $shipment  = ShipmentService::create()->find($shipmentId);
        $addressId = Cast::int($data['address_id']) ?? Cast::int($shipment['delivery_address_id']);

        if ($addressId === null) {
            throw ApiException::validation(['address_id' => "Aucune adresse n'est enregistrée sur la commande."]);
        }

        if ($data['address_id'] !== null) {
            $this->addresses->owned($addressId, (int) $shipment['customer_id']);
        }

        $phone = Cast::text($data['agent_phone']);

        if ($phone !== null) {
            $phone = PhoneNumber::normalize($phone) ?? throw ApiException::validation(['agent_phone' => 'Numéro invalide.']);
        }

        $scheduledAt = Dates::toSql($data['scheduled_at']);

        $this->deliveries->atomic(function () use ($shipmentId, $shipment, $addressId, $data, $phone, $scheduledAt): void {
            $this->orders->lockActive((int) $shipment['order_id']);

            if (ShipmentStatus::from(ShipmentService::create()->find($shipmentId)['status'])->isFinal() || $this->deliveries->hasActive($shipmentId)) {
                throw ApiException::conflict('Cette expédition est close ou a déjà une livraison.');
            }

            $id = $this->deliveries->plan([
                'order_id'             => $shipment['order_id'],
                'shipment_id'          => $shipmentId,
                'address_id'           => $addressId,
                'delivery_status'      => ($scheduledAt === null ? DeliveryStatus::Pending : DeliveryStatus::Scheduled)->value,
                'delivery_agent_name'  => $data['agent_name'],
                'delivery_agent_phone' => $phone,
                'scheduled_at'         => $scheduledAt,
                'delivery_fee'         => $data['delivery_fee'] === null ? null : Money::of($data['delivery_fee']),
                'currency_code'        => $data['delivery_fee'] === null ? null : 'USD',
                'notes'                => $data['notes'],
            ]);
            $this->audit->record('delivery.planned', 'delivery', $id, null, ['shipment_id' => $shipmentId, 'scheduled_at' => $scheduledAt]);

            if ($scheduledAt !== null) {
                $this->announce($shipment, $scheduledAt);
            }
        });
    }

    /** @return int Expédition concernée */
    public function changeStatus(int $id, DeliveryStatus $next, ?string $scheduledAt, ?string $notes): int
    {
        $delivery   = $this->find($id);
        $shipmentId = (int) $delivery['shipment_id'];
        $scheduled  = Dates::toSql($scheduledAt) ?? $delivery['scheduled_at'];

        if ($next === DeliveryStatus::Scheduled && $scheduled === null) {
            throw ApiException::validation(['scheduled_at' => 'Indiquez la date de livraison.']);
        }

        $this->deliveries->atomic(function () use ($id, $next, $delivery, $shipmentId, $scheduled, $notes): void {
            $this->orders->lock((int) $delivery['order_id']);
            $this->assertCanBecome($id, $next);
            $this->deliveries->change($id, ['delivery_status' => $next->value, 'scheduled_at' => $scheduled, 'notes' => $notes ?? $delivery['notes']]);
            $this->audit->record('delivery.status_changed', 'delivery', $id, ['status' => $delivery['delivery_status']], ['status' => $next->value, 'notes' => $notes]);
            $shipments = ShipmentService::create();

            match ($next) {
                DeliveryStatus::OutForDelivery => $shipments->move($shipmentId, ShipmentStatus::OutForDelivery, null, null, Dates::now()),
                DeliveryStatus::Failed, DeliveryStatus::Returned => $shipments->move($shipmentId, ShipmentStatus::Exception, null, 'Livraison non aboutie', Dates::now()),
                default                        => $this->announce($shipments->find($shipmentId), $scheduled),
            };
        });

        return $shipmentId;
    }

    /**
     * Remise effective, avec le nom de la personne qui a reçu la marchandise.
     *
     * @param array<string, mixed> $data
     *
     * @return int Expédition concernée
     */
    public function confirm(int $id, array $data, ?UploadedFile $proof, int $actorId): int
    {
        $delivery   = $this->find($id);
        $shipmentId = (int) $delivery['shipment_id'];

        if ($proof === null && in_array($data['confirmation_type'], ['signature', 'photo'], true)) {
            throw ApiException::validation(['file' => 'Joignez la signature ou la photo.']);
        }

        $this->deliveries->atomic(function () use ($id, $data, $proof, $actorId, $delivery, $shipmentId): void {
            $this->orders->lock((int) $delivery['order_id']);
            $this->assertCanBecome($id, DeliveryStatus::Delivered);
            $this->deliveries->change($id, ['delivery_status' => DeliveryStatus::Delivered->value, 'delivered_at' => Dates::now()]);
            $file = $proof === null ? null : $this->files->attach($proof, AttachedTo::Delivery, $id, Visibility::Customer, $actorId);
            $this->deliveries->confirm($id, [
                'confirmed_by_name' => trim($data['confirmed_by_name']),
                'confirmation_type' => $data['confirmation_type'],
                'proof_url'         => $file['url'] ?? null,
                'notes'             => $data['notes'],
                'confirmed_at'      => Dates::now(),
            ]);
            $this->audit->record('delivery.confirmed', 'delivery', $id, null, ['confirmed_by' => $data['confirmed_by_name'], 'type' => $data['confirmation_type']]);
            ShipmentService::create()->move($shipmentId, ShipmentStatus::Delivered, null, "Remise à {$data['confirmed_by_name']}", Dates::now());
        });

        return $shipmentId;
    }

    /** @param array<string, mixed> $shipment */
    private function announce(array $shipment, string $scheduledAt): void
    {
        $this->notifications->notify(
            (int) $shipment['customer_id'],
            "Livraison de la commande {$shipment['order_number']}",
            'Livraison prévue le ' . date('d/m/Y', strtotime($scheduledAt)) . '.',
            'order',
            (int) $shipment['order_id'],
        );
    }

    private function assertCanBecome(int $id, DeliveryStatus $next): void
    {
        if (! DeliveryStatus::from($this->find($id)['delivery_status'])->canBecome($next)) {
            throw ApiException::conflict('Cette livraison ne peut pas passer à ce statut.');
        }
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->deliveries->findDelivery($id) ?? throw ApiException::notFound('Livraison introuvable.');
    }
}
