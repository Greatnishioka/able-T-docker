<?php

namespace App\Domain\Common\ValueObject;

use InvalidArgumentException;

abstract readonly class PositiveIntegerId
{
    protected int $value;

    // DB からは string で取得されることがあるため、string も受け入れる。
    public function __construct(int|string $value)
    {
        $value = (int) $value;
        if ($value <= 0) {
            throw new InvalidArgumentException('Value must be a positive integer.');
        }
        $this->value = $value;
    }

    abstract protected static function create(int|string $value): static;

    public function getValue(): int
    {
        return $this->value;
    }

    public function __toString(): string
    {
        return (string) $this->value;
    }

    public function equals(PositiveIntegerId $other): bool
    {
        return $this->value === $other->getValue();
    }

    /**
     * serialize 時に保持する値を返します。
     *
     * @return array{value: int}
     */
    public function __serialize(): array
    {
        return ['value' => $this->value];
    }

    /**
     * serialize された値から復元します。
     *
     * @param  array{value: int|string}  $data
     */
    public function __unserialize(array $data): void
    {
        $this->value = (int) $data['value'];
    }
}
