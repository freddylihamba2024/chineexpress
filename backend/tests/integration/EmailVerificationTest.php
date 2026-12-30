<?php

namespace Tests\integration;

use App\Exceptions\ApiException;
use App\Modules\Authentication\Services\AuthService;
use App\Modules\Authentication\Services\EmailService;
use App\Modules\Authentication\Services\VerificationCodeService;
use CodeIgniter\Test\CIUnitTestCase;
use Config\Auth;
use Config\Email;

/**
 * Code envoyé à l'inscription et contact exigé avant une demande de devis.
 * Nécessite une base MySQL de test migrée ; ignoré sinon. Chaque test est annulé à la fin.
 *
 * @internal
 */
final class EmailVerificationTest extends CIUnitTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (config('Database')->tests['DBDriver'] !== 'MySQLi') {
            $this->markTestSkipped('Aucune base MySQL de test configurée.');
        }

        // Aucun message réel : sans serveur, l'e-mail va dans les journaux.
        config(Email::class)->SMTPHost         = '';
        config(Auth::class)->jwtSecret         = str_repeat('t', 32);
        config(Auth::class)->contactCheckSince = '2000-01-01 00:00:00';
        service('cache')->clean();
        db_connect()->transBegin();
    }

    protected function tearDown(): void
    {
        if (config('Database')->tests['DBDriver'] === 'MySQLi') {
            db_connect()->transRollback();
        }

        parent::tearDown();
    }

    public function testRegistrationSendsACode(): void
    {
        $id = $this->register('client@example.com');

        $this->assertSame(1, $this->pendingCodes($id));
        $this->assertLogContains('notice', 'Votre code pour confirmer votre e-mail');
    }

    public function testRegistrationWithoutEmailStillWorks(): void
    {
        $this->assertSame(0, $this->pendingCodes($this->register(null)));
    }

    public function testInquiryIsRefusedUntilTheCodeIsEntered(): void
    {
        $id = $this->register('client@example.com');
        $this->assertTrue(AuthService::create()->me($id)['needs_contact']);
        $this->assertRefused(409, static fn () => EmailService::create()->assertContactVerified($id));

        $code = VerificationCodeService::create()->issue($id, 'email_verification');
        $this->assertRefused(422, static fn () => EmailService::create()->verify($id, $code === '000000' ? '111111' : '000000'));
        EmailService::create()->verify($id, $code);

        $me = AuthService::create()->me($id);
        $this->assertTrue($me['email_verified']);
        $this->assertFalse($me['needs_contact']);
        EmailService::create()->assertContactVerified($id);
        $this->assertRefused(409, static fn () => EmailService::create()->sendCode($id));
    }

    public function testOlderAccountsAreNotBlocked(): void
    {
        $id = $this->register(null);
        config(Auth::class)->contactCheckSince = '2999-01-01 00:00:00';

        EmailService::create()->assertContactVerified($id);
        $this->assertFalse(AuthService::create()->me($id)['needs_contact']);
    }

    public function testCodeSentToTheOldAddressDoesNotConfirmTheNewOne(): void
    {
        $id   = $this->register('ancien@example.com');
        $code = VerificationCodeService::create()->issue($id, 'email_verification');
        VerificationCodeService::create()->issue($id, 'password_reset');

        // Changer seulement le nom garde le code.
        EmailService::create()->updateIdentity($id, ['first_name' => 'Autre', 'last_name' => 'Nom', 'email' => 'ancien@example.com']);
        $this->assertSame(2, $this->pendingCodes($id));

        EmailService::create()->updateIdentity($id, ['first_name' => 'Autre', 'last_name' => 'Nom', 'email' => 'nouveau@example.com']);
        $this->assertSame(0, $this->pendingCodes($id));
        $this->assertRefused(422, static fn () => EmailService::create()->verify($id, $code));
        $this->assertFalse(AuthService::create()->me($id)['email_verified']);
    }

    private function register(?string $email): int
    {
        AuthService::create()->register([
            'account_type' => 'individual', 'first_name' => 'Test', 'last_name' => 'Client', 'phone' => '+243999000077', 'email' => $email, 'password' => 'motdepasse',
        ]);

        return (int) db_connect()->table('users')->where('phone', '+243999000077')->get()->getRowArray()['id'];
    }

    private function pendingCodes(int $id): int
    {
        return db_connect()->table('verification_codes')->where('user_id', $id)->where('consumed_at', null)->countAllResults();
    }

    private function assertRefused(int $status, callable $action): void
    {
        try {
            $action();
            $this->fail('Un refus était attendu.');
        } catch (ApiException $e) {
            $this->assertSame($status, $e->status);
        }
    }
}
