<?php

namespace App\Commands;

use App\Modules\Administration\Services\ExchangeRateService;
use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Quotations\Services\QuoteService;
use App\Modules\Quotations\Services\SourcingService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

/** À lancer chaque minute par le planificateur du serveur (cron). */
final class RunTasks extends BaseCommand
{
    protected $group       = 'Chine Express';
    protected $name        = 'tasks:run';
    protected $description = 'Rappelle puis fait expirer les devis, suit le taux du yuan et envoie les e-mails et messages WhatsApp en attente.';

    public function run(array $params): int
    {
        ExchangeRateService::create()->followYuan();
        $quotes    = QuoteService::create()->expireOverdue();
        $reminders = QuoteService::create()->remindExpiring();
        $proposals = SourcingService::create()->expireOverdue();
        $messages  = NotificationService::create()->dispatchQueue();

        CLI::write("Devis expirés : {$quotes}. Rappels : {$reminders}. Propositions expirées : {$proposals}. Messages envoyés : {$messages['sent']}, reportés : {$messages['postponed']}, en échec : {$messages['failed']}.");

        return EXIT_SUCCESS;
    }
}
