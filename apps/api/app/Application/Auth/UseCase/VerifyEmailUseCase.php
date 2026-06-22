<?php

namespace App\Application\Auth\UseCase;

use App\Application\Auth\Dto\VerifyEmailInputDto;
use App\Application\Auth\Port\EmailVerificationRepository;

final class VerifyEmailUseCase
{
    /**
     * verify email の依存を注入する。
     */
    public function __construct(
        private readonly EmailVerificationRepository $emailVerificationVerifier,
    ) {}

    /**
     * email verification hash を検証して email を認証済みにする。
     */
    public function __invoke(VerifyEmailInputDto $input): bool
    {
        return $this->emailVerificationVerifier->verify($input);
    }
}
