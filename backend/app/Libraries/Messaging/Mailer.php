<?php

namespace App\Libraries\Messaging;

use CodeIgniter\Email\Email as Transport;
use Config\Email;

/** Envoi d'e-mails par SMTP. Sans serveur configuré, le message est écrit dans les journaux, sauf en production. */
final class Mailer
{
    private const SIGNATURE = "\n\nChine Express RDC\nImportez plus facilement de la Chine en RDC";

    public static function isConfigured(): bool
    {
        return config(Email::class)->SMTPHost !== '';
    }

    /** Vrai si un message a une destination : serveur SMTP, ou journaux hors production. */
    public static function isAvailable(): bool
    {
        return self::isConfigured() || ENVIRONMENT !== 'production';
    }

    public function send(string $to, string $subject, string $body): bool
    {
        if (! self::isConfigured()) {
            return MessageLog::write('e-mail', 'email.SMTPHost', $to, $subject . "\n" . $body);
        }

        $mail = $this->prepare($to, $subject);
        $mail->setMessage($body . self::SIGNATURE);

        return $this->dispatch($mail);
    }

    public function sendMessage(string $to, EmailMessage $message): bool
    {
        if (! self::isConfigured()) {
            return MessageLog::write('e-mail', 'email.SMTPHost', $to, $message->subject . "\n" . $message->text);
        }

        $mail = $this->prepare($to, $message->subject);
        $mail->setMailType('html');
        $html = $message->html;

        // Images jointes au message : elles s'affichent sans que le site soit accessible.
        foreach ($message->images as $name => $content) {
            $mail->attach($content, 'inline', $name, str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg');
            $html = str_replace('"cid:' . $name . '"', '"cid:' . $mail->setAttachmentCID($name) . '"', $html);
        }

        foreach ($message->pdfs as $name => $content) {
            $mail->attach($content, 'attachment', $name, 'application/pdf');
        }

        $mail->setMessage($html);
        $mail->setAltMessage($message->text . self::SIGNATURE);

        return $this->dispatch($mail);
    }

    private function prepare(string $to, string $subject): Transport
    {
        $config = config(Email::class);
        $mail   = service('email', null, false);
        $mail->setFrom($config->fromEmail ?: $config->SMTPUser, $config->fromName);
        $mail->setTo($to);
        $mail->setSubject($subject);

        return $mail;
    }

    private function dispatch(Transport $mail): bool
    {
        if ($mail->send(false)) {
            return true;
        }

        log_message('error', "Échec de l'envoi d'un e-mail. Vérifiez la configuration SMTP avec « php spark messaging:test ».");

        return false;
    }
}
