<?php

namespace App\Commands;

use App\Libraries\Messaging\Mailer;
use App\Libraries\Messaging\WhatsApp;
use App\Libraries\PhoneNumber;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** Vérifie les identifiants SMTP et WhatsApp saisis dans .env, en s'écrivant à soi-même. */
final class TestMessaging extends BaseCommand
{
    protected $group       = 'Chine Express';
    protected $name        = 'messaging:test';
    protected $description = 'Envoie un message de test par e-mail ou WhatsApp.';
    protected $usage       = 'messaging:test <adresse e-mail ou numéro WhatsApp>';
    protected $arguments   = ['destinataire' => 'Votre adresse e-mail ou votre numéro (+243812345678)'];

    public function run(array $params): int
    {
        $to = $params[0] ?? CLI::prompt('E-mail ou numéro WhatsApp', null, 'required');

        if (str_contains($to, '@')) {
            return $this->report('SMTP', Mailer::isConfigured(), fn (): bool => (new Mailer())->send($to, 'Test Chine Express RDC', "Votre serveur d'envoi fonctionne."));
        }

        $phone = PhoneNumber::normalize($to);

        if ($phone === null) {
            CLI::error('Numéro invalide. Exemple : +243812345678.');

            return EXIT_ERROR;
        }

        return $this->report('WhatsApp', WhatsApp::isConfigured(), fn (): bool => (new WhatsApp())->sendCode($phone, '123456'));
    }

    /** @param callable(): bool $send */
    private function report(string $channel, bool $isConfigured, callable $send): int
    {
        if (! $isConfigured) {
            CLI::error("{$channel} n'est pas configuré dans .env.");

            return EXIT_ERROR;
        }

        if ($send()) {
            CLI::write("{$channel} : message accepté par le serveur. Vérifiez sa réception.", 'green');

            return EXIT_SUCCESS;
        }

        CLI::error("{$channel} : envoi refusé. Détail dans writable/logs.");

        return EXIT_ERROR;
    }
}
