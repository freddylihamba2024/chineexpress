<?php

namespace App\Modules\Notifications\Enums;

use App\Libraries\Messaging\EmailMessage;
use App\Modules\Quotations\Services\InquiryEmailService;
use App\Modules\Quotations\Services\QuoteEmailService;

/** E-mails mis en forme. Composés au moment de l'envoi, avec les données les plus récentes. */
enum EmailTemplate: string
{
    /** À l'équipe */
    case InquirySubmitted = 'inquiry_submitted';

    /** Au client */
    case InquiryReceived = 'inquiry_received';

    /** Au client, avant l'expiration de son devis */
    case QuoteReminder = 'quote_reminder';

    public function compose(int $targetId): EmailMessage
    {
        return match ($this) {
            self::InquirySubmitted => InquiryEmailService::create()->submitted($targetId),
            self::InquiryReceived  => InquiryEmailService::create()->received($targetId),
            self::QuoteReminder    => QuoteEmailService::create()->reminder($targetId),
        };
    }

    /** Un message en attente peut devenir inutile, par exemple le rappel d'un devis accepté entre-temps. */
    public function isStillUseful(int $targetId): bool
    {
        return $this !== self::QuoteReminder || QuoteEmailService::create()->awaitsAnswer($targetId);
    }
}
