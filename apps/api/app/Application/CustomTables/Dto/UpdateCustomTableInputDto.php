<?php

namespace App\Application\CustomTables\Dto;

final readonly class UpdateCustomTableInputDto
{
    /**
     * custom table 更新の partial 入力を保持する。
     * description は nullable のため、provided と value を別管理して tri-state を表現する。
     */
    public function __construct(
        public ?string $name,
        public bool $descriptionProvided,
        public ?string $description,
    ) {}

    /**
     * FormRequest validation 後の配列から input DTO を生成する。
     *
     * @param  array{name?:string,description?:string|null}  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            name: isset($data['name']) ? (string) $data['name'] : null,
            descriptionProvided: array_key_exists('description', $data),
            description: $data['description'] ?? null,
        );
    }
}
