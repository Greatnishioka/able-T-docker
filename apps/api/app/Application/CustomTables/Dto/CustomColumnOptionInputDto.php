<?php

namespace App\Application\CustomTables\Dto;

final readonly class CustomColumnOptionInputDto
{
    /**
     * select column の option 入力を保持する。
     */
    public function __construct(
        public string $label,
        public string $value,
        public ?int $sortOrder,
    ) {}

    /**
     * FormRequest validation 後の option 配列から input DTO を生成する。
     *
     * @param  array{label:string,value:string,sort_order?:int|null}  $option
     */
    public static function fromValidated(array $option): self
    {
        return new self(
            label: (string) $option['label'],
            value: (string) $option['value'],
            sortOrder: isset($option['sort_order']) ? (int) $option['sort_order'] : null,
        );
    }
}
