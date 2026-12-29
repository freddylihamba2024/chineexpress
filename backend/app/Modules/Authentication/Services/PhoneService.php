<?php

namespace App\Modules\Authentication\Services;

use App\Exceptions\ApiException;
use App\Libraries\Messaging\WhatsApp;
use App\Libraries\RateLimit;
use App\Modules\Users\Services\AccountService;

/** Vérification du numéro de téléphone par WhatsApp. */
final class PhoneService
{
    private const PURPOSE = 'phone_verification';

    public function __construct(
        private readonly VerificationCodeService $codes,
        private readonly AccountService $accounts,
        private readonly WhatsApp $whatsApp,
    ) {
    }

    public static function create(): self
    {
        return new self(VerificationCodeService::create(), AccountService::create(), new WhatsApp());
    }

    public function sendCode(int $userId): void
    {
        $user = $this->accounts->profile($userId);

        if ($user['phone_verified']) {
            throw ApiException::conflict('Ce numéro est déjà vérifié.');
        }

        RateLimit::hit('phone_code', (string) $userId, 3, 900);

        if (! $this->whatsApp->sendCode($user['phone'], $this->codes->issue($userId, self::PURPOSE))) {
            throw new ApiException(503, 'whatsapp_unavailable', "Le code n'a pas pu être envoyé sur WhatsApp. Réessayez plus tard.");
        }
    }

    public function verify(int $userId, string $code): void
    {
        RateLimit::hit('phone_verify', (string) $userId, 10, 900);

        $this->codes->redeem($userId, self::PURPOSE, $code, fn () => $this->accounts->confirmPhone($userId));
    }
}
