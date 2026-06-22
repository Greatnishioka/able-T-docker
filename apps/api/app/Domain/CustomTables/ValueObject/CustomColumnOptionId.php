<?php

namespace App\Domain\CustomTables\ValueObject;

use App\Domain\Common\ValueObject\PositiveIntegerId;

final readonly class CustomColumnOptionId extends PositiveIntegerId
{
    /**
     * 正の整数から custom column option id を生成する。
     */
    public static function create(int|string $value): static
    {
        return new self($value);
    }
}
