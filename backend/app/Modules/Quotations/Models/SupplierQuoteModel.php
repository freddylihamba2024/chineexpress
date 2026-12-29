<?php

namespace App\Modules\Quotations\Models;

use App\Models\BaseModel;

class SupplierQuoteModel extends BaseModel
{
    protected $table = 'supplier_quotes';

    private const SELECT = 'SELECT q.*, s.name AS supplier_name, s.verification_status, it.inquiry_id, it.product_name_snapshot
        FROM supplier_quotes q JOIN suppliers s ON s.id = q.supplier_id JOIN inquiry_items it ON it.id = q.inquiry_item_id';

    /** @return list<array<string, mixed>> */
    public function listOf(int $inquiryId): array
    {
        return $this->db->query(self::SELECT . ' WHERE it.inquiry_id = ? ORDER BY q.inquiry_item_id, q.id', [$inquiryId])->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findQuote(int $id): ?array
    {
        return $this->db->query(self::SELECT . ' WHERE q.id = ?', [$id])->getRowArray();
    }

    /** @param array<string, mixed> $data */
    public function add(array $data): int
    {
        return $this->insertRow($data);
    }

    /** Offre déjà connue de ce fournisseur pour le produit demandé. */
    public function supplierProductId(int $supplierId, int $itemId): ?int
    {
        $row = $this->db->query(
            'SELECT sp.id FROM supplier_products sp JOIN inquiry_items it ON it.product_id = sp.product_id WHERE sp.supplier_id = ? AND it.id = ?',
            [$supplierId, $itemId],
        )->getRowArray();

        return $row === null ? null : (int) $row['id'];
    }

    public function changeStatus(int $id, string $status): void
    {
        $this->updateRow($id, ['status' => $status]);
    }

    /** Une seule proposition retenue par article. */
    public function unselectOthers(int $itemId, int $exceptId): void
    {
        $this->db->query("UPDATE supplier_quotes SET status = 'received' WHERE inquiry_item_id = ? AND id <> ? AND status = 'selected'", [$itemId, $exceptId]);
    }

    public function expireOverdue(): int
    {
        $this->db->query("UPDATE supplier_quotes SET status = 'expired' WHERE status = 'received' AND valid_until < UTC_TIMESTAMP()");

        return $this->db->affectedRows();
    }
}
