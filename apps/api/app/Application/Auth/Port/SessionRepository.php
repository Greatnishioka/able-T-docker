<?php

namespace App\Application\Auth\Port;

use App\Domain\Auth\ValueObject\AuthenticatedUserEmail;
use App\Domain\Auth\ValueObject\AuthenticatedUserId;

interface SessionRepository
{
    /**
     * email と password を検証し、成功時に session を確立して user id を返す。
     */
    public function attempt(AuthenticatedUserEmail $email, string $password, bool $remember): ?AuthenticatedUserId;

    /**
     * 指定 user id で session を確立する。
     */
    public function loginAs(AuthenticatedUserId $id): void;

    /**
     * session を破棄してログアウトする。
     */
    public function logout(): void;

    /**
     * session に保存されている認証済み user id を返す。未認証時は null を返す。
     */
    public function currentUserId(): ?AuthenticatedUserId;
}
