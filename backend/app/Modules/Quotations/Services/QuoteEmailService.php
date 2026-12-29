<?php

namespace App\Modules\Quotations\Services;

use App\Exceptions\ApiException;
use App\Libraries\Dates;
use App\Libraries\Messaging\EmailMessage;
use App\Modules\Quotations\DTO\QuoteData;
use App\Modules\Quotations\Enums\QuoteStatus;
use App\Modules\Quotations\Models\QuoteModel;
use Config\Storefront;

/** Compose les e-mails d'un devis envoyé au client. */
final class QuoteEmailService
{
    public function __construct(private readonly QuoteModel $quotes, private readonly Storefront $site)
    {
    }

    public static function create(): self
    {
        return new self(model(QuoteModel::class), config(Storefront::class));
    }

    /** Faux dès que le client a répondu, ou que le devis est retiré ou expiré. */
    public function awaitsAnswer(int $id): bool
    {
        $quote = $this->quotes->findQuote($id);

        return $quote !== null && QuoteData::row($quote)['status'] === QuoteStatus::Sent->value;
    }

    /** Rappel avant l'expiration */
    public function reminder(int $id): EmailMessage
    {
        $row  = $this->quotes->findQuote($id) ?? throw ApiException::notFound('Devis introuvable.');
        $data = [
            'quote'     => QuoteData::row($row),
            'firstName' => $row['first_name'],
            'items'     => array_map(QuoteData::item(...), $this->quotes->items($id)),
            'deadline'  => Dates::inKinshasa($row['valid_until']),
            'url'       => $this->site->url("/compte/devis/{$id}"),
        ];

        return new EmailMessage(
            "Votre devis {$row['quote_number']} expire bientôt",
            view('emails/quote_reminder', $data, ['debug' => false, 'saveData' => false]),
            trim(view('emails/quote_reminder_text', $data, ['debug' => false, 'saveData' => false])),
            ['logo.png' => (string) file_get_contents(APPPATH . 'Views/emails/logo.png')],
        );
    }
}
