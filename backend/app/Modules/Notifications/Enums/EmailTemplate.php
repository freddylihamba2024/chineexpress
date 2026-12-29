<?php

namespace App\Modules\Notifications\Enums;

use App\Libraries\Messaging\EmailMessage;
use App\Modules\Quotations\Services\InquiryEmailService;

/** E-mails mis en forme. Composés au moment de l'envoi, avec les données les plus récentes. */
enum EmailTemplate: string
{
    /** À l'équipe */
    case InquirySubmitted = 'inquiry_submitted';

    /** Au client */
    case InquiryReceived = 'inquiry_received';

    public function compose(int $targetId): EmailMessage
    {
        return match ($this) {
            self::InquirySubmitted => InquiryEmailService::create()->submitted($targetId),
            self::InquiryReceived  => InquiryEmailService::create()->received($targetId),
        };
    }
}
