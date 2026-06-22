<?php

namespace App\Application\CustomTables\Dto;

final readonly class CustomCellValuesInputDto
{
    /**
     * cell value 群を column UUID 単位で保持する。
     *
     * @param  array<string, string|int|float|bool|null>  $values
     */
    public function __construct(
        public array $values,
    ) {}

    /**
     * FormRequest validation 後の配列から input DTO を生成する。
     *
     * @param  array{values?:array<string, string|int|float|bool|null>|null}  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(values: $data['values'] ?? []);
    }
}
