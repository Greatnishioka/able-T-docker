<?php

namespace App\Domain\CustomTables\Exception;

use App\Domain\CustomTables\ValueObject\CustomColumnUuid;
use RuntimeException;

final class CustomColumnNotFoundException extends RuntimeException
{
    /**
     * 該当 custom column が存在しないことを表す Domain 例外を生成する。
     */
    public static function forUuid(CustomColumnUuid $columnUuid): self
    {
        return new self('Custom column '.$columnUuid->getValue().' was not found.');
    }
}
