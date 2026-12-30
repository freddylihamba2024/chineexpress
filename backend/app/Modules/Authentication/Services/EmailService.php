<?php

namespace App\Modules\Authentication\Services;

use App\Exceptions\ApiException;
use App\Libraries\Messaging\Mailer;
use App\Libraries\RateLimit;
use App\Modules\Users\Services\AccountService;
use Config\Auth;
use Throwable;

/** Vérification de l'adresse e-mail, et contact vérifié exigé avant une demande de devis. */
final class EmailService
{
    private const PURPOSE = 'email_verification';

    public function __construct(
        private readonly VerificationCodeService $codes,
        private readonly AccountService $accounts,
        private readonly Mailer $mailer,
    ) {
    }

    public static function create(): self
    {
        return new self(VerificationCodeService::create(), AccountService::create(), new Mailer());
    }

    public function sendCode(int $userId): void
    {
        $user = $this->accounts->profile($userId);

        if ($user['email'] === null) {
            throw ApiException::conflict("Ajoutez d'abord un e-mail à votre profil.");
        }

        if ($user['email_verified']) {
            throw ApiException::conflict('Cet e-mail est déjà vérifié.');
        }

        RateLimit::hit('email_code', (string) $userId, 3, 900);

        $code    = $this->codes->issue($userId, self::PURPOSE);
        $minutes = VerificationCodeService::VALID_MINUTES;
        $isSent  = $this->mailer->send(
            $user['email'],
            'Confirmez votre e-mail',
            "Bonjour {$user['first_name']},\n\nVotre code pour confirmer votre e-mail : {$code}\n"
            . "Il est valable {$minutes} minutes. Ne le partagez avec personne.\n\n"
            . "Si vous n'avez pas créé de compte chez nous, ignorez ce message.",
        );

        if (! $isSent) {
            throw new ApiException(503, 'email_unavailable', "Le code n'a pas pu être envoyé par e-mail. Réessayez plus tard.");
        }
    }

    /** À l'inscription : un serveur d'envoi en panne n'empêche pas de créer un compte. */
    public function welcome(int $userId): void
    {
        if ($this->accounts->profile($userId)['email'] === null) {
            return;
        }

        try {
            $this->sendCode($userId);
        } catch (Throwable $e) {
            log_message('error', "Code de vérification non envoyé à l'inscription du compte {id} : {type}.", ['id' => $userId, 'type' => $e::class]);
        }
    }

    public function verify(int $userId, string $code): void
    {
        RateLimit::hit('email_verify', (string) $userId, 10, 900);

        $this->codes->redeem($userId, self::PURPOSE, $code, fn () => $this->accounts->confirmEmail($userId));
    }

    /**
     * Un code envoyé à l'ancienne adresse ne doit pas confirmer la nouvelle.
     *
     * @param array<string, mixed> $data first_name, last_name, email
     */
    public function updateIdentity(int $userId, array $data): void
    {
        $this->accounts->atomic(function () use ($userId, $data): void {
            $before = $this->accounts->profile($userId)['email'];
            $this->accounts->updateIdentity($userId, $data);

            if ($this->accounts->profile($userId)['email'] !== $before) {
                $this->codes->cancel($userId, self::PURPOSE);
                $this->codes->cancel($userId, PasswordService::PURPOSE);
            }
        });
    }

    /** @param array<string, mixed> $user Profil */
    public static function needsContact(array $user): bool
    {
        return $user['account_type'] !== 'staff'
            && ! $user['email_verified']
            && ! $user['phone_verified']
            // Les comptes ouverts avant cette règle gardent leurs droits.
            && $user['created_at'] >= config(Auth::class)->contactCheckSince;
    }

    public function assertContactVerified(int $userId): void
    {
        if (self::needsContact($this->accounts->profile($userId))) {
            throw new ApiException(409, 'contact_unverified', "Confirmez votre e-mail ou votre numéro avant d'envoyer votre demande.");
        }
    }
}
