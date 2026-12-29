<?php

namespace App\Modules\Administration\Models;

use App\Models\BaseModel;

class ExchangeRateModel extends BaseModel
{
    protected $table = 'exchange_rates';

    /** Dernier taux entré en vigueur à cette date. */
    public function effective(string $base, string $quote, string $at): ?array
    {
        return $this->db->query(
            'SELECT base_currency, quote_currency, rate, effective_at, source FROM exchange_rates
              WHERE base_currency = ? AND quote_currency = ? AND effective_at <= ?
              ORDER BY effective_at DESC, id DESC LIMIT 1',
            [$base, $quote, $at],
        )->getRowArray();
    }

    /** @param array<string, mixed> $data */
    public function record(array $data): int
    {
        return $this->insertRow($data);
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function history(?string $quote, int $page, int $perPage): array
    {
        $builder = $this->db->table('exchange_rates e')
            ->select('e.id, e.base_currency, e.quote_currency, e.rate, e.effective_at, e.source, e.created_at, u.first_name, u.last_name')
            ->join('users u', 'u.id = e.created_by', 'left');

        if ($quote !== null) {
            $builder->where('e.quote_currency', $quote);
        }

        return $this->pageOf($builder->orderBy('e.effective_at', 'DESC')->orderBy('e.id', 'DESC'), $page, $perPage);
    }
}
