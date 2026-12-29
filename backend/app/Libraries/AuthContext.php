<?php

namespace App\Libraries;

use App\Exceptions\ApiException;

final class AuthContext
{
    private ?CurrentUser $user = null;

    public function set(?CurrentUser $user): void
    {
        $this->user = $user;
    }

    public function user(): CurrentUser
    {
        return $this->user ?? throw ApiException::unauthorized();
    }

    public function idOrNull(): ?int
    {
        return $this->user?->id;
    }
}
