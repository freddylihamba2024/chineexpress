<?php

namespace App\Modules\Administration\Models;

use App\Models\BaseModel;

/** Référentiels : pays, provinces, villes, devises, plateformes, moyens de paiement. */
class ReferenceModel extends BaseModel
{
    protected $table = 'countries';

    /** @return list<array<string, mixed>> */
    public function countries(): array
    {
        return $this->db->query('SELECT id, iso2, name, phone_code FROM countries WHERE is_active = 1 ORDER BY name')->getResultArray();
    }

    /** @return list<array<string, mixed>> */
    public function currencies(): array
    {
        return $this->db->query('SELECT code, name, symbol, decimal_places FROM currencies WHERE is_active = 1 ORDER BY code DESC')->getResultArray();
    }

    /** @return list<array<string, mixed>> */
    public function platforms(): array
    {
        return $this->db->query('SELECT id, code, name, base_url FROM external_platforms WHERE is_active = 1 ORDER BY id')->getResultArray();
    }

    /** @return list<array<string, mixed>> */
    public function paymentMethods(): array
    {
        return $this->db->query('SELECT id, code, name FROM payment_methods WHERE is_active = 1 ORDER BY id')->getResultArray();
    }

    /** @return list<array<string, mixed>> */
    public function provinces(int $countryId): array
    {
        return $this->db->query('SELECT id, name FROM provinces WHERE country_id = ? ORDER BY name', [$countryId])->getResultArray();
    }

    /** @return list<array<string, mixed>> */
    public function cities(int $countryId, ?int $provinceId): array
    {
        return $this->db->query(
            'SELECT id, name, province_id FROM cities WHERE country_id = ? AND (? IS NULL OR province_id = ?) ORDER BY name',
            [$countryId, $provinceId, $provinceId],
        )->getResultArray();
    }

    public function countryIdByIso(string $iso2): ?int
    {
        $row = $this->db->query('SELECT id FROM countries WHERE iso2 = ?', [$iso2])->getRowArray();

        return $row === null ? null : (int) $row['id'];
    }

    public function countryExists(int $id): bool
    {
        return $this->db->query('SELECT 1 FROM countries WHERE id = ? AND is_active = 1', [$id])->getRowArray() !== null;
    }

    public function currencyExists(string $code): bool
    {
        return $this->db->query('SELECT 1 FROM currencies WHERE code = ? AND is_active = 1', [$code])->getRowArray() !== null;
    }

    /** Vrai si la province appartient au pays. */
    public function provinceBelongs(int $provinceId, int $countryId): bool
    {
        return $this->db->query('SELECT 1 FROM provinces WHERE id = ? AND country_id = ?', [$provinceId, $countryId])->getRowArray() !== null;
    }

    /** Vrai si la ville appartient au pays et, si elle est précisée, à la province. */
    public function cityBelongs(int $cityId, int $countryId, ?int $provinceId): bool
    {
        return $this->db->query(
            'SELECT 1 FROM cities WHERE id = ? AND country_id = ? AND (? IS NULL OR province_id IS NULL OR province_id = ?)',
            [$cityId, $countryId, $provinceId, $provinceId],
        )->getRowArray() !== null;
    }

    public function addProvince(int $countryId, string $name): bool
    {
        $this->db->query('INSERT IGNORE INTO provinces (country_id, name) VALUES (?, ?)', [$countryId, $name]);

        return $this->db->affectedRows() === 1;
    }

    public function cityIdByName(int $countryId, string $name): ?int
    {
        $row = $this->db->query('SELECT id FROM cities WHERE country_id = ? AND name = ? ORDER BY id LIMIT 1', [$countryId, $name])->getRowArray();

        return $row === null ? null : (int) $row['id'];
    }

    public function cityNameTaken(int $countryId, ?int $provinceId, string $name): bool
    {
        return $this->db->query('SELECT 1 FROM cities WHERE country_id = ? AND province_id <=> ? AND name = ?', [$countryId, $provinceId, $name])->getRowArray() !== null;
    }

    public function addCity(int $countryId, ?int $provinceId, string $name): void
    {
        $this->db->query('INSERT INTO cities (country_id, province_id, name) VALUES (?, ?, ?)', [$countryId, $provinceId, $name]);
    }
}
