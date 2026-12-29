<?php

namespace App\Modules\Customers\Services;

use App\Modules\Customers\Models\CustomerProfileModel;

final class CustomerProfileService
{
    private const EMPTY = ['company_name' => null, 'rccm_number' => null, 'tax_number' => null];

    public function __construct(private readonly CustomerProfileModel $profiles)
    {
    }

    public static function create(): self
    {
        return new self(model(CustomerProfileModel::class));
    }

    public function openBusinessProfile(int $userId, string $companyName): void
    {
        $this->profiles->createFor($userId, $companyName);
    }

    public function companyName(int $userId): ?string
    {
        return $this->profiles->companyName($userId);
    }

    /** @return array{company_name: ?string, rccm_number: ?string, tax_number: ?string} */
    public function company(int $userId): array
    {
        return $this->profiles->company($userId) ?? self::EMPTY;
    }

    /**
     * @param array{company_name: ?string, rccm_number: ?string, tax_number: ?string} $data
     *
     * @return array{company_name: ?string, rccm_number: ?string, tax_number: ?string}
     */
    public function updateCompany(int $userId, array $data): array
    {
        $this->profiles->store($userId, $data);

        return $this->company($userId);
    }
}
