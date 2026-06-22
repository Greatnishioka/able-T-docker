<?php

namespace App\Application\Auth\Port;

use App\Domain\Auth\Entity\AuthenticatedUserEntity;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;

interface AuthenticatedUserRepository
{
    /**
     * 認証済み user の識別子から Domain object を取得する。
     */
    public function findById(AuthenticatedUserId $id): ?AuthenticatedUserEntity;
}
