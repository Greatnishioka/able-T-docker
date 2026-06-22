<?php

namespace App\Domain\Auth\ValueObject;

use App\Domain\Common\ValueObject\PositiveIntegerId;

final readonly class AuthenticatedUserId extends PositiveIntegerId
{
    /**
     * 正の整数から authenticated user id を生成する。検証は親 constructor に委譲する。
     */
    public static function create(int|string $value): static
    {
        return new self($value);
    }
}
