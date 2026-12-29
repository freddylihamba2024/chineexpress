<?php

namespace App\Modules\Quotations\Services;

use App\Exceptions\ApiException;
use App\Libraries\Cast;
use App\Libraries\Dates;
use App\Libraries\Money;
use App\Modules\Administration\Enums\Setting;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Administration\Services\ExchangeRateService;
use App\Modules\Administration\Services\SettingService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Quotations\DTO\QuoteData;
use App\Modules\Quotations\Enums\InquiryStatus;
use App\Modules\Quotations\Enums\QuoteStatus;
use App\Modules\Quotations\Models\InquiryModel;
use App\Modules\Quotations\Models\QuoteModel;

/** Devis préparés par l'équipe. Une fois envoyé, un devis ne change plus : on en envoie un nouveau. */
final class QuoteService
{
    private const MAX_TOTAL = '999999999999.99';

    public function __construct(
        private readonly QuoteModel $quotes,
        private readonly InquiryModel $inquiries,
        private readonly InquiryService $inquiryService,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(model(QuoteModel::class), model(InquiryModel::class), InquiryService::create(), NotificationService::create(), AuditService::create());
    }

    /**
     * @param array{status: ?string, search: ?string, customer_id: ?int, inquiry_id: ?int} $filters
     *
     * @return array{rows: list<array<string, mixed>>, total: int}
     */
    public function page(array $filters, int $page, int $perPage): array
    {
        $result         = $this->quotes->pageOfQuotes($filters, $page, $perPage);
        $result['rows'] = array_map(QuoteData::staffRow(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function details(int $id): array
    {
        $row = $this->find($id);

        return QuoteData::staffRow($row) + QuoteData::terms($row) + ['items' => array_map(QuoteData::staffItem(...), $this->quotes->items($id))];
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    public function draft(int $inquiryId, array $data, array $items, int $authorId): int
    {
        $lines = $this->lines($inquiryId, $items);
        $row   = self::amounts($data, $lines);

        return $this->quotes->atomic(function () use ($inquiryId, $lines, $row, $authorId): int {
            $inquiry = $this->inquiryService->lockOpen($inquiryId);
            $id      = $this->quotes->draft([
                'inquiry_id'    => $inquiryId,
                'customer_id'   => $inquiry['customer_id'],
                'currency_code' => ExchangeRateService::BASE,
                'created_by'    => $authorId,
            ] + $row);
            $this->quotes->replaceItems($id, $lines);
            $this->audit->record('quote.created', 'quote', $id, null, ['inquiry_id' => $inquiryId, 'total' => $row['total_amount']]);

            return $id;
        });
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    public function update(int $id, array $data, array $items): void
    {
        $lines = $this->lines((int) $this->find($id)['inquiry_id'], $items);
        $row   = self::amounts($data, $lines);

        $this->quotes->atomic(function () use ($id, $lines, $row): void {
            $before = $this->lockDraft($id);
            $this->quotes->change($id, $row);
            $this->quotes->replaceItems($id, $lines);
            $this->audit->record('quote.updated', 'quote', $id, ['total' => $before['total_amount']], ['total' => $row['total_amount']]);
        });
    }

    /** Envoie le devis au client ; le précédent est retiré. */
    public function send(int $id): void
    {
        $quote = $this->find($id);

        $this->quotes->atomic(function () use ($id, $quote): void {
            // Toujours la demande avant le devis, pour éviter un blocage croisé avec l'acceptation.
            $this->inquiryService->lockOpen((int) $quote['inquiry_id']);
            $draft      = $this->lockDraft($id);
            $validUntil = $draft['valid_until'] ?? Dates::inDays((int) SettingService::create()->get(Setting::QuoteValidityDays));

            if ($validUntil <= Dates::now()) {
                throw ApiException::validation(['valid_until' => 'La date de validité est déjà passée.']);
            }

            $this->quotes->withdrawSent((int) $quote['inquiry_id']);
            $this->quotes->change($id, [
                'status'                 => QuoteStatus::Sent->value,
                'sent_at'                => Dates::now(),
                'valid_until'            => $validUntil,
                'exchange_rate_snapshot' => ExchangeRateService::create()->rate('CDF'),
            ]);
            $this->inquiryService->follow((int) $quote['inquiry_id'], InquiryStatus::Quoted);
            $this->audit->record('quote.sent', 'quote', $id, null, ['total' => $draft['total_amount'], 'valid_until' => $validUntil]);
            $this->notifications->notify(
                (int) $quote['customer_id'],
                "Votre devis {$quote['quote_number']} est prêt",
                "Total : {$draft['total_amount']} USD, hors transport international. À accepter avant le " . date('d/m/Y', strtotime($validUntil)) . '.',
                'quote',
                $id,
            );
        });
    }

    public function withdraw(int $id): void
    {
        $quote = $this->find($id);

        $this->quotes->atomic(function () use ($id, $quote): void {
            $this->inquiryService->lockOpen((int) $quote['inquiry_id']);
            $status = $this->quotes->lock($id)['status'];

            if (! in_array($status, [QuoteStatus::Draft->value, QuoteStatus::Sent->value], true)) {
                throw ApiException::conflict('Ce devis ne peut plus être retiré.');
            }

            $this->quotes->change($id, ['status' => QuoteStatus::Withdrawn->value]);
            $this->audit->record('quote.withdrawn', 'quote', $id, ['status' => $status], ['status' => 'withdrawn']);

            if ($status === QuoteStatus::Sent->value) {
                $this->inquiryService->follow((int) $quote['inquiry_id'], InquiryStatus::UnderReview);
                $this->notifications->notify((int) $quote['customer_id'], "Le devis {$quote['quote_number']} est retiré", 'Nous préparons une nouvelle proposition.', 'quote', $id);
            }
        });
    }

    /** Tâche planifiée. */
    public function expireOverdue(): int
    {
        $count = 0;

        foreach ($this->quotes->overdue() as $row) {
            if ($this->quotes->expire((int) $row['id'])) {
                $this->notifications->notify((int) $row['customer_id'], "Le devis {$row['quote_number']} a expiré", 'Demandez-nous un nouveau devis si le produit vous intéresse toujours.', 'quote', (int) $row['id']);
                $this->notifications->notifyTeam('quotes.update', 'Devis expiré', $row['quote_number'], 'quote', (int) $row['id']);
                $count++;
            }
        }

        return $count;
    }

    /**
     * @param list<array<string, mixed>> $items
     *
     * @return list<array<string, mixed>>
     */
    private function lines(int $inquiryId, array $items): array
    {
        $requested = array_column($this->inquiries->items($inquiryId), null, 'id');

        return array_map(static function (array $item, int $index) use ($requested): array {
            $asked = $requested[$item['inquiry_item_id']] ?? throw ApiException::validation(["items.{$index}.inquiry_item_id" => "Cet article n'appartient pas à la demande."]);
            $supplierQuoteId = Cast::int($item['supplier_quote_id']);

            if ($supplierQuoteId !== null) {
                SourcingService::create()->quoteForItem($supplierQuoteId, (int) $asked['id'], "items.{$index}.supplier_quote_id");
            }

            return [
                'inquiry_item_id'   => (int) $asked['id'],
                'supplier_quote_id' => $supplierQuoteId,
                'product_id'        => $asked['product_id'],
                'description'       => Cast::text($item['description']) ?? $asked['product_name_snapshot'],
                'quantity'          => (int) $item['quantity'],
                'unit_price'        => Money::of($item['unit_price']),
                'line_total'        => Money::mul($item['unit_price'], (int) $item['quantity']),
                'currency_code'     => ExchangeRateService::BASE,
            ];
        }, $items, array_keys($items));
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $lines
     *
     * @return array<string, mixed>
     */
    private static function amounts(array $data, array $lines): array
    {
        $subtotal = Money::add(...array_column($lines, 'line_total'));
        $total    = Money::add($subtotal, $data['service_fee'], $data['other_fees']);

        if (Money::compare($total, self::MAX_TOTAL) > 0) {
            throw ApiException::validation(['items' => 'Le total dépasse le montant autorisé.']);
        }

        return [
            'merchandise_subtotal' => $subtotal,
            'service_fee'          => Money::of($data['service_fee']),
            'other_fees'           => Money::of($data['other_fees']),
            'shipping_estimate'    => $data['shipping_estimate'] === null ? null : Money::of($data['shipping_estimate']),
            'total_amount'         => $total,
            'payment_terms'        => $data['payment_terms'],
            'terms'                => $data['terms'],
            'estimated_delay_days' => Cast::int($data['estimated_delay_days']),
            'valid_until'          => Dates::deadline($data['valid_until']),
        ];
    }

    /** @return array<string, mixed> */
    private function lockDraft(int $id): array
    {
        $row = $this->quotes->lock($id);

        return $row['status'] === QuoteStatus::Draft->value ? $row : throw ApiException::conflict('Seul un brouillon peut être modifié ou envoyé.');
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->quotes->findQuote($id) ?? throw ApiException::notFound('Devis introuvable.');
    }
}
