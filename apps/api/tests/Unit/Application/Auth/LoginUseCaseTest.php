<?php

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\Dto\LoginInputDto;
use App\Application\Auth\Exception\InvalidCredentialsException;
use App\Application\Auth\Port\AuthenticatedUserRepository;
use App\Application\Auth\Port\SessionRepository;
use App\Application\Auth\UseCase\LoginUseCase;
use App\Domain\Auth\Entity\AuthenticatedUserEntity;
use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use App\Domain\Auth\ValueObject\AuthenticatedUserUuid;
use PHPUnit\Framework\TestCase;

final class LoginUseCaseTest extends TestCase
{
    /**
     * credentials 一致時に session を確立し、認証済み user を返す仕様を確認する。
     * Action の facade 経由ロジックを Application 層に移送した regression を検知する。
     */
    public function test_login_returns_authenticated_user_when_credentials_match(): void
    {
        $expectedUser = $this->makeUser(1);
        $sessionAuthenticator = $this->makeSessionRepository(attemptResult: new AuthenticatedUserId(1));
        $authenticatedUserReader = $this->makeReader([1 => $expectedUser]);

        $useCase = new LoginUseCase($sessionAuthenticator, $authenticatedUserReader);

        $user = ($useCase)(new LoginInputDto(
            email: new AuthenticatedUserEmail('member@example.com'),
            password: 'password',
            remember: false,
        ));

        $this->assertSame($expectedUser, $user);
        $this->assertSame(1, $sessionAuthenticator->attemptCount);
        $this->assertSame('member@example.com', $sessionAuthenticator->lastEmail?->getValue());
        $this->assertSame('password', $sessionAuthenticator->lastPassword);
        $this->assertFalse($sessionAuthenticator->lastRemember);
    }

    /**
     * remember 指定を session attempt に伝播する仕様を確認する。
     */
    public function test_login_passes_remember_flag_to_session_authenticator(): void
    {
        $expectedUser = $this->makeUser(1);
        $sessionAuthenticator = $this->makeSessionRepository(attemptResult: new AuthenticatedUserId(1));
        $authenticatedUserReader = $this->makeReader([1 => $expectedUser]);

        $useCase = new LoginUseCase($sessionAuthenticator, $authenticatedUserReader);

        ($useCase)(new LoginInputDto(
            email: new AuthenticatedUserEmail('member@example.com'),
            password: 'password',
            remember: true,
        ));

        $this->assertTrue($sessionAuthenticator->lastRemember);
    }

    /**
     * credentials 不一致時に InvalidCredentialsException を投げる仕様を確認する。
     * 認証失敗が Domain / Application 例外として表現される regression を検知する。
     */
    public function test_login_throws_invalid_credentials_when_session_attempt_fails(): void
    {
        $sessionAuthenticator = $this->makeSessionRepository(attemptResult: null);
        $authenticatedUserReader = $this->makeReader([]);

        $useCase = new LoginUseCase($sessionAuthenticator, $authenticatedUserReader);

        $this->expectException(InvalidCredentialsException::class);

        ($useCase)(new LoginInputDto(
            email: new AuthenticatedUserEmail('member@example.com'),
            password: 'wrong',
            remember: false,
        ));
    }

    /**
     * attempt 成功後に user 取得失敗した場合は session を破棄し例外を投げる仕様を確認する。
     * DB との整合性が崩れた状態で session を残さない regression を検知する。
     */
    public function test_login_logs_out_and_throws_when_user_not_found_after_attempt(): void
    {
        $sessionAuthenticator = $this->makeSessionRepository(attemptResult: new AuthenticatedUserId(99));
        $authenticatedUserReader = $this->makeReader([]);

        $useCase = new LoginUseCase($sessionAuthenticator, $authenticatedUserReader);

        try {
            ($useCase)(new LoginInputDto(
                email: new AuthenticatedUserEmail('member@example.com'),
                password: 'password',
                remember: false,
            ));
            $this->fail('Expected InvalidCredentialsException was not thrown.');
        } catch (InvalidCredentialsException) {
            $this->assertSame(1, $sessionAuthenticator->logoutCount);
        }
    }

    /**
     * 認証済み user の Entity を生成する。
     */
    private function makeUser(int $id): AuthenticatedUserEntity
    {
        return new AuthenticatedUserEntity(
            id: new AuthenticatedUserId($id),
            userUuid: new AuthenticatedUserUuid('019a0367-43e2-73dd-bd68-9cb1d2efea70'),
            name: 'Example User',
            email: new AuthenticatedUserEmail('member@example.com'),
        );
    }

    /**
     * SessionRepository の fake を生成する。
     */
    private function makeSessionRepository(?AuthenticatedUserId $attemptResult): object
    {
        return new class($attemptResult) implements SessionRepository
        {
            public int $attemptCount = 0;

            public int $logoutCount = 0;

            public ?AuthenticatedUserEmail $lastEmail = null;

            public ?string $lastPassword = null;

            public ?bool $lastRemember = null;

            public function __construct(private readonly ?AuthenticatedUserId $attemptResult) {}

            public function attempt(AuthenticatedUserEmail $email, string $password, bool $remember): ?AuthenticatedUserId
            {
                $this->attemptCount++;
                $this->lastEmail = $email;
                $this->lastPassword = $password;
                $this->lastRemember = $remember;

                return $this->attemptResult;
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
    }

    /**
     * AuthenticatedUserRepository の fake を生成する。
     *
     * @param  array<int, AuthenticatedUserEntity>  $usersById
     */
    private function makeReader(array $usersById): AuthenticatedUserRepository
    {
        return new class($usersById) implements AuthenticatedUserRepository
        {
            /**
             * @param  array<int, AuthenticatedUserEntity>  $usersById
             */
            public function __construct(private readonly array $usersById) {}

            public function findById(AuthenticatedUserId $id): ?AuthenticatedUserEntity
            {
                return $this->usersById[$id->getValue()] ?? null;
            }
        };
    }
}
