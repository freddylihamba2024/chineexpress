<?php

namespace Tests\integration;

use App\Modules\Notifications\Services\NotificationService;
use App\Modules\Quotations\Models\QuoteModel;
use App\Modules\Quotations\Services\InquiryService;
use App\Modules\Quotations\Services\QuoteEmailService;
use App\Modules\Quotations\Services\QuoteService;
use App\Modules\Users\Enums\Role;
use App\Modules\Users\Services\AccountService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Email;
use DateTimeImmutable;

/**
 * Rappel avant l'expiration d'un devis, et nouvel essai des messages en échec.
 * Nécessite une base MySQL de test migrée ; ignoré sinon. Chaque test est annulé à la fin.
 *
 * @internal
 */
final class QuoteReminderTest extends CIUnitTestCase
{
    private const NOON  = '2026-12-29T12:00:00+01:00';
    private const NIGHT = '2026-12-29T22:00:00+01:00';

    private string $host;
    private int $port;

    protected function setUp(): void
    {
        parent::setUp();

        if (config('Database')->tests['DBDriver'] !== 'MySQLi') {
            $this->markTestSkipped('Aucune base MySQL de test configurée.');
        }

        // Sans serveur, les messages vont dans les journaux et sont considérés comme envoyés.
        $this->host = config(Email::class)->SMTPHost;
        $this->port = config(Email::class)->SMTPPort;
        config(Email::class)->SMTPHost = '';

        db_connect()->transBegin();
        db_connect()->query("UPDATE notifications SET status = 'sent' WHERE status = 'queued'");
    }

    protected function tearDown(): void
    {
        if (config('Database')->tests['DBDriver'] === 'MySQLi') {
            db_connect()->transRollback();
            config(Email::class)->SMTPHost = $this->host;
            config(Email::class)->SMTPPort = $this->port;
        }

        parent::tearDown();
    }

    public function testCustomerIsRemindedOnlyOnce(): void
    {
        $id = $this->sentQuote(sentHoursAgo: 50, hoursLeft: 20);

        $this->remind(self::NOON);
        $this->remind(self::NOON);

        $this->assertCount(1, $this->reminders($id));
        $this->assertSame(1, db_connect()->table('notifications')->where('channel', 'in_app')->like('title', 'expire bientôt')->where("JSON_EXTRACT(data, '$.id') = {$id}", null, false)->countAllResults());
    }

    public function testNoReminderAtNightTooEarlyOrJustAfterSending(): void
    {
        $due   = $this->sentQuote(sentHoursAgo: 50, hoursLeft: 20);
        $early = $this->sentQuote(sentHoursAgo: 50, hoursLeft: 30);
        $fresh = $this->sentQuote(sentHoursAgo: 2, hoursLeft: 20);
        $past  = $this->sentQuote(sentHoursAgo: 50, hoursLeft: -1);

        $this->remind(self::NIGHT);
        $this->assertCount(0, $this->reminders($due));

        $this->remind(self::NOON);
        $this->assertCount(1, $this->reminders($due));

        foreach ([$early, $fresh, $past] as $id) {
            $this->assertCount(0, $this->reminders($id));
        }
    }

    public function testReminderIsDroppedWhenTheCustomerHasAnswered(): void
    {
        $id = $this->sentQuote(sentHoursAgo: 50, hoursLeft: 20);
        $this->remind(self::NOON);
        model(QuoteModel::class)->change($id, ['status' => 'accepted']);
        NotificationService::create()->dispatchQueue();

        $this->assertCount(0, $this->reminders($id));
    }

    public function testEmailShowsDeadlineTotalAndLink(): void
    {
        $id = $this->sentQuote(sentHoursAgo: 50, hoursLeft: 20);
        model(QuoteModel::class)->change($id, ['valid_until' => '2030-06-01 13:00:00']);
        $email = QuoteEmailService::create()->reminder($id);

        foreach ([$email->html, $email->text] as $content) {
            $content = str_replace("\u{00A0}", ' ', $content);

            foreach (['01/06/2030 à 14:00', '110,00 USD', "/compte/devis/{$id}"] as $expected) {
                $this->assertStringContainsString($expected, $content);
            }
        }

        $this->assertStringContainsString('Sac &lt;b&gt;', $email->html);
    }

    public function testSentQuoteIsEmailedWithItsPdf(): void
    {
        $id = $this->sentQuote(sentHoursAgo: 50, hoursLeft: 20);
        model(QuoteModel::class)->change($id, ['status' => 'draft', 'sent_at' => null]);
        QuoteService::create()->send($id, true);

        $this->assertCount(1, $this->emails($id, 'quote_ready'));
        $email = QuoteEmailService::create()->ready($id);
        $this->assertStringContainsString('est prêt', $email->subject);
        $this->assertStringContainsString('joint à cet e-mail', $email->html);
        $this->assertCount(1, $email->pdfs);
        $this->assertMatchesRegularExpression('/^devis-DEV-[\d-]+\.pdf$/', array_key_first($email->pdfs));
        $this->assertStringStartsWith('%PDF-', array_values($email->pdfs)[0]);
        $this->assertSame([], QuoteEmailService::create()->reminder($id)->pdfs);

        // Retiré avant le passage de la tâche planifiée : l'e-mail ne part pas.
        QuoteService::create()->withdraw($id);
        NotificationService::create()->dispatchQueue();
        $this->assertCount(0, $this->emails($id, 'quote_ready'));
    }

    public function testFailedMessageIsRetriedLaterThenAbandoned(): void
    {
        $id = $this->sentQuote(sentHoursAgo: 50, hoursLeft: 20);
        $this->remind(self::NOON);
        $row = $this->reminders($id)[0]['id'];

        // Port fermé : chaque envoi échoue aussitôt.
        config(Email::class)->SMTPHost = '127.0.0.1';
        config(Email::class)->SMTPPort = 1;

        foreach ([5, 30, 120, 720] as $index => $minutes) {
            $this->assertSame(['sent' => 0, 'postponed' => 1, 'failed' => 0], NotificationService::create()->dispatchQueue());
            // Rien ne repart avant la fin du délai.
            $this->assertSame(['sent' => 0, 'postponed' => 0, 'failed' => 0], NotificationService::create()->dispatchQueue());

            $state = db_connect()->query('SELECT status, attempts, TIMESTAMPDIFF(SECOND, UTC_TIMESTAMP(), next_attempt_at) AS wait FROM notifications WHERE id = ?', [$row])->getRowArray();
            $this->assertSame('queued', $state['status']);
            $this->assertSame($index + 1, (int) $state['attempts']);
            $this->assertEqualsWithDelta($minutes * 60, (int) $state['wait'], 10);
            db_connect()->query('UPDATE notifications SET next_attempt_at = UTC_TIMESTAMP() WHERE id = ?', [$row]);
        }

        $this->assertSame(['sent' => 0, 'postponed' => 0, 'failed' => 1], NotificationService::create()->dispatchQueue());
        $this->assertSame('failed', $this->reminders($id)[0]['status']);
    }

    public function testPostponedMessageIsSentOnceTheServerIsBack(): void
    {
        $id = $this->sentQuote(sentHoursAgo: 50, hoursLeft: 20);
        $this->remind(self::NOON);
        db_connect()->query('UPDATE notifications SET attempts = 2, next_attempt_at = UTC_TIMESTAMP() WHERE id = ?', [$this->reminders($id)[0]['id']]);

        $this->assertSame(['sent' => 1, 'postponed' => 0, 'failed' => 0], NotificationService::create()->dispatchQueue());
        $this->assertSame('sent', $this->reminders($id)[0]['status']);
    }

    private function remind(string $now): void
    {
        QuoteService::create()->remindExpiring(new DateTimeImmutable($now));
    }

    /** @return list<array<string, mixed>> E-mails de rappel de ce devis */
    private function reminders(int $quoteId): array
    {
        return $this->emails($quoteId, 'quote_reminder');
    }

    /** @return list<array<string, mixed>> */
    private function emails(int $quoteId, string $template): array
    {
        return array_values(array_filter(
            db_connect()->table('notifications')->where('channel', 'email')->like('data', $template)->get()->getResultArray(),
            static fn (array $row): bool => json_decode($row['data'], true)['id'] === $quoteId,
        ));
    }

    private function sentQuote(int $sentHoursAgo, int $hoursLeft): int
    {
        static $n = 0;
        $n++;
        $customer = $this->member(Role::Customer, sprintf('+2439991%05d', $n), "client{$n}@example.com");
        $admin    = $this->member(Role::SuperAdmin, sprintf('+2439992%05d', $n), null);
        $inquiry  = InquiryService::create()->submit($customer, ['title' => null, 'message' => null, 'preferred_currency' => null, 'destination_address_id' => null], [
            ['product_id' => null, 'variant_id' => null, 'product_name' => 'Sac <b>', 'reference_url' => null, 'quantity' => 10, 'specifications' => null, 'note' => null],
        ]);
        $item  = (int) db_connect()->table('inquiry_items')->where('inquiry_id', $inquiry)->get()->getRowArray()['id'];
        $quote = QuoteService::create()->draft($inquiry, [
            'service_fee' => '10', 'other_fees' => '0', 'shipping_estimate' => null, 'payment_terms' => null, 'terms' => null, 'estimated_delay_days' => null, 'valid_until' => null,
        ], [['inquiry_item_id' => $item, 'supplier_quote_id' => null, 'description' => null, 'quantity' => 10, 'unit_price' => '10']], $admin);

        model(QuoteModel::class)->change($quote, [
            'status'      => 'sent',
            'sent_at'     => gmdate('Y-m-d H:i:s', time() - $sentHoursAgo * 3600),
            'valid_until' => gmdate('Y-m-d H:i:s', time() + $hoursLeft * 3600),
        ]);
        db_connect()->query("UPDATE notifications SET status = 'sent' WHERE status = 'queued'");

        return $quote;
    }

    private function member(Role $role, string $phone, ?string $email): int
    {
        return AccountService::create()->open([
            'first_name'   => 'Test', 'last_name' => 'Rappel', 'phone' => $phone, 'email' => $email, 'password' => 'motdepasse',
            'account_type' => $role->isStaff() ? 'staff' : 'individual',
        ], [$role]);
    }
}
