<?php

namespace App\Application\CustomTables\Dto;

final readonly class CustomColumnConstraintInputDto
{
    /**
     * custom column constraint 作成・更新に必要な入力値を保持する。
     *
     * @param  array<string, mixed>|null  $parameters
     */
    public function __construct(
        public string $code,
        public ?array $parameters,
    ) {}

    /**
     * @param  array{code:string,parameters?:array<string, mixed>|null}  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            code: $data['code'],
            parameters: $data['parameters'] ?? null,
        );
    }
}
