<?php

namespace App\Domain\Dashboards\ValueObject;

use InvalidArgumentException;

final readonly class WidgetType
{
    /**
     * widget の表示種別 code を保持する。許可される値の集合は master table（widget_types）で
     * 管理するため、ここでは空文字でないことのみを保証する。
     */
    public function __construct(private string $value)
    {
        if (trim($value) === '') {
            throw new InvalidArgumentException('Widget type must not be empty.');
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
