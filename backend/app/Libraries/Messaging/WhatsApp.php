<?php

namespace App\Libraries\Messaging;

use Config\WhatsApp as Settings;
use Throwable;

/** Envoi par l'API WhatsApp Cloud. Un message hors conversation doit utiliser un modèle approuvé par Meta. */
final class WhatsApp
{
    public static function isConfigured(): bool
    {
        $config = config(Settings::class);

        return $config->accessToken !== '' && $config->phoneNumberId !== '';
    }

    public static function canNotify(): bool
    {
        return self::isConfigured() && config(Settings::class)->notificationTemplate !== '';
    }

    public function sendCode(string $phone, string $code): bool
    {
        if (! self::isConfigured()) {
            return MessageLog::write('WhatsApp', 'whatsapp.accessToken ou whatsapp.phoneNumberId', $phone, "Votre code de vérification : {$code}");
        }

        // Meta exige le code deux fois : dans le texte et dans le bouton « Copier ».
        return $this->sendTemplate($phone, config(Settings::class)->codeTemplate, [
            ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]],
            ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $code]]],
        ]);
    }

    public function sendNotification(string $phone, string $title, string $body): bool
    {
        // Les variables d'un modèle n'acceptent pas les retours à la ligne.
        $text = static fn (string $value): array => ['type' => 'text', 'text' => mb_substr(trim((string) preg_replace('/\s+/', ' ', $value)), 0, 900)];

        return $this->sendTemplate($phone, config(Settings::class)->notificationTemplate, [
            ['type' => 'body', 'parameters' => [$text($title), $text($body)]],
        ]);
    }

    /** @param list<array<string, mixed>> $components */
    private function sendTemplate(string $phone, string $template, array $components): bool
    {
        $config = config(Settings::class);

        try {
            $response = service('curlrequest', [], null, null, false)->post("{$config->baseUrl}/{$config->apiVersion}/{$config->phoneNumberId}/messages", [
                'headers'     => ['Authorization' => 'Bearer ' . $config->accessToken],
                'http_errors' => false,
                'timeout'     => 10,
                'json'        => [
                    'messaging_product' => 'whatsapp',
                    'recipient_type'    => 'individual',
                    'to'                => ltrim($phone, '+'),
                    'type'              => 'template',
                    'template'          => ['name' => $template, 'language' => ['code' => $config->language], 'components' => $components],
                ],
            ]);
        } catch (Throwable $e) {
            log_message('error', 'WhatsApp injoignable : {type}.', ['type' => $e::class]);

            return false;
        }

        if ($response->getStatusCode() === 200) {
            return true;
        }

        $error = json_decode((string) $response->getBody(), true)['error'] ?? [];
        log_message('error', 'WhatsApp a refusé un message : HTTP {status}, code {code}, {message}', [
            'status'  => $response->getStatusCode(),
            'code'    => $error['code'] ?? '?',
            'message' => $error['message'] ?? 'réponse illisible',
        ]);

        return false;
    }
}
