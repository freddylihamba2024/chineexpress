<?php

namespace App\Modules\Payments\Models;

use App\Models\BaseModel;
use CodeIgniter\Database\BaseBuilder;

class PaymentModel extends BaseModel
{
    protected $table = 'payments';

    /**
     * @param array{status?: ?string, purpose?: ?string, search?: ?string, order_id?: ?int, customer_id?: ?int} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function pageOfPayments(array $filters, int $page, int $perPage): array
    {
        $builder = $this->listing();

        foreach (['status', 'purpose', 'order_id', 'customer_id'] as $column) {
            if (($filters[$column] ?? null) !== null) {
                $builder->where("p.{$column}", $filters[$column]);
            }
        }

        if (($search = $filters['search'] ?? null) !== null) {
            $builder->groupStart()->like('p.payment_number', $search)->orLike('p.transaction_reference', $search)->orLike('o.order_number', $search)
                ->orLike('u.first_name', $search)->orLike('u.last_name', $search)->groupEnd();
        }

        return $this->pageOf($builder->orderBy('p.id', 'DESC'), $page, $perPage);
    }

    /** @return array<string, mixed>|null */
    public function findPayment(int $id): ?array
    {
        return $this->listing()->where('p.id', $id)->get()->getRowArray();
    }

    /** @return array<string, mixed>|null Ligne verrouillée jusqu'à la fin de la transaction */
    public function lock(int $id): ?array
    {
        return $this->db->query('SELECT * FROM payments WHERE id = ? FOR UPDATE', [$id])->getRowArray();
    }

    /**
     * Une même référence de transaction ne peut servir qu'une fois. Le moyen de paiement est verrouillé
     * pour que deux déclarations simultanées ne passent pas ensemble.
     */
    public function referenceUsed(int $methodId, string $reference): bool
    {
        $this->db->query('SELECT id FROM payment_methods WHERE id = ? FOR UPDATE', [$methodId]);

        return $this->db->query(
            "SELECT 1 FROM payments WHERE payment_method_id = ? AND transaction_reference = ? AND status NOT IN ('failed', 'cancelled') LIMIT 1 FOR UPDATE",
            [$methodId, $reference],
        )->getRowArray() !== null;
    }

    /** @param array<string, mixed> $data */
    public function declare(array $data): int
    {
        return $this->insertNumbered('payment_number', 'PAY', $data);
    }

    /** @param array<string, mixed> $data */
    public function change(int $id, array $data): void
    {
        $this->updateRow($id, $data);
    }

    public function addTransaction(int $paymentId, string $type, string $amount, string $currency, ?string $reference): void
    {
        $this->db->table('payment_transactions')->insert([
            'payment_id'         => $paymentId,
            'transaction_type'   => $type,
            'amount'             => $amount,
            'currency_code'      => $currency,
            'external_reference' => $reference,
            'status'             => 'successful',
            'processed_at'       => gmdate('Y-m-d H:i:s'),
        ]);
    }

    private function listing(): BaseBuilder
    {
        return $this->db->table('payments p')
            ->select('p.*, m.code AS method_code, m.name AS method_name, o.order_number, u.first_name, u.last_name, v.first_name AS verifier_first_name, v.last_name AS verifier_last_name, w.first_name AS recorder_first_name, w.last_name AS recorder_last_name')
            ->select("(SELECT COALESCE(SUM(r.amount), 0) FROM refunds r WHERE r.payment_id = p.id AND r.status = 'completed') AS refunded_amount", false)
            ->join('payment_methods m', 'm.id = p.payment_method_id')
            ->join('orders o', 'o.id = p.order_id')
            ->join('users u', 'u.id = p.customer_id')
            ->join('users v', 'v.id = p.verified_by', 'left')
            ->join('users w', 'w.id = p.recorded_by', 'left');
    }
}
