<?php

namespace App\Application\Auth\Dto;

use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;

final readonly class RegisterUserInputDto
{
    /**
     * user 登録に必要な入力値を保持する。
     */
    public function __construct(
        public string $name,
        public AuthenticatedUserEmail $email,
        public string $password,
    ) {}
}
