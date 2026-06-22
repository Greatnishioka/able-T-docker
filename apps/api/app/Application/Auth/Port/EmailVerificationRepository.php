<?php

namespace App\Application\Auth\Port;

use App\Application\Auth\Dto\VerifyEmailInputDto;

interface EmailVerificationRepository
{
    /**
     * user の email verification hash を検証し、email を認証済みにする。
     */
    public function verify(VerifyEmailInputDto $input): bool;
}
