<?php

namespace App\Domain\CustomTables\ValueObject;

use InvalidArgumentException;

final readonly class SearchFilterRawValue
{
    /**
     * column type 解決前の raw search value を保持する。
     *
     * @param  array<string, string|int|float>|list<string>|string|int|float|bool|null  $value
     */
    private function __construct(
        private bool $provided,
        private array|string|int|float|bool|null $value
    ) {}

    /**
     * value 未指定状態を生成する。
     */
    public static function missing(): self
    {
        return new self(false, null);
    }

    /**
     * value 指定状態を生成する。
     *
     * @param  array<string, string|int|float>|list<string>|string|int|float|bool|null  $value
     */
    public static function provided(array|string|int|float|bool|null $value): self
    {
        return new self(true, $value);
    }

    /**
     * value が指定されているかを返す。
     */
    public function isProvided(): bool
    {
        return $this->provided;
    }

    /**
     * value が指定されていないことを検証する。
     */
    public function assertMissing(string $field): void
    {
        if ($this->provided) {
            throw new InvalidArgumentException($field.' is not allowed.');
        }
    }

    /**
     * value が指定されていることを検証する。
     */
    public function assertProvided(string $field): void
    {
        if (! $this->provided) {
            throw new InvalidArgumentException($field.' is required.');
        }
    }

    /**
     * raw value を返す。
     *
     * @return array<string, string|int|float>|list<string>|string|int|float|bool|null
     */
    public function raw(): array|string|int|float|bool|null
    {
        return $this->value;
    }
}
