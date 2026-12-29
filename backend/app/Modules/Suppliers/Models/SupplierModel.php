<?php

namespace App\Modules\Suppliers\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

class SupplierModel extends BaseModel
{
    protected $table = 'suppliers';

    /**
     * @param array{search: ?string, type: ?string, verification: ?string, status: ?string} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageOfSuppliers(array $filters, int $page, int $perPage): array
    {
        $builder = $this->listing($filters['search']);

        foreach (['s.supplier_type' => $filters['type'], 's.verification_status' => $filters['verification'], 's.status' => $filters['status']] as $column => $value) {
            if ($value !== null) {
                $builder->where($column, $value);
            }
        }

        return $this->pageOf($builder->orderBy('s.name')->orderBy('s.id'), $page, $perPage);
    }

    /** @return list<array<string, mixed>> Fournisseurs actifs, pour une liste de choix */
    public function options(?string $search, int $limit): array
    {
        return $this->listing($search)->where('s.status', 'active')->where('s.verification_status <>', 'rejected')
            ->orderBy('s.name')->limit($limit)->get()->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findSupplier(int $id): ?array
    {
        return $this->listing(null)
            ->select('s.website_url, s.external_supplier_id, s.notes, s.country_id, c.name AS country')
            ->join('countries c', 'c.id = s.country_id')
            ->where('s.id', $id)->get()->getRowArray();
    }

    /** @param array<string, mixed> $data */
    public function add(array $data): int
    {
        return $this->insertRow($data);
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }

    /** @return list<array<string, mixed>> */
    public function contacts(int $supplierId): array
    {
        return $this->db->query('SELECT * FROM supplier_contacts WHERE supplier_id = ? ORDER BY is_primary DESC, id', [$supplierId])->getResultArray();
    }

    /** @param list<array<string, mixed>> $contacts */
    public function replaceContacts(int $supplierId, array $contacts): void
    {
        $this->db->query('DELETE FROM supplier_contacts WHERE supplier_id = ?', [$supplierId]);

        foreach ($contacts as $contact) {
            $this->db->table('supplier_contacts')->insert(['supplier_id' => $supplierId] + $contact);
        }
    }

    /** @return list<array<string, mixed>> */
    public function products(int $supplierId): array
    {
        return $this->db->query(
            'SELECT sp.*, p.name AS product_name FROM supplier_products sp JOIN products p ON p.id = sp.product_id
              WHERE sp.supplier_id = ? AND p.deleted_at IS NULL ORDER BY p.name',
            [$supplierId],
        )->getResultArray();
    }

    /** @return list<array<string, mixed>> */
    public function suppliersOf(int $productId): array
    {
        return $this->db->query(
            'SELECT sp.*, s.name AS supplier_name FROM supplier_products sp JOIN suppliers s ON s.id = sp.supplier_id
              WHERE sp.product_id = ? ORDER BY sp.is_preferred DESC, s.name',
            [$productId],
        )->getResultArray();
    }

    /** @param array<string, mixed> $data */
    public function linkProduct(int $supplierId, int $productId, array $data): void
    {
        if ($data['is_preferred'] === 1) {
            $this->db->query('UPDATE supplier_products SET is_preferred = 0 WHERE product_id = ?', [$productId]);
        }

        $this->db->query(
            'INSERT INTO supplier_products (supplier_id, product_id, supplier_product_url, supplier_sku, current_unit_price, currency_code, moq, lead_time_days, is_preferred, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE supplier_product_url = VALUES(supplier_product_url), supplier_sku = VALUES(supplier_sku), current_unit_price = VALUES(current_unit_price),
                currency_code = VALUES(currency_code), moq = VALUES(moq), lead_time_days = VALUES(lead_time_days), is_preferred = VALUES(is_preferred), status = VALUES(status)',
            [
                $supplierId, $productId, $data['supplier_product_url'], $data['supplier_sku'], $data['current_unit_price'], $data['currency_code'],
                $data['moq'], $data['lead_time_days'], $data['is_preferred'], $data['status'],
            ],
        );
    }

    private function listing(?string $search): BaseBuilder
    {
        $builder = $this->db->table('suppliers s')
            ->select('s.id, s.name, s.supplier_type, s.verification_status, s.status, s.profile_url, s.created_at, v.name AS city, e.name AS platform')
            ->join('cities v', 'v.id = s.city_id', 'left')
            ->join('external_platforms e', 'e.id = s.platform_id', 'left');

        if ($search !== null) {
            $builder->groupStart()
                ->like('s.name', $search)->orLike('v.name', $search)
                ->orWhere('EXISTS (SELECT 1 FROM supplier_products sp JOIN products p ON p.id = sp.product_id WHERE sp.supplier_id = s.id AND p.name LIKE '
                    . $this->db->escape('%' . $this->db->escapeLikeString($search) . '%') . " ESCAPE '!')", null, false)
                ->groupEnd();
        }

        return $builder;
    }
}
