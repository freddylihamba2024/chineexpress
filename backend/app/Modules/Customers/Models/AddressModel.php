<?php

namespace App\Modules\Customers\Models;

use App\Models\BaseModel;

class AddressModel extends BaseModel
{
    private const SELECT = 'SELECT a.*, c.name AS country, p.name AS province, v.name AS city
          FROM addresses a
          JOIN countries c ON c.id = a.country_id
          LEFT JOIN provinces p ON p.id = a.province_id
          LEFT JOIN cities v ON v.id = a.city_id';

    protected $table = 'addresses';

    /** @return list<array<string, mixed>> */
    public function listOf(int $userId): array
    {
        return $this->db->query(self::SELECT . ' WHERE a.user_id = ? ORDER BY a.is_default DESC, a.id DESC', [$userId])->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findOwned(int $id, int $userId): ?array
    {
        return $this->db->query(self::SELECT . ' WHERE a.id = ? AND a.user_id = ?', [$id, $userId])->getRowArray();
    }

    /** Sans contrôle du propriétaire : réservé aux adresses déjà liées à une commande. */
    public function findAny(int $id): ?array
    {
        return $this->db->query(self::SELECT . ' WHERE a.id = ?', [$id])->getRowArray();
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

    public function isUsed(int $id): bool
    {
        return $this->db->query(
            'SELECT EXISTS (SELECT 1 FROM orders WHERE delivery_address_id = ?)
                 OR EXISTS (SELECT 1 FROM inquiries WHERE destination_address_id = ?)
                 OR EXISTS (SELECT 1 FROM deliveries WHERE address_id = ?) AS used',
            [$id, $id, $id],
        )->getRowArray()['used'] === '1';
    }

    /** Retire l'adresse du carnet sans toucher aux commandes qui l'utilisent. */
    public function detach(int $id): void
    {
        $this->db->query('UPDATE addresses SET user_id = NULL, is_default = 0 WHERE id = ?', [$id]);
    }

    public function erase(int $id): void
    {
        $this->db->query('DELETE FROM addresses WHERE id = ?', [$id]);
    }

    public function clearDefault(int $userId): void
    {
        $this->db->query('UPDATE addresses SET is_default = 0 WHERE user_id = ?', [$userId]);
    }
}
