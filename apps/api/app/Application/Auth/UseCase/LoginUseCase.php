<?php

namespace App\Application\Auth\UseCase;

use App\Application\Auth\Dto\LoginInputDto;
use App\Application\Auth\Exception\InvalidCredentialsException;
use App\Application\Auth\Port\AuthenticatedUserRepository;
use App\Application\Auth\Port\SessionRepository;
use App\Domain\Auth\Entity\AuthenticatedUserEntity;

final class LoginUseCase
{
    /**
     * login の依存を注入する。
     */
    public function __construct(
        private readonly SessionRepository $sessionAuthenticator,
        private readonly AuthenticatedUserRepository $authenticatedUserReader,
    ) {}

    /**
     * credentials を検証して session を確立し、認証済み user を返す。
     *
     * @throws InvalidCredentialsException
     */
    public function __invoke(LoginInputDto $input): AuthenticatedUserEntity
    {
        $userId = $this->sessionAuthenticator->attempt($input->email, $input->password, $input->remember);

        if ($userId === null) {
            throw InvalidCredentialsException::fromUnknownReason();
        }

        $user = $this->authenticatedUserReader->findById($userId);

        if ($user === null) {
            $this->sessionAuthenticator->logout();

            throw InvalidCredentialsException::fromUnknownReason();
        }

        return $user;
    }
}
