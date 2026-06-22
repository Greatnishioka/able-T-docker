<?php

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\Port\SessionRepository;
use App\Application\Auth\UseCase\LogoutUseCase;
use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use PHPUnit\Framework\TestCase;

final class LogoutUseCaseTest extends TestCase
{
    /**
     * SessionRepository::logout を呼び出して session を破棄する仕様を確認する。
     * Action 内の Auth::guard('web')->logout() / session invalidate を Application 層へ
     * 委譲した regression を検知する。
     */
    public function test_invoke_delegates_logout_to_session_authenticator(): void
    {
        $sessionAuthenticator = new class implements SessionRepository
        {
            public int $logoutCount = 0;

            public function attempt(AuthenticatedUserEmail $email, string $password, bool $remember): ?AuthenticatedUserId
            {
                return null;
            }

            public function loginAs(AuthenticatedUserId $id): void {}

            public function logout(): void
            {
                $this->logoutCount++;
            }

            public function currentUserId(): ?AuthenticatedUserId
            {
                return null;
            }
        };

        $useCase = new LogoutUseCase($sessionAuthenticator);

        ($useCase)();

        $this->assertSame(1, $sessionAuthenticator->logoutCount);
    }
}
