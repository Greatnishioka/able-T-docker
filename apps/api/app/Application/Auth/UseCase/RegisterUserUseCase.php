<?php

namespace App\Application\Auth\UseCase;

use App\Application\Auth\Dto\RegisterUserInputDto;
use App\Application\Auth\Port\RegisteredUserRepository;
use App\Application\Auth\Port\SessionRepository;
use App\Domain\Auth\Entity\AuthenticatedUserEntity;

final class RegisterUserUseCase
{
    /**
     * register の依存を注入する。
     */
    public function __construct(
        private readonly RegisteredUserRepository $registeredUserCreator,
        private readonly SessionRepository $sessionAuthenticator,
    ) {}

    /**
     * user を作成し、session を確立して認証済み user を返す。
     */
    public function __invoke(RegisterUserInputDto $input): AuthenticatedUserEntity
    {
        $user = $this->registeredUserCreator->create($input);

        $this->sessionAuthenticator->loginAs($user->id);

        return $user;
    }
}
