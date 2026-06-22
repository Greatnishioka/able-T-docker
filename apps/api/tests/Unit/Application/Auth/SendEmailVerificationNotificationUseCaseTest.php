<?php

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\Dto\SendEmailVerificationNotificationInputDto;
use App\Application\Auth\Exception\UnauthenticatedException;
use App\Application\Auth\Port\EmailVerificationNotificationRepository;
use App\Application\Auth\Port\SessionRepository;
use App\Application\Auth\UseCase\SendEmailVerificationNotificationUseCase;
use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use PHPUnit\Framework\TestCase;

final class SendEmailVerificationNotificationUseCaseTest extends TestCase
{
    /**
     * 何をテストしているか: 認証済み user に通知が送信された場合に true を返し、session の user id を sender へ渡すことを確認する。
     * どの仕様をテストしているか: current user 取得の orchestration を UseCase に閉じ込めつつ、未認証検知を再送 mail に伝播させる regression を検知する。
     */
    public function test_invoke_returns_true_when_notification_is_sent(): void
    {
        $sender = new class implements EmailVerificationNotificationRepository
        {
            public ?SendEmailVerificationNotificationInputDto $lastInput = null;

            public function sendIfUnverified(SendEmailVerificationNotificationInputDto $input): bool
            {
                $this->lastInput = $input;

                return true;
            }
        };
        $useCase = new SendEmailVerificationNotificationUseCase($this->makeSession(new AuthenticatedUserId(7)), $sender);

        $this->assertTrue(($useCase)());
        $this->assertSame(7, $sender->lastInput?->id->getValue());
    }

    /**
     * 何をテストしているか: 既に認証済み user の場合に false を返すことを確認する。
     * どの仕様をテストしているか: 既認証時に再送 mail を発火させない regression を検知する。
     */
    public function test_invoke_returns_false_when_already_verified(): void
    {
        $useCase = new SendEmailVerificationNotificationUseCase($this->makeSession(new AuthenticatedUserId(1)), $this->makeSender(false));

        $this->assertFalse(($useCase)());
    }

    /**
     * 何をテストしているか: session が未認証の場合に UnauthenticatedException を投げることを確認する。
     * どの仕様をテストしているか: 未認証 user に対して再送処理を実行しない regression を検知する。
     */
    public function test_invoke_throws_unauthenticated_when_session_has_no_user(): void
    {
        $useCase = new SendEmailVerificationNotificationUseCase($this->makeSession(null), $this->makeSender(true));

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
     * 指定 result を返す EmailVerificationNotificationRepository の fake を生成する。
     */
    private function makeSender(bool $result): EmailVerificationNotificationRepository
    {
        return new class($result) implements EmailVerificationNotificationRepository
        {
            public function __construct(private readonly bool $result) {}

            public function sendIfUnverified(SendEmailVerificationNotificationInputDto $input): bool
            {
                return $this->result;
            }
        };
    }
}
