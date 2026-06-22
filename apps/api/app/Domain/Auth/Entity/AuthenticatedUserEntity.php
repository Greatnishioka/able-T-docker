<?php

namespace App\Domain\Auth\Entity;

use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;
use App\Domain\Auth\ValueObject\AuthenticatedUserUuid;
use App\Domain\Common\Entity\Entity;
use InvalidArgumentException;

final readonly class AuthenticatedUserEntity implements Entity
{
    /**
     * 認証済み user の identity を生成する。
     */
    public function __construct(
        public AuthenticatedUserId $id,
        public AuthenticatedUserUuid $userUuid,
        public string $name,
        public AuthenticatedUserEmail $email,
    ) {
        if (trim($name) === '') {
            throw new InvalidArgumentException('Name must not be blank.');
        }
    }
}
