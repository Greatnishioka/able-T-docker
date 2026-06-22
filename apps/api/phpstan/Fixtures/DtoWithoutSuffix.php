<?php

namespace App\Application\Fixture\Dto;

final readonly class DtoWithoutSuffix
{
    public function __construct(
        public string $value,
    ) {}
}
