<?php

namespace App\Application\CustomTables\Dto;

use App\Domain\CustomTables\Exception\CustomTableValidationException;
use App\Domain\CustomTables\ValueObject\ColumnTypeCode;
use InvalidArgumentException;

final readonly class CreateCustomColumnInputDto
{
    /**
     * custom column 作成に必要な入力値を保持する。
     *
     * @param  list<CustomColumnOptionInputDto>  $options
     * @param  list<CustomColumnConstraintInputDto>  $constraints
     */
    public function __construct(
        public string $name,
        public ColumnTypeCode $type,
        public ?string $defaultValue,
        public ?int $sortOrder,
        public bool $isRequired,
        public array $options,
        public array $constraints,
    ) {}

    /**
     * FormRequest validation 後の配列から input DTO を生成する。
     *
     * @param  array{
     *     name:string,
     *     type:string,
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
        try {
            $type = new ColumnTypeCode((string) $data['type']);
        } catch (InvalidArgumentException) {
            throw CustomTableValidationException::unknownColumnType();
        }

        return new self(
            name: (string) $data['name'],
            type: $type,
            defaultValue: $data['default_value'] ?? null,
            sortOrder: isset($data['sort_order']) ? (int) $data['sort_order'] : null,
            isRequired: (bool) ($data['is_required'] ?? false),
            options: array_map(
                static fn (array $option): CustomColumnOptionInputDto => CustomColumnOptionInputDto::fromValidated($option),
                $data['options'] ?? [],
            ),
            constraints: array_map(
                static fn (array $constraint): CustomColumnConstraintInputDto => CustomColumnConstraintInputDto::fromValidated($constraint),
                $data['constraints'] ?? [],
            ),
        );
    }
}
