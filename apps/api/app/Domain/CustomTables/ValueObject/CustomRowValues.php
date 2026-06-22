<?php

namespace App\Domain\CustomTables\ValueObject;

final readonly class CustomRowValues
{
    /**
     * @param  array<string, string|bool|null>  $values
     */
    public function __construct(private array $values)
    {
        foreach (array_keys($values) as $columnUuid) {
            new CustomColumnUuid($columnUuid);
        }
    }

    /**
     * @return array<string, string|bool|null>
     */
    public function toArray(): array
    {
        return $this->values;
    }
}
