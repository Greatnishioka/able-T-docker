<?php

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\Dto\RegisterUserInputDto;
use App\Application\Auth\Port\RegisteredUserRepository;
use App\Application\Auth\Port\SessionRepository;
use App\Application\Auth\UseCase\RegisterUserUseCase;
use App\Domain\Auth\Entity\AuthenticatedUserEntity;
use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use App\Domain\Auth\ValueObject\AuthenticatedUserUuid;
use PHPUnit\Framework\TestCase;

final class RegisterUserUseCaseTest extends TestCase
{
    /**
     * user 作成と直後の session 確立が同一 flow で行われる仕様を確認する。
     * Action 内に残っていた Auth::loginUsingId 直接呼び出しを Application 層に
     * 移送した regression を検知する。
     */
    public function test_register_creates_user_and_logs_in_with_returned_id(): void
    {
        $createdUser = new AuthenticatedUserEntity(
            id: new AuthenticatedUserId(42),
            userUuid: new AuthenticatedUserUuid('019a0367-43e2-73dd-bd68-9cb1d2efea70'),
            name: 'Example User',
            email: new AuthenticatedUserEmail('member@example.com'),
        );

        $creator = new class($createdUser) implements RegisteredUserRepository
        {
            public ?RegisterUserInputDto $lastInput = null;

            public function __construct(private readonly AuthenticatedUserEntity $createdUser) {}

            public function create(RegisterUserInputDto $input): AuthenticatedUserEntity
            {
                $this->lastInput = $input;

                return $this->createdUser;
            }
        };

        $sessionAuthenticator = new class implements SessionRepository
        {
            public ?AuthenticatedUserId $loginAsId = null;

            public function attempt(AuthenticatedUserEmail $email, string $password, bool $remember): ?AuthenticatedUserId
            {
                return null;
            }

            public function loginAs(AuthenticatedUserId $id): void
            {
                $this->loginAsId = $id;
            }

            public function logout(): void {}

            public function currentUserId(): ?AuthenticatedUserId
            {
                return null;
            }
        };

        $useCase = new RegisterUserUseCase($creator, $sessionAuthenticator);

        $input = new RegisterUserInputDto(
            name: 'Example User',
            email: new AuthenticatedUserEmail('member@example.com'),
            password: 'secret123',
        );

        $user = ($useCase)($input);

        $this->assertSame($createdUser, $user);
        $this->assertSame($input, $creator->lastInput);
        $this->assertSame(42, $sessionAuthenticator->loginAsId?->getValue());
    }
}
