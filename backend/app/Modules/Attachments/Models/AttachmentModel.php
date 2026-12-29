<?php

namespace App\Modules\Attachments\Models;

use App\Models\BaseModel;
use App\Modules\Attachments\Enums\AttachedTo;

class AttachmentModel extends BaseModel
{
    protected $table = 'attachments';

    /** @param array<string, mixed> $data */
    public function record(array $data): int
    {
        return $this->insertRow($data);
    }

    /** @return array<string, mixed>|null */
    public function findFile(int $id): ?array
    {
        return $this->db->query('SELECT * FROM attachments WHERE id = ?', [$id])->getRowArray();
    }

    /**
     * @param list<int>    $entityIds
     * @param list<string> $visibilities
     *
     * @return list<array<string, mixed>>
     */
    public function listFor(AttachedTo $type, array $entityIds, array $visibilities): array
    {
        if ($entityIds === []) {
            return [];
        }

        return $this->db->query(
            'SELECT * FROM attachments WHERE entity_type = ? AND entity_id IN ? AND visibility IN ? ORDER BY id',
            [$type->value, $entityIds, $visibilities],
        )->getResultArray();
    }

    /** Client concerné par l'objet auquel le fichier est joint. */
    public function customerOf(AttachedTo $type, int $entityId): ?int
    {
        $sql = match ($type) {
            AttachedTo::Inquiry       => 'SELECT customer_id FROM inquiries WHERE id = ?',
            AttachedTo::Payment       => 'SELECT customer_id FROM payments WHERE id = ?',
            AttachedTo::Conversation  => 'SELECT customer_id FROM conversations WHERE id = ?',
            AttachedTo::SupplierQuote => 'SELECT i.customer_id FROM supplier_quotes s JOIN inquiry_items it ON it.id = s.inquiry_item_id JOIN inquiries i ON i.id = it.inquiry_id WHERE s.id = ?',
            AttachedTo::Purchase      => 'SELECT o.customer_id FROM purchase_orders p JOIN orders o ON o.id = p.order_id WHERE p.id = ?',
            AttachedTo::Disbursement  => 'SELECT o.customer_id FROM supplier_disbursements d JOIN purchase_orders p ON p.id = d.purchase_order_id JOIN orders o ON o.id = p.order_id WHERE d.id = ?',
            AttachedTo::Shipment      => 'SELECT o.customer_id FROM shipments s JOIN orders o ON o.id = s.order_id WHERE s.id = ?',
            AttachedTo::Delivery      => 'SELECT o.customer_id FROM deliveries d JOIN orders o ON o.id = d.order_id WHERE d.id = ?',
        };

        return $this->scalar($sql, $entityId);
    }

    /** Partenaire Chine assigné à l'objet auquel le fichier est joint. */
    public function partnerOf(AttachedTo $type, int $entityId): ?int
    {
        $sql = match ($type) {
            AttachedTo::Inquiry       => 'SELECT sourcing_assigned_to FROM inquiries WHERE id = ?',
            AttachedTo::SupplierQuote => 'SELECT i.sourcing_assigned_to FROM supplier_quotes s JOIN inquiry_items it ON it.id = s.inquiry_item_id JOIN inquiries i ON i.id = it.inquiry_id WHERE s.id = ?',
            AttachedTo::Purchase      => "SELECT assigned_to FROM purchase_orders WHERE id = ? AND status NOT IN ('draft', 'pending_approval', 'cancelled')",
            default                   => null,
        };

        return $sql === null ? null : $this->scalar($sql, $entityId);
    }

    private function scalar(string $sql, int $id): ?int
    {
        $row = $this->db->query($sql, [$id])->getRowArray();

        return $row === null || reset($row) === null ? null : (int) reset($row);
    }
}
