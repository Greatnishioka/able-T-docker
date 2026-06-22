<?php

namespace App\Application\Auth\UseCase;

use App\Application\Auth\Dto\SendEmailVerificationNotificationInputDto;
use App\Application\Auth\Exception\UnauthenticatedException;
use App\Application\Auth\Port\EmailVerificationNotificationRepository;
use App\Application\Auth\Port\SessionRepository;

final class SendEmailVerificationNotificationUseCase
{
    /**
     * send email verification notification の依存を注入する。
     */
    public function __construct(
        private readonly SessionRepository $sessionAuthenticator,
        private readonly EmailVerificationNotificationRepository $emailVerificationNotificationSender,
    ) {}

    /**
     * session の認証済み user に email verification notification を再送する。未認証の場合は UnauthenticatedException を投げる。
     *
     * @throws UnauthenticatedException
     */
    public function __invoke(): bool
    {
        $id = $this->sessionAuthenticator->currentUserId();

        if ($id === null) {
            throw UnauthenticatedException::notAuthenticated();
        }

        return $this->emailVerificationNotificationSender->sendIfUnverified(
            new SendEmailVerificationNotificationInputDto($id),
        );
    }
}
