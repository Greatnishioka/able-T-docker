<?php

namespace App\Application\Auth\Dto;

use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;

final readonly class LoginInputDto
{
    /**
     * login に必要な入力値を保持する。
     */
    public function __construct(
        public AuthenticatedUserEmail $email,
        public string $password,
        public bool $remember,
    ) {}
}
