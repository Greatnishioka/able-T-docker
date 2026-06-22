<?php

namespace App\Domain\Dashboards\Exception;

use RuntimeException;

final class WidgetNotFoundException extends RuntimeException
{
    /**
     * widget が存在しない、またはアクセス権がない場合の Domain 例外を生成する。
     */
    public static function forUser(): self
    {
        return new self('The widget was not found.');
    }
}
