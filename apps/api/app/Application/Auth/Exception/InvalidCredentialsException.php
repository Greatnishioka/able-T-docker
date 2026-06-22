<?php

namespace App\Application\Auth\Exception;

use RuntimeException;

final class InvalidCredentialsException extends RuntimeException
{
    /**
     * credentials が一致しない場合の Application 例外を生成する。
     */
    public static function fromUnknownReason(): self
    {
        return new self('The provided credentials are incorrect.');
    }
}
