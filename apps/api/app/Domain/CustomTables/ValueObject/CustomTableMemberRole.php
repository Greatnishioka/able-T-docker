<?php

namespace App\Domain\CustomTables\ValueObject;

use InvalidArgumentException;

final readonly class CustomTableMemberRole
{
    /**
     * member role code を保持する。許可される role の集合は master table（custom_table_member_roles）で
     * 管理するため、ここでは空文字でないことのみを不変条件として保証する。
     */
    public function __construct(private string $value)
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException('Custom table member role must not be empty.');
        }
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }
}
