<?php

namespace App\Application\Fixture\Dto;

final readonly class DtoWithSuffixDto
{
    public function __construct(
        public string $value,
    ) {}
}
