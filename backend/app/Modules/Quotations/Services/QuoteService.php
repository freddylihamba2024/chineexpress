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
use App\Modules\Notifications\Enums\EmailTemplate;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Quotations\DTO\QuoteData;
use App\Modules\Quotations\Enums\InquiryStatus;
use App\Modules\Quotations\Enums\QuoteStatus;
use App\Modules\Quotations\Models\InquiryModel;
use App\Modules\Quotations\Models\QuoteModel;
use DateTimeImmutable;
use DateTimeZone;

/** Devis préparés par l'équipe. Une fois envoyé, un devis ne change plus : on en envoie un nouveau. */
final class QuoteService
{
    private const MAX_TOTAL = '999999999999.99';

    /** Le rappel part ce nombre d'heures avant l'expiration. */
    private const REMIND_BEFORE = 24;

    /** Heures de Kinshasa pendant lesquelles un rappel peut partir : jamais la nuit. */
    private const REMIND_FROM = 8;
    private const REMIND_UNTIL = 20;

    public function __construct(
        private readonly QuoteModel $quotes,
        private readonly InquiryModel $inquiries,
        private readonly InquiryService $inquiryService,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
        private readonly ServiceFeeService $fees,
        private readonly OrderMinimumService $minimum,
    ) {
    }

    public static function create(): self
    {
        return new self(model(QuoteModel::class), model(InquiryModel::class), InquiryService::create(), NotificationService::create(), AuditService::create(), ServiceFeeService::create(), OrderMinimumService::create());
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

        return QuoteData::staffRow($row) + QuoteData::terms($row) + [
            'items'                => array_map(QuoteData::staffItem(...), $this->quotes->items($id)),
            'fee_reason'           => $row['fee_reason'],
            // Après l'envoi, la règle a pu changer : le montant prévu ce jour-là est au journal.
            'expected_service_fee' => $row['status'] === QuoteStatus::Draft->value ? $this->fees->expected($row['merchandise_subtotal']) : null,
            'order_minimum'        => $row['status'] === QuoteStatus::Draft->value ? $this->minimum->amount() : null,
        ];
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    public function draft(int $inquiryId, array $data, array $items, int $authorId): int
    {
        $lines = $this->lines($inquiryId, $items);
        $row   = $this->amounts($data, $lines, $this->reducedPrices($inquiryId, $lines));

        return $this->quotes->atomic(function () use ($inquiryId, $lines, $row, $authorId): int {
            $inquiry = $this->inquiryService->lockOpen($inquiryId);
            $id      = $this->quotes->draft([
                'inquiry_id'    => $inquiryId,
                'customer_id'   => $inquiry['customer_id'],
                'currency_code' => ExchangeRateService::BASE,
                'created_by'    => $authorId,
            ] + $row);
            $this->quotes->replaceItems($id, $lines);
            $this->audit->record('quote.created', 'quote', $id, null, ['inquiry_id' => $inquiryId] + $this->audited($row) + ['reduced_prices' => $this->reducedPrices($inquiryId, $lines)]);
            $this->askApproval($id, $row, $this->reductions($row, $this->reducedPrices($inquiryId, $lines)), []);

            return $id;
        });
    }

    /**
     * @param array<string, mixed>       $data
     * @param list<array<string, mixed>> $items
     */
    public function update(int $id, array $data, array $items): void
    {
        $inquiryId = (int) $this->find($id)['inquiry_id'];
        $lines     = $this->lines($inquiryId, $items);
        $row       = $this->amounts($data, $lines, $this->reducedPrices($inquiryId, $lines));

        $this->quotes->atomic(function () use ($id, $inquiryId, $lines, $row): void {
            $before    = $this->lockDraft($id);
            $reduction = $this->reductions($before, $this->reducedPrices($inquiryId, $this->quotes->items($id)));
            $this->quotes->change($id, $row);
            $this->quotes->replaceItems($id, $lines);
            $this->audit->record('quote.updated', 'quote', $id, $this->audited($before), $this->audited($row) + ['reduced_prices' => $this->reducedPrices($inquiryId, $lines)]);
            $this->askApproval($id, $row, $this->reductions($row, $this->reducedPrices($inquiryId, $lines)), $reduction);
        });
    }

    /**
     * Envoie le devis au client ; le précédent est retiré.
     *
     * @param bool $mayDiscount Droit d'accorder une réduction ou une commande sous le minimum
     */
    public function send(int $id, bool $mayDiscount = false): void
    {
        $quote = $this->find($id);

        $this->quotes->atomic(function () use ($id, $quote, $mayDiscount): void {
            // Toujours la demande avant le devis, pour éviter un blocage croisé avec l'acceptation.
            $this->inquiryService->lockOpen((int) $quote['inquiry_id']);
            $draft      = $this->lockDraft($id);
            $validUntil = $draft['valid_until'] ?? Dates::inDays((int) SettingService::create()->get(Setting::QuoteValidityDays));

            $this->assertAllowed($draft, $mayDiscount);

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
            $this->audit->record('quote.sent', 'quote', $id, null, $this->audited($draft) + ['valid_until' => $validUntil]);
            $this->notifications->notify(
                (int) $quote['customer_id'],
                "Votre devis {$quote['quote_number']} est prêt",
                "Total : {$draft['total_amount']} USD, hors transport international. À accepter avant le " . Dates::inKinshasa($validUntil) . ', heure de Kinshasa.',
                'quote',
                $id,
                EmailTemplate::QuoteReady,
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

    /** Tâche planifiée : un seul rappel par devis. */
    public function remindExpiring(DateTimeImmutable $now = new DateTimeImmutable()): int
    {
        $hour = (int) $now->setTimezone(new DateTimeZone('Africa/Kinshasa'))->format('G');

        if ($hour < self::REMIND_FROM || $hour >= self::REMIND_UNTIL) {
            return 0;
        }

        $count = 0;

        foreach ($this->quotes->expiringWithin(self::REMIND_BEFORE) as $row) {
            $count += $this->quotes->atomic(function () use ($row): int {
                $id = (int) $row['id'];

                if (! $this->quotes->markReminded($id)) {
                    return 0;
                }

                $this->notifications->notify(
                    (int) $row['customer_id'],
                    "Votre devis {$row['quote_number']} expire bientôt",
                    "Total : {$row['total_amount']} {$row['currency_code']}, hors transport international. À accepter avant le " . Dates::inKinshasa($row['valid_until']) . ', heure de Kinshasa.',
                    'quote',
                    $id,
                    EmailTemplate::QuoteReminder,
                );

                return 1;
            });
        }

        return $count;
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
     * @param list<string>               $reducedPrices
     *
     * @return array<string, mixed>
     */
    private function amounts(array $data, array $lines, array $reducedPrices): array
    {
        $subtotal = Money::add(...array_column($lines, 'line_total'));
        // Sans montant saisi, la règle s'applique. Zéro est un choix, à justifier.
        $fee    = Money::of($data['service_fee'] ?? $this->fees->expected($subtotal));
        $reason = Cast::text($data['fee_reason'] ?? null);
        $total  = Money::add($subtotal, $fee, $data['other_fees']);

        $reductions = $this->reductions(['merchandise_subtotal' => $subtotal, 'service_fee' => $fee], $reducedPrices);

        if ($reductions !== [] && $reason === null) {
            throw ApiException::validation(['fee_reason' => implode(' ', $reductions) . ' Indiquez pourquoi.']);
        }

        if (Money::compare($total, self::MAX_TOTAL) > 0) {
            throw ApiException::validation(['items' => 'Le total dépasse le montant autorisé.']);
        }

        return [
            'merchandise_subtotal' => $subtotal,
            'service_fee'          => $fee,
            'fee_reason'           => $reductions === [] ? null : $reason,
            'other_fees'           => Money::of($data['other_fees']),
            'shipping_estimate'    => $data['shipping_estimate'] === null ? null : Money::of($data['shipping_estimate']),
            'total_amount'         => $total,
            'payment_terms'        => $data['payment_terms'],
            'terms'                => $data['terms'],
            'estimated_delay_days' => Cast::int($data['estimated_delay_days']),
            'valid_until'          => Dates::deadline($data['valid_until']),
        ];
    }

    /**
     * Montants gardés au journal : chaque frais à part, pour voir qui a baissé ou ajouté quoi.
     *
     * @param array<string, mixed> $quote
     *
     * @return array<string, mixed>
     */
    private function audited(array $quote): array
    {
        return [
            'merchandise'       => $quote['merchandise_subtotal'],
            'service_fee'       => $quote['service_fee'],
            'expected_fee'      => $this->fees->expected($quote['merchandise_subtotal']),
            'fee_reason'        => $quote['fee_reason'],
            'other_fees'        => $quote['other_fees'],
            'shipping_estimate' => $quote['shipping_estimate'],
            'total'             => $quote['total_amount'],
        ];
    }

    /**
     * Articles proposés sous le prix vu par le client. Sans prix enregistré à la demande, rien à comparer.
     *
     * @param list<array<string, mixed>> $lines
     *
     * @return list<string>
     */
    private function reducedPrices(int $inquiryId, array $lines): array
    {
        $shown   = array_column($this->inquiries->items($inquiryId), 'unit_price_snapshot', 'id');
        $reduced = [];

        foreach ($lines as $line) {
            $price = $shown[$line['inquiry_item_id']] ?? null;

            if ($price !== null && Money::compare($line['unit_price'], $price) < 0) {
                $reduced[] = "{$line['description']} : {$line['unit_price']} USD au lieu de {$price} USD.";
            }
        }

        return $reduced;
    }

    /**
     * Tout ce qui est en dessous du prévu, en phrases.
     *
     * @param array<string, mixed> $quote
     * @param list<string>         $reducedPrices
     *
     * @return list<string>
     */
    private function reductions(array $quote, array $reducedPrices): array
    {
        $fee = $this->fees->isReduced($quote['merchandise_subtotal'], $quote['service_fee'])
            ? ["Frais de service : {$quote['service_fee']} USD au lieu de {$this->fees->expected($quote['merchandise_subtotal'])} USD."]
            : [];

        $minimum = $this->minimum->isMissed($quote['merchandise_subtotal'])
            ? ["Marchandise : {$quote['merchandise_subtotal']} USD, sous le minimum de {$this->minimum->amount()} USD par commande."]
            : [];

        return [...$minimum, ...$fee, ...$reducedPrices];
    }

    /**
     * Prévient ceux qui peuvent accorder la réduction, seulement si elle a changé.
     *
     * @param array<string, mixed> $row
     * @param list<string>         $reductions
     * @param list<string>         $before
     */
    private function askApproval(int $id, array $row, array $reductions, array $before): void
    {
        if ($reductions === [] || $reductions === $before) {
            return;
        }

        $this->notifications->notifyTeam('quotes.discount', 'Devis à valider : réduction ou petite commande', "Motif : {$row['fee_reason']}. " . mb_strimwidth(implode(' ', $reductions), 0, 1000, '…'), 'quote', $id);
    }

    /**
     * La règle a pu changer depuis le brouillon : le contrôle se refait à l'envoi.
     *
     * @param array<string, mixed> $draft
     */
    private function assertAllowed(array $draft, bool $mayDiscount): void
    {
        $reductions = $this->reductions($draft, $this->reducedPrices((int) $draft['inquiry_id'], $this->quotes->items((int) $draft['id'])));

        if ($reductions === []) {
            return;
        }

        if (! $mayDiscount) {
            throw ApiException::forbidden('Seul un super administrateur peut envoyer ce devis. ' . implode(' ', $reductions));
        }

        if ($draft['fee_reason'] === null) {
            throw ApiException::conflict("Indiquez le motif dans le devis avant de l'envoyer. " . implode(' ', $reductions));
        }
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
