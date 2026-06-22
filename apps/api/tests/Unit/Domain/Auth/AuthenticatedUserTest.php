<?php

namespace Tests\Unit\Domain\Auth;

use App\Domain\Auth\Entity\AuthenticatedUserEntity;
use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use App\Domain\Auth\ValueObject\AuthenticatedUserUuid;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class AuthenticatedUserTest extends TestCase
{
    /**
     * 認証済み user は正の id、空でない name、有効な email を保持する仕様を確認する。
     */
    public function test_authenticated_user_keeps_identity_attributes(): void
    {
        $user = new AuthenticatedUserEntity(
            id: new AuthenticatedUserId(1),
            userUuid: new AuthenticatedUserUuid('019a0367-43e2-73dd-bd68-9cb1d2efea70'),
            name: 'Example User',
            email: new AuthenticatedUserEmail('member@example.com'),
        );

        $this->assertSame(1, $user->id->getValue());
        $this->assertSame('019a0367-43e2-73dd-bd68-9cb1d2efea70', $user->userUuid->getValue());
        $this->assertSame('Example User', $user->name);
        $this->assertSame('member@example.com', $user->email->getValue());
    }

    /**
     * 認証済み user の name は空文字を許容しない仕様を確認する。
     */
    public function test_authenticated_user_rejects_blank_name(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AuthenticatedUserEntity(
            id: new AuthenticatedUserId(1),
            userUuid: new AuthenticatedUserUuid('019a0367-43e2-73dd-bd68-9cb1d2efea70'),
            name: '   ',
            email: new AuthenticatedUserEmail('member@example.com'),
        );
    }

    /**
     * 認証済み user の email は妥当な email 形式のみ許容する仕様を確認する。
     */
    public function test_authenticated_user_email_rejects_invalid_format(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AuthenticatedUserEmail('not-email');
    }

    /**
     * 認証済み user の id は正の整数のみ許容する仕様を確認する。
     */
    public function test_authenticated_user_id_rejects_non_positive_value(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AuthenticatedUserId(0);
    }

    /**
     * 認証済み user の user uuid は妥当な UUID 形式のみ許容する仕様を確認する。
     */
    public function test_authenticated_user_uuid_rejects_invalid_format(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new AuthenticatedUserUuid('not-uuid');
    }
}
