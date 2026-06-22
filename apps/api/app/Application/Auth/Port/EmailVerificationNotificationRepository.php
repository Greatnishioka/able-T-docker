<?php

namespace App\Application\Auth\Port;

use App\Application\Auth\Dto\SendEmailVerificationNotificationInputDto;

interface EmailVerificationNotificationRepository
{
    /**
     * 未認証 user に email verification notification を送信する。
     */
    public function sendIfUnverified(SendEmailVerificationNotificationInputDto $input): bool;
}
