<?php

namespace App\Domain\Common\ValueObject;

use InvalidArgumentException;

abstract readonly class Uuid
{
    protected string $value;

    public function __construct(string $value)
    {
        if (! $this->is_uuid($value)) {
            throw new InvalidArgumentException('Value must be a valid UUID.');
        }
        $this->value = $value;
    }

    private function is_uuid(string $value): bool
    {
        return preg_match('/^[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}$/', $value) === 1;
    }

    public function getValue(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return $this->value;
    }

    public function equals(Uuid $other): bool
    {
        return $this->value === $other->getValue();
    }

    /**
     * serialize 時に保持する値を返します。
     *
     * @return array{value: string}
     */
    public function __serialize(): array
    {
        return ['value' => $this->value];
    }

    /**
     * serialize された値から復元します。
     *
     * @param  array{value: string}  $data
     */
    public function __unserialize(array $data): void
    {
        $this->value = $data['value'];
    }
}
