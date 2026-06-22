<?php

namespace App\Application\Auth\UseCase;

use App\Application\Auth\Port\SessionRepository;

final class LogoutUseCase
{
    /**
     * logout の依存を注入する。
     */
    public function __construct(
        private readonly SessionRepository $sessionAuthenticator,
    ) {}

    /**
     * session を破棄してログアウトする。
     */
    public function __invoke(): void
    {
        $this->sessionAuthenticator->logout();
    }
}
