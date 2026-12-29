<?php

namespace App\Modules\Customers\Models;

use App\Models\BaseModel;

class CustomerProfileModel extends BaseModel
{
    protected $table = 'customer_profiles';

    public function createFor(int $userId, string $companyName): void
    {
        $this->db->query('INSERT INTO customer_profiles (user_id, company_name) VALUES (?, ?)', [$userId, $companyName]);
    }

    public function companyName(int $userId): ?string
    {
        return $this->company($userId)['company_name'] ?? null;
    }

    /** @return array{company_name: ?string, rccm_number: ?string, tax_number: ?string}|null */
    public function company(int $userId): ?array
    {
        return $this->db->query('SELECT company_name, rccm_number, tax_number FROM customer_profiles WHERE user_id = ?', [$userId])->getRowArray();
    }

    /** @param array{company_name: ?string, rccm_number: ?string, tax_number: ?string} $data */
    public function store(int $userId, array $data): void
    {
        $this->db->query(
            'INSERT INTO customer_profiles (user_id, company_name, rccm_number, tax_number) VALUES (?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE company_name = VALUES(company_name), rccm_number = VALUES(rccm_number), tax_number = VALUES(tax_number)',
            [$userId, $data['company_name'], $data['rccm_number'], $data['tax_number']],
        );
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageOfCustomers(?string $search, ?string $type, ?string $status, int $page, int $perPage): array
    {
        $builder = $this->db->table('users u')
            ->select('u.id, u.first_name, u.last_name, u.email, u.phone, u.phone_verified_at, u.account_type, u.status, u.last_login_at, u.created_at, c.company_name')
            ->select('(SELECT v.name FROM addresses a JOIN cities v ON v.id = a.city_id WHERE a.user_id = u.id ORDER BY a.is_default DESC, a.id DESC LIMIT 1) AS city', false)
            ->select('(SELECT COUNT(*) FROM orders o WHERE o.customer_id = u.id) AS order_count', false)
            ->join('customer_profiles c', 'c.user_id = u.id', 'left')
            ->whereIn('u.account_type', $type === null ? ['individual', 'business'] : [$type])
            ->where('u.deleted_at', null);

        if ($search !== null) {
            $builder->groupStart()
                ->like('u.first_name', $search)->orLike('u.last_name', $search)->orLike('u.email', $search)
                ->orLike('u.phone', $search)->orLike('c.company_name', $search)
                ->groupEnd();
        }

        if ($status !== null) {
            $builder->where('u.status', $status);
        }

        return $this->pageOf($builder->orderBy('u.id', 'DESC'), $page, $perPage);
    }

    /** @return array<string, string|null> */
    public function activity(int $userId): array
    {
        return $this->db->query(
            "SELECT (SELECT COUNT(*) FROM inquiries WHERE customer_id = ?) AS inquiries,
                    (SELECT COUNT(*) FROM orders WHERE customer_id = ?) AS orders,
                    (SELECT COALESCE(SUM(amount_paid), 0) FROM orders WHERE customer_id = ?) AS amount_paid,
                    (SELECT MAX(created_at) FROM orders WHERE customer_id = ?) AS last_order_at",
            [$userId, $userId, $userId, $userId],
        )->getRowArray();
    }
}
