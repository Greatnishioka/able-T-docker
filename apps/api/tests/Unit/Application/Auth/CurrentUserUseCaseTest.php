<?php

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\Exception\UnauthenticatedException;
use App\Application\Auth\Port\AuthenticatedUserRepository;
use App\Application\Auth\Port\SessionRepository;
use App\Application\Auth\UseCase\CurrentUserUseCase;
use App\Domain\Auth\Entity\AuthenticatedUserEntity;
use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use App\Domain\Auth\ValueObject\AuthenticatedUserUuid;
use PHPUnit\Framework\TestCase;

final class CurrentUserUseCaseTest extends TestCase
{
    /**
     * 何をテストしているか: session に認証済み user がいる場合に reader が返す Entity を返すことを確認する。
     * どの仕様をテストしているか: current user 取得の orchestration（session から id 取得 → reader 解決）を Application 層に閉じ込めた regression を検知する。
     */
    public function test_invoke_returns_user_when_session_has_authenticated_user(): void
    {
        $expectedUser = new AuthenticatedUserEntity(
            id: new AuthenticatedUserId(1),
            userUuid: new AuthenticatedUserUuid('019a0367-43e2-73dd-bd68-9cb1d2efea70'),
            name: 'Example User',
            email: new AuthenticatedUserEmail('member@example.com'),
        );

        $useCase = new CurrentUserUseCase(
            $this->makeSession(new AuthenticatedUserId(1)),
            $this->makeReader([1 => $expectedUser]),
        );

        $this->assertSame($expectedUser, ($useCase)());
    }

    /**
     * 何をテストしているか: session が未認証の場合に UnauthenticatedException を投げることを確認する。
     * どの仕様をテストしているか: 未認証 user に current user を返さず Application 例外として表現する regression を検知する。
     */
    public function test_invoke_throws_unauthenticated_when_session_has_no_user(): void
    {
        $useCase = new CurrentUserUseCase($this->makeSession(null), $this->makeReader([]));

        $this->expectException(UnauthenticatedException::class);

        ($useCase)();
    }

    /**
     * 何をテストしているか: session の id に対応する user が reader に存在しない場合に UnauthenticatedException を投げることを確認する。
     * どの仕様をテストしているか: session id が無効化された user を指す場合も未認証として扱う regression を検知する。
     */
    public function test_invoke_throws_unauthenticated_when_reader_returns_null(): void
    {
        $useCase = new CurrentUserUseCase($this->makeSession(new AuthenticatedUserId(1)), $this->makeReader([]));

        $this->expectException(UnauthenticatedException::class);

        ($useCase)();
    }

    /**
     * 指定 id を currentUserId として返す SessionRepository の fake を生成する。
     */
    private function makeSession(?AuthenticatedUserId $currentUserId): SessionRepository
    {
        return new class($currentUserId) implements SessionRepository
        {
            public function __construct(private readonly ?AuthenticatedUserId $currentUserId) {}

            public function attempt(AuthenticatedUserEmail $email, string $password, bool $remember): ?AuthenticatedUserId
            {
                return null;
            }

            public function loginAs(AuthenticatedUserId $id): void {}

            public function logout(): void {}

            public function currentUserId(): ?AuthenticatedUserId
            {
                return $this->currentUserId;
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
