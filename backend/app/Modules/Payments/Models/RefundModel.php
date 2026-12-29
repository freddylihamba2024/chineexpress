<?php

namespace App\Modules\Payments\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

class RefundModel extends BaseModel
{
    protected $table = 'refunds';

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function pageOfRefunds(?string $status, int $page, int $perPage): array
    {
        $builder = $this->listing();

        if ($status !== null) {
            $builder->where('r.status', $status);
        }

        return $this->pageOf($builder->orderBy('r.id', 'DESC'), $page, $perPage);
    }

    /** @return list<array<string, mixed>> */
    public function listOf(int $paymentId): array
    {
        return $this->listing()->where('r.payment_id', $paymentId)->orderBy('r.id')->get()->getResultArray();
    }

    /** @return array<string, mixed>|null */
    public function findRefund(int $id): ?array
    {
        return $this->listing()->where('r.id', $id)->get()->getRowArray();
    }

    /** Remboursements faits ou en cours sur ce paiement. */
    public function engaged(int $paymentId): string
    {
        return $this->db->query("SELECT COALESCE(SUM(amount), 0) AS n FROM refunds WHERE payment_id = ? AND status NOT IN ('rejected', 'failed')", [$paymentId])->getRowArray()['n'];
    }

    public function completed(int $paymentId): string
    {
        return $this->db->query("SELECT COALESCE(SUM(amount), 0) AS n FROM refunds WHERE payment_id = ? AND status = 'completed'", [$paymentId])->getRowArray()['n'];
    }

    /** @param array<string, mixed> $data */
    public function request(array $data): int
    {
        return $this->insertRow($data);
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }

    private function listing(): BaseBuilder
    {
        return $this->db->table('refunds r')
            ->select('r.*, p.payment_number, p.order_id, p.customer_id, o.order_number, a.first_name AS requester_first_name, a.last_name AS requester_last_name, b.first_name AS processor_first_name, b.last_name AS processor_last_name')
            ->join('payments p', 'p.id = r.payment_id')
            ->join('orders o', 'o.id = p.order_id')
            ->join('users a', 'a.id = r.requested_by')
            ->join('users b', 'b.id = r.processed_by', 'left');
    }
}
