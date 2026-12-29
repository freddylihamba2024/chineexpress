<?php

namespace App\Modules\Administration\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Modules\Administration\Models\ReferenceModel;

final class ReferenceService
{
    public function __construct(private readonly ReferenceModel $references)
    {
    }

    public static function create(): self
    {
        return new self(model(ReferenceModel::class));
    }

    /** @return array<string, list<array<string, mixed>>> */
    public function all(): array
    {
        $withId = static fn (array $rows): array => array_map(static fn (array $row): array => ['id' => (int) $row['id']] + $row, $rows);

        return [
            'countries'       => $withId($this->references->countries()),
            'currencies'      => array_map(static fn (array $row): array => ['decimal_places' => (int) $row['decimal_places']] + $row, $this->references->currencies()),
            'platforms'       => $withId($this->references->platforms()),
            'payment_methods' => $withId($this->references->paymentMethods()),
        ];
    }

    /** @return list<array<string, mixed>> */
    public function provinces(?int $countryId): array
    {
        return array_map(
            static fn (array $row): array => ['id' => (int) $row['id'], 'name' => $row['name']],
            $this->references->provinces($countryId ?? $this->countryId('CD')),
        );
    }

    /** @return list<array<string, mixed>> */
    public function cities(?int $countryId, ?int $provinceId): array
    {
        return array_map(
            static fn (array $row): array => ['id' => (int) $row['id'], 'name' => $row['name'], 'province_id' => Cast::int($row['province_id'])],
            $this->references->cities($countryId ?? $this->countryId('CD'), $provinceId),
        );
    }

    public function countryId(string $iso2): int
    {
        return $this->references->countryIdByIso($iso2) ?? throw ApiException::notFound("Pays {$iso2} absent de la base.");
    }

    /** Le client ne doit pas pouvoir associer une ville au mauvais pays. */
    public function assertPlace(int $countryId, ?int $provinceId, ?int $cityId): void
    {
        if (! $this->references->countryExists($countryId)) {
            throw ApiException::validation(['country_id' => 'Pays inconnu.']);
        }

        if ($provinceId !== null && ! $this->references->provinceBelongs($provinceId, $countryId)) {
            throw ApiException::validation(['province_id' => 'Province inconnue dans ce pays.']);
        }

        if ($cityId !== null && ! $this->references->cityBelongs($cityId, $countryId, $provinceId)) {
            throw ApiException::validation(['city_id' => 'Ville inconnue dans cette province.']);
        }
    }

    /** @return array{id: int, code: string, name: string}|null */
    public function paymentMethod(int $id): ?array
    {
        return array_column($this->all()['payment_methods'], null, 'id')[$id] ?? null;
    }

    /** Plateforme correspondant à une adresse, d'après son nom de domaine. */
    public function platformIdForUrl(string $url): int
    {
        $host   = strtolower((string) parse_url($url, PHP_URL_HOST));
        $manual = null;

        foreach ($this->all()['platforms'] as $platform) {
            $domain = $platform['base_url'] === null ? null : preg_replace('/^www\./', '', (string) parse_url($platform['base_url'], PHP_URL_HOST));

            if ($domain === null) {
                $manual = $platform['id'];
            } elseif ($host === $domain || str_ends_with($host, '.' . $domain)) {
                return $platform['id'];
            }
        }

        return $manual ?? throw ApiException::validation(['source_url' => 'Plateforme non prise en charge.']);
    }

    /** Ville d'un fournisseur, saisie librement et ajoutée au référentiel si elle est nouvelle. */
    public function cityId(int $countryId, ?string $name): ?int
    {
        $name = Cast::text($name);

        if ($name === null) {
            return null;
        }

        if ($this->references->cityIdByName($countryId, $name) === null) {
            $this->references->addCity($countryId, null, $name);
        }

        return $this->references->cityIdByName($countryId, $name);
    }

    public function addProvince(int $countryId, string $name): void
    {
        $this->assertPlace($countryId, null, null);

        if (! $this->references->addProvince($countryId, trim($name))) {
            throw ApiException::validation(['name' => 'Cette province existe déjà.']);
        }
    }

    public function addCity(int $countryId, ?int $provinceId, string $name): void
    {
        $this->assertPlace($countryId, $provinceId, null);

        if ($this->references->cityNameTaken($countryId, $provinceId, trim($name))) {
            throw ApiException::validation(['name' => 'Cette ville existe déjà.']);
        }

        $this->references->addCity($countryId, $provinceId, trim($name));
    }
}
