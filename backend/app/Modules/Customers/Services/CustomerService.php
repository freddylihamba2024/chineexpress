<?php

namespace App\Modules\Customers\Services;

use App\Exceptions\ApiException;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Authentication\Services\SessionService;
use App\Modules\Customers\DTO\CustomerData;
use App\Modules\Customers\Models\CustomerProfileModel;
use App\Modules\Users\Services\AccountService;

/** Gestion des clients par l'équipe. */
final class CustomerService
{
    public function __construct(
        private readonly CustomerProfileModel $profiles,
        private readonly CustomerProfileService $companies,
        private readonly AddressService $addresses,
        private readonly AccountService $accounts,
        private readonly SessionService $sessions,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(
            model(CustomerProfileModel::class),
            CustomerProfileService::create(),
            AddressService::create(),
            AccountService::create(),
            SessionService::create(),
            AuditService::create(),
        );
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function page(?string $search, ?string $type, ?string $status, int $page, int $perPage): array
    {
        $result         = $this->profiles->pageOfCustomers($search, $type, $status, $page, $perPage);
        $result['rows'] = array_map(CustomerData::summary(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function details(int $id): array
    {
        $activity = $this->profiles->activity($id);

        return [
            'profile'   => $this->accounts->customerProfile($id),
            'company'   => $this->companies->company($id),
            'addresses' => $this->addresses->listFor($id),
            'activity'  => ['inquiries' => (int) $activity['inquiries'], 'orders' => (int) $activity['orders']] + $activity,
        ];
    }

    /** @return array<string, mixed> */
    public function changeStatus(int $id, string $status): array
    {
        $before = $this->accounts->customerProfile($id)['status'];

        if ($before === $status) {
            throw ApiException::conflict('Ce compte a déjà ce statut.');
        }

        $this->accounts->atomic(function () use ($id, $status, $before): void {
            $this->accounts->changeStatus($id, $status);

            if ($status !== 'active') {
                $this->sessions->closeAll($id);
            }

            $this->audit->record('customer.status_changed', 'user', $id, ['status' => $before], ['status' => $status]);
        });

        return $this->details($id);
    }
}
