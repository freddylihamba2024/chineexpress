<?php

namespace App\Modules\Quotations\Services;

use App\Exceptions\ApiException;
use App\Libraries\Dates;
use App\Modules\Administration\Services\AuditService;
use App\Modules\Customers\Services\AddressService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Orders\Services\OrderService;
use App\Modules\Quotations\DTO\QuoteData;
use App\Modules\Quotations\Enums\InquiryStatus;
use App\Modules\Quotations\Enums\QuoteStatus;
use App\Modules\Quotations\Models\QuoteModel;
use App\Modules\Support\Services\ConversationService;

/** Devis vus par le client, et sa réponse. */
final class QuoteResponseService
{
    public function __construct(
        private readonly QuoteModel $quotes,
        private readonly InquiryService $inquiries,
        private readonly NotificationService $notifications,
        private readonly AuditService $audit,
    ) {
    }

    public static function create(): self
    {
        return new self(model(QuoteModel::class), InquiryService::create(), NotificationService::create(), AuditService::create());
    }

    /** @return array{rows: list<array<string, mixed>>, total: int} */
    public function page(int $customerId, ?string $status, ?int $inquiryId, int $page, int $perPage): array
    {
        $result         = $this->quotes->pageOfQuotes(['customer_id' => $customerId, 'status' => $status, 'inquiry_id' => $inquiryId], $page, $perPage);
        $result['rows'] = array_map(QuoteData::row(...), $result['rows']);

        return $result;
    }

    /** @return array<string, mixed> */
    public function details(int $id, int $customerId): array
    {
        $row = $this->owned($id, $customerId);

        return QuoteData::row($row) + QuoteData::terms($row) + ['items' => array_map(QuoteData::item(...), $this->quotes->items($id))];
    }

    /** @return int Commande créée */
    public function accept(int $id, int $customerId, int $addressId, ?string $note): int
    {
        $quote = $this->owned($id, $customerId);
        AddressService::create()->owned($addressId, $customerId, 'delivery_address_id');

        return $this->quotes->atomic(function () use ($id, $quote, $addressId, $note): int {
            $this->answer($quote, QuoteStatus::Accepted, InquiryStatus::Converted);
            $orderId = OrderService::create()->openFromQuote($quote, $this->quotes->items($id), $addressId, $note);
            $this->audit->record('quote.accepted', 'quote', $id, null, ['order_id' => $orderId]);
            $this->notifications->notifyTeam('orders.update', "Devis {$quote['quote_number']} accepté", "Total : {$quote['total_amount']} USD", 'order', $orderId);

            return $orderId;
        });
    }

    /** Le motif est envoyé à l'équipe dans une conversation, pour qu'elle puisse y répondre. */
    public function reject(int $id, int $customerId, ?string $reason, bool $wantsRevision): void
    {
        $quote = $this->owned($id, $customerId);

        if ($wantsRevision && $reason === null) {
            throw ApiException::validation(['reason' => 'Dites-nous ce qu’il faut changer.']);
        }

        $this->quotes->atomic(function () use ($id, $customerId, $quote, $reason, $wantsRevision): void {
            $this->answer($quote, QuoteStatus::Rejected, $wantsRevision ? InquiryStatus::UnderReview : InquiryStatus::Rejected);
            $this->audit->record('quote.rejected', 'quote', $id, null, ['reason' => $reason, 'wants_revision' => $wantsRevision]);
            $this->notifications->notifyTeam('quotes.update', $wantsRevision ? "Révision demandée : {$quote['quote_number']}" : "Devis {$quote['quote_number']} refusé", $reason ?? 'Sans motif.', 'quote', $id);

            if ($reason !== null) {
                ConversationService::create()->open($customerId, ($wantsRevision ? 'Révision du devis ' : 'Refus du devis ') . $quote['quote_number'], $reason);
            }
        });
    }

    /** @param array<string, mixed> $quote */
    private function answer(array $quote, QuoteStatus $answer, InquiryStatus $inquiryStatus): void
    {
        $this->inquiries->lockOpen((int) $quote['inquiry_id']);
        $current = $this->quotes->lock((int) $quote['id']);

        if ($current['status'] !== QuoteStatus::Sent->value) {
            throw ApiException::conflict("Ce devis n'attend plus de réponse.");
        }

        if (QuoteData::isExpired($current)) {
            throw ApiException::conflict('Ce devis a expiré. Demandez-nous un nouveau devis.');
        }

        $this->quotes->change((int) $quote['id'], ['status' => $answer->value, 'responded_at' => Dates::now()]);
        $this->inquiries->follow((int) $quote['inquiry_id'], $inquiryStatus);
    }

    /** @return array<string, mixed> */
    private function owned(int $id, int $customerId): array
    {
        $row = $this->quotes->findQuote($id);

        return $row !== null && (int) $row['customer_id'] === $customerId && $row['status'] !== QuoteStatus::Draft->value
            ? $row
            : throw ApiException::notFound('Devis introuvable.');
    }
}
