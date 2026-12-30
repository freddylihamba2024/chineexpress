<?php

namespace App\Modules\Authentication\Services;

use App\Exceptions\ApiException;
use App\Modules\Authentication\Models\VerificationCodeModel;

/** Codes à six chiffres : un seul valable à la fois, cinq essais, un seul usage. */
final class VerificationCodeService
{
    public const VALID_MINUTES = 15;

    private const MAX_ATTEMPTS = 5;

    public function __construct(private readonly VerificationCodeModel $codes)
    {
    }

    public static function create(): self
    {
        return new self(model(VerificationCodeModel::class));
    }

    /** @return string Code à envoyer ; seule son empreinte est conservée */
    public function issue(int $userId, string $purpose): string
    {
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        $this->codes->atomic(fn () => $this->codes->replaceCode($userId, $purpose, password_hash($code, PASSWORD_BCRYPT), self::VALID_MINUTES * 60));

        return $code;
    }

    /** @param callable(): void $action Exécutée une seule fois, dans la même transaction que l'utilisation du code */
    public function redeem(int $userId, string $purpose, string $code, callable $action): void
    {
        $hash = $this->codes->takeAttempt($userId, $purpose, self::MAX_ATTEMPTS);

        if ($hash === null || ! password_verify($code, $hash)) {
            throw self::refused();
        }

        $this->codes->atomic(function () use ($userId, $purpose, $action): void {
            // Deux requêtes simultanées avec le même code : une seule réussit.
            if ($this->codes->consumeAll($userId, $purpose) === 0) {
                throw self::refused();
            }

            $action();
        });
    }

    public function cancel(int $userId, string $purpose): void
    {
        $this->codes->consumeAll($userId, $purpose);
    }

    public static function refused(): ApiException
    {
        return ApiException::validation(['code' => 'Code incorrect ou expiré.']);
    }
}
