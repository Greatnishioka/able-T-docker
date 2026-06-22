<?php

namespace App\Application\Auth\Exception;

use RuntimeException;

final class UnauthenticatedException extends RuntimeException
{
    /**
     * 認証済み user が存在しない場合の Application 例外を生成する。
     */
    public static function notAuthenticated(): self
    {
        return new self('Unauthenticated.');
    }
}
