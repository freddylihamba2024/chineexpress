<?php

namespace App\Modules\Notifications\Enums;

use App\Libraries\Messaging\EmailMessage;
use App\Modules\Payments\Services\PaymentEmailService;
use App\Modules\Quotations\Services\InquiryEmailService;
use App\Modules\Quotations\Services\QuoteEmailService;

/** E-mails mis en forme. Composés au moment de l'envoi, avec les données les plus récentes. */
enum EmailTemplate: string
{
    /** À l'équipe */
    case InquirySubmitted = 'inquiry_submitted';

    /** Au client */
    case InquiryReceived = 'inquiry_received';

    /** Au client, avec le devis en PDF */
    case QuoteReady = 'quote_ready';

    /** Au client, avant l'expiration de son devis */
    case QuoteReminder = 'quote_reminder';

    /** Au client, avec le reçu en PDF */
    case PaymentReceipt = 'payment_receipt';

    public function compose(int $targetId): EmailMessage
    {
        return match ($this) {
            self::InquirySubmitted => InquiryEmailService::create()->submitted($targetId),
            self::InquiryReceived  => InquiryEmailService::create()->received($targetId),
            self::QuoteReady       => QuoteEmailService::create()->ready($targetId),
            self::QuoteReminder    => QuoteEmailService::create()->reminder($targetId),
            self::PaymentReceipt   => PaymentEmailService::create()->receipt($targetId),
        };
    }

    /** Un message en attente peut devenir inutile, par exemple celui d'un devis accepté ou retiré entre-temps. */
    public function isStillUseful(int $targetId): bool
    {
        return ! in_array($this, [self::QuoteReady, self::QuoteReminder], true) || QuoteEmailService::create()->awaitsAnswer($targetId);
    }
}
