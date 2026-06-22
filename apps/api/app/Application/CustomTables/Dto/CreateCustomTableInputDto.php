<?php

namespace App\Application\CustomTables\Dto;

final readonly class CreateCustomTableInputDto
{
    /**
     * custom table 作成に必要な入力値を保持する。
     */
    public function __construct(
        public string $name,
        public ?string $description,
    ) {}

    /**
     * FormRequest validation 後の配列から input DTO を生成する。
     *
     * @param  array{name:string,description?:string|null}  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            name: (string) $data['name'],
            description: $data['description'] ?? null,
        );
    }
}
