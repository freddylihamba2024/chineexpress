<?php

namespace App\Libraries\Messaging;

/** Remplace un canal non configuré pendant le développement. */
final class MessageLog
{
    public static function write(string $channel, string $setting, string $to, string $text): bool
    {
        if (ENVIRONMENT === 'production') {
            // Le contenu peut inclure un code : il n'est jamais journalisé en production.
            log_message('critical', "Message {$channel} non envoyé : {$setting} n'est pas configuré.");

            return false;
        }

        log_message('notice', "Message {$channel} non envoyé, écrit ici (développement seulement) pour {$to} :\n{$text}");

        return true;
    }
}
