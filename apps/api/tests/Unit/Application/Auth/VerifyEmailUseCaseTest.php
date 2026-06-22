<?php

namespace Tests\Unit\Application\Auth;

use App\Application\Auth\Dto\VerifyEmailInputDto;
use App\Application\Auth\Port\EmailVerificationRepository;
use App\Application\Auth\UseCase\VerifyEmailUseCase;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use PHPUnit\Framework\TestCase;

final class VerifyEmailUseCaseTest extends TestCase
{
    /**
     * verifier が成功した場合に true を返す仕様を確認する。
     */
    public function test_invoke_returns_true_when_verifier_succeeds(): void
    {
        $useCase = new VerifyEmailUseCase($this->makeVerifier(true));

        $result = ($useCase)(new VerifyEmailInputDto(
            id: new AuthenticatedUserId(1),
            hash: 'verification-hash',
        ));

        $this->assertTrue($result);
    }

    /**
     * verifier が失敗した場合に false を返す仕様を確認する。
     * Action 側で 403 へ map されるため、UseCase は判定結果だけを返す regression を検知する。
     */
    public function test_invoke_returns_false_when_verifier_fails(): void
    {
        $useCase = new VerifyEmailUseCase($this->makeVerifier(false));

        $result = ($useCase)(new VerifyEmailInputDto(
            id: new AuthenticatedUserId(1),
            hash: 'verification-hash',
        ));

        $this->assertFalse($result);
    }

    /**
     * EmailVerificationRepository の fake を生成する。
     */
    private function makeVerifier(bool $result): EmailVerificationRepository
    {
        return new class($result) implements EmailVerificationRepository
        {
            public function __construct(private readonly bool $result) {}

            public function verify(VerifyEmailInputDto $input): bool
            {
                return $this->result;
            }
        };
    }
}
