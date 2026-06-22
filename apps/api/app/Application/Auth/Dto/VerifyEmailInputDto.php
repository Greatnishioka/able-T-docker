<?php

namespace App\Application\Auth\Dto;

use App\Domain\Auth\ValueObject\AuthenticatedUserId;

final readonly class VerifyEmailInputDto
{
    /**
     * email verification に必要な入力値を保持する。
     */
    public function __construct(
        public AuthenticatedUserId $id,
        public string $hash,
    ) {}
}
