<?php

namespace App\Domain\Dashboards\ValueObject;

use InvalidArgumentException;

final readonly class DashboardMemberRole
{
    /**
     * member role code を保持する。許可される role の集合は master table
     * （dashboard_member_roles）で管理するため、ここでは空文字でないことのみを保証する。
     */
    public function __construct(private string $value)
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException('Dashboard member role must not be empty.');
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
