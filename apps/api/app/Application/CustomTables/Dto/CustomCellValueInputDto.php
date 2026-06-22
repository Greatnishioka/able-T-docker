<?php

namespace App\Application\CustomTables\Dto;

final readonly class CustomCellValueInputDto
{
    public function __construct(
        public string|int|float|bool|null $value,
    ) {}

    /**
     * FormRequest validation 後の配列から input DTO を生成する。
     *
     * @param  array{value:string|int|float|bool|null}  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(value: $data['value']);
    }
}
