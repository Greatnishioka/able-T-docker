<?php

namespace App\Application\Auth\Dto;

use App\Domain\Auth\ValueObject\AuthenticatedUserId;

final readonly class SendEmailVerificationNotificationInputDto
{
    /**
     * email verification notification 送信に必要な入力値を保持する。
     */
    public function __construct(
        public AuthenticatedUserId $id,
    ) {}
}
