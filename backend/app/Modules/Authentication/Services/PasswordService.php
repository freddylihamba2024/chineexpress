<?php

namespace App\Modules\Authentication\Services;

use App\Libraries\CurrentUser;
use App\Libraries\Messaging\Mailer;
use App\Libraries\RateLimit;
use App\Modules\Users\Services\AccountService;

final class PasswordService
{
    private const PURPOSE = 'password_reset';

    public function __construct(
        private readonly VerificationCodeService $codes,
        private readonly AccountService $accounts,
        private readonly SessionService $sessions,
        private readonly Mailer $mailer,
    ) {
    }

    public static function create(): self
    {
        return new self(VerificationCodeService::create(), AccountService::create(), SessionService::create(), new Mailer());
    }

    /** Ne signale jamais si le compte existe ou s'il a un e-mail. */
    public function requestReset(string $identifier): void
    {
        $user = $this->accounts->findByLogin($identifier);

        if ($user === null || $user['email'] === null || ! in_array($user['status'], ['active', 'pending'], true)) {
            return;
        }

        if (RateLimit::allows('reset_code', (string) $user['id'], 3, 900)) {
            $this->sendCode($user);
        }
    }

    /** @param array<string, mixed> $user Profil avec un e-mail */
    public function sendCode(array $user): void
    {
        $code    = $this->codes->issue($user['id'], self::PURPOSE);
        $minutes = VerificationCodeService::VALID_MINUTES;

        $this->mailer->send(
            $user['email'],
            'Votre code Chine Express RDC',
            "Bonjour {$user['first_name']},\n\nVotre code pour choisir un mot de passe : {$code}\n"
            . "Il est valable {$minutes} minutes. Ne le partagez avec personne.\n\n"
            . "Si vous n'êtes pas à l'origine de cette demande, ignorez ce message.",
        );
    }

    public function reset(string $identifier, string $code, string $newPassword): void
    {
        $user = $this->accounts->findByLogin($identifier) ?? throw VerificationCodeService::refused();

        $this->codes->redeem($user['id'], self::PURPOSE, $code, function () use ($user, $newPassword): void {
            $this->accounts->setPassword($user['id'], $newPassword);
            $this->accounts->confirmByEmail($user['id']);
            $this->sessions->closeAll($user['id']);
        });
    }

    /** Ferme les autres sessions, garde celle en cours. */
    public function change(CurrentUser $user, string $currentPassword, string $newPassword): void
    {
        $this->accounts->assertPassword($user->id, $currentPassword);

        $this->accounts->atomic(function () use ($user, $newPassword): void {
            $this->accounts->setPassword($user->id, $newPassword);
            $this->sessions->closeAll($user->id, $user->sessionId);
        });
    }
}
