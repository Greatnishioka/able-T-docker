<?php

namespace App\Application\Auth\UseCase;

use App\Application\Auth\Exception\UnauthenticatedException;
use App\Application\Auth\Port\AuthenticatedUserRepository;
use App\Application\Auth\Port\SessionRepository;
use App\Domain\Auth\Entity\AuthenticatedUserEntity;

final class CurrentUserUseCase
{
    /**
     * current user の依存を注入する。
     */
    public function __construct(
        private readonly SessionRepository $sessionAuthenticator,
        private readonly AuthenticatedUserRepository $authenticatedUserReader,
    ) {}

    /**
     * session の認証済み user を返す。未認証、または user が存在しない場合は UnauthenticatedException を投げる。
     *
     * @throws UnauthenticatedException
     */
    public function __invoke(): AuthenticatedUserEntity
    {
        $id = $this->sessionAuthenticator->currentUserId();

        if ($id === null) {
            throw UnauthenticatedException::notAuthenticated();
        }

        $user = $this->authenticatedUserReader->findById($id);

        if ($user === null) {
            throw UnauthenticatedException::notAuthenticated();
        }

        return $user;
    }
}
