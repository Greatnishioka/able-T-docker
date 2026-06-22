<?php

namespace App\Domain\Auth\ValueObject;

use App\Domain\Common\ValueObject\Email;

final readonly class AuthenticatedUserEmail extends Email
{
    /**
     * 認証済み user の email を生成する。
     */
    public static function create(string $value): static
    {
        return new self($value);
    }
}
