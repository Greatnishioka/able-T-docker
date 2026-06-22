<?php

namespace App\Application\CustomTables\Dto;

use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use InvalidArgumentException;

final readonly class UpdateCustomColumnInputDto
{
    /**
     * custom column 更新の partial 入力を保持する。
     * default_value と options / constraints は tri-state（未指定 / 明示 null / 値あり）を区別する。
     *
     * @param  list<CustomColumnOptionInputDto>|null  $options  null は未指定を意味する
     * @param  list<CustomColumnConstraintInputDto>|null  $constraints  null は未指定を意味する
     */
    public function __construct(
        public ?string $name,
        public ?ColumnTypeCode $type,
        public bool $defaultValueProvided,
        public ?string $defaultValue,
        public ?int $sortOrder,
        public ?bool $isRequired,
        public ?array $options,
        public ?array $constraints,
    ) {}

    /**
     * FormRequest validation 後の配列から input DTO を生成する。
     *
     * @param  array{
     *     name?:string,
     *     type?:string,
     *     default_value?:string|null,
     *     sort_order?:int|null,
     *     is_required?:bool|null,
     *     options?:list<array{label:string,value:string,sort_order?:int|null}>|null,
     *     constraints?:list<array{code:string,parameters?:array<string,mixed>|null}>|null,
     * }  $data
     *
     * @throws CustomTableValidationException
     */
    public static function fromValidated(array $data): self
    {
        $type = null;
        if (isset($data['type'])) {
            try {
                $type = new ColumnTypeCode((string) $data['type']);
            } catch (InvalidArgumentException) {
                throw CustomTableValidationException::unknownColumnType();
            }
        }

        return new self(
            name: isset($data['name']) ? (string) $data['name'] : null,
            type: $type,
            defaultValueProvided: array_key_exists('default_value', $data),
            defaultValue: $data['default_value'] ?? null,
            sortOrder: isset($data['sort_order']) ? (int) $data['sort_order'] : null,
            isRequired: isset($data['is_required']) ? (bool) $data['is_required'] : null,
            options: array_key_exists('options', $data) && is_array($data['options'])
                ? array_map(
                    static fn (array $option): CustomColumnOptionInputDto => CustomColumnOptionInputDto::fromValidated($option),
                    $data['options'],
                )
                : null,
            constraints: array_key_exists('constraints', $data) && is_array($data['constraints'])
                ? array_map(
                    static fn (array $constraint): CustomColumnConstraintInputDto => CustomColumnConstraintInputDto::fromValidated($constraint),
                    $data['constraints'],
                )
                : null,
        );
    }
}
