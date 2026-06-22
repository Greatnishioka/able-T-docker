<?php

namespace App\Domain\CustomTables\ValueObject;

use App\Domain\Common\ValueObject\PositiveIntegerId;

final readonly class CustomTableUserId extends PositiveIntegerId
{
    /**
     * 正の整数から custom table user id を生成する。検証は親 constructor に委譲する。
     */
    public static function create(int|string $value): static
    {
        return new self($value);
    }
}
