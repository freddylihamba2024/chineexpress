<?php

namespace App\Modules\Quotations\Services;

use App\Exceptions\ApiException;
use App\Libraries\Dates;
use App\Libraries\Messaging\EmailMessage;
use App\Modules\Documents\Services\DocumentService;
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

    /** Devis qui vient d'être envoyé, avec son PDF */
    public function ready(int $id): EmailMessage
    {
        $row   = $this->find($id);
        $quote = QuoteResponseService::create()->details($id, (int) $row['customer_id']);

        return $this->message(
            $row,
            "Votre devis {$row['quote_number']} est prêt",
            'Votre devis est prêt',
            'nous avons préparé votre devis. Vous le trouverez aussi en PDF, joint à cet e-mail.',
            ["devis-{$row['quote_number']}.pdf" => DocumentService::create()->quote($quote, (int) $row['customer_id'])],
        );
    }

    /** Rappel avant l'expiration */
    public function reminder(int $id): EmailMessage
    {
        $row = $this->find($id);

        return $this->message($row, "Votre devis {$row['quote_number']} expire bientôt", 'Votre devis expire bientôt', 'votre devis attend toujours votre réponse.');
    }

    /**
     * @param array<string, mixed>  $row
     * @param array<string, string> $pdfs
     */
    private function message(array $row, string $subject, string $heading, string $intro, array $pdfs = []): EmailMessage
    {
        $data = [
            'heading'   => $heading,
            'intro'     => $intro,
            'quote'     => QuoteData::row($row),
            'firstName' => $row['first_name'],
            'items'     => array_map(QuoteData::item(...), $this->quotes->items((int) $row['id'])),
            'deadline'  => Dates::inKinshasa($row['valid_until']),
            'url'       => $this->site->url("/compte/devis/{$row['id']}"),
        ];

        return new EmailMessage(
            $subject,
            view('emails/quote', $data, ['debug' => false, 'saveData' => false]),
            trim(view('emails/quote_text', $data, ['debug' => false, 'saveData' => false])),
            ['logo.png' => (string) file_get_contents(APPPATH . 'Views/emails/logo.png')],
            $pdfs,
        );
    }

    /** @return array<string, mixed> */
    private function find(int $id): array
    {
        return $this->quotes->findQuote($id) ?? throw ApiException::notFound('Devis introuvable.');
    }
}
