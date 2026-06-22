<?php

namespace App\Domain\Common\ValueObject;

use InvalidArgumentException;

abstract readonly class Email
{
    protected string $value;

    public function __construct(string $value)
    {
        if (! filter_var($value, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Value must be a valid email address.');
        }
        $this->value = $value;
    }

    abstract protected static function create(string $value): static;

    public function getValue(): string
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }

    public function equals(Email $other): bool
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
        $this->value = (string) $data['value'];
    }
}
