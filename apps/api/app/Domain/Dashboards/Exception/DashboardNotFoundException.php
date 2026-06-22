<?php

namespace App\Domain\Dashboards\Exception;

use RuntimeException;

final class DashboardNotFoundException extends RuntimeException
{
    /**
     * dashboard が存在しない、またはアクセス権がない場合の Domain 例外を生成する。
     */
    public static function forUser(): self
    {
        return new self('The dashboard was not found.');
    }
}
