<?php

namespace App\Modules\Customers\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\PhoneNumber;
use App\Modules\Administration\Services\ReferenceService;
use App\Modules\Customers\DTO\AddressData;
use App\Modules\Customers\Models\AddressModel;

final class AddressService
{
    public function __construct(private readonly AddressModel $addresses, private readonly ReferenceService $references)
    {
    }

    public static function create(): self
    {
        return new self(model(AddressModel::class), ReferenceService::create());
    }

    /** @return list<array<string, mixed>> */
    public function listFor(int $userId): array
    {
        return array_map(AddressData::from(...), $this->addresses->listOf($userId));
    }

    /** @return array<string, mixed> */
    public function owned(int $id, int $userId, string $field = 'address_id'): array
    {
        $row = $this->addresses->findOwned($id, $userId) ?? throw ApiException::validation([$field => 'Adresse introuvable.']);

        return AddressData::from($row);
    }

    /** Adresse déjà enregistrée sur une demande ou une commande. */
    public function recorded(?int $id): ?array
    {
        $row = $id === null ? null : $this->addresses->findAny($id);

        return $row === null ? null : AddressData::from($row);
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function add(int $userId, array $data): array
    {
        $row = $this->row($userId, $data);

        $id = $this->addresses->atomic(function () use ($userId, $row): int {
            if ($row['is_default'] === 1) {
                $this->addresses->clearDefault($userId);
            }

            return $this->addresses->add($row);
        });

        return $this->owned($id, $userId);
    }

    /**
     * Une adresse déjà utilisée par une commande est remplacée, jamais réécrite : l'historique reste exact.
     *
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    public function update(int $id, int $userId, array $data): array
    {
        $this->find($id, $userId);
        $row = $this->row($userId, $data);

        $id = $this->addresses->atomic(function () use ($id, $userId, $row): int {
            if ($row['is_default'] === 1) {
                $this->addresses->clearDefault($userId);
            }

            if ($this->addresses->isUsed($id)) {
                $this->addresses->detach($id);

                return $this->addresses->add($row);
            }

            $this->addresses->change($id, $row);

            return $id;
        });

        return $this->owned($id, $userId);
    }

    public function remove(int $id, int $userId): void
    {
        $this->find($id, $userId);
        $this->addresses->atomic(fn () => $this->addresses->isUsed($id) ? $this->addresses->detach($id) : $this->addresses->erase($id));
    }

    private function find(int $id, int $userId): void
    {
        if ($this->addresses->findOwned($id, $userId) === null) {
            throw ApiException::notFound('Adresse introuvable.');
        }
    }

    /**
     * @param array<string, mixed> $data
     *
     * @return array<string, mixed>
     */
    private function row(int $userId, array $data): array
    {
        $countryId  = Cast::int($data['country_id']) ?? $this->references->countryId('CD');
        $provinceId = Cast::int($data['province_id']);
        $cityId     = Cast::int($data['city_id']);
        $this->references->assertPlace($countryId, $provinceId, $cityId);

        return [
            'user_id'         => $userId,
            'country_id'      => $countryId,
            'province_id'     => $provinceId,
            'city_id'         => $cityId,
            'label'           => $data['label'],
            'recipient_name'  => trim($data['recipient_name']),
            'recipient_phone' => PhoneNumber::normalize($data['recipient_phone'])
                ?? throw ApiException::validation(['recipient_phone' => 'Numéro invalide. Exemple : +243 81 234 5678.']),
            'address_line1'   => trim($data['address_line1']),
            'address_line2'   => $data['address_line2'],
            'postal_code'     => $data['postal_code'],
            'landmark'        => $data['landmark'],
            'address_type'    => $data['address_type'] ?? 'delivery',
            'is_default'      => $data['is_default'] ? 1 : 0,
        ];
    }
}
