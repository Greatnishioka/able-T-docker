<?php

namespace App\Domain\CustomTables\Exception;

use App\Domain\CustomTables\ValueObject\CustomTableUuid;
use RuntimeException;

final class CustomTableNotFoundException extends RuntimeException
{
    /**
     * 該当 custom table が存在しないことを表す Domain 例外を生成する。
     */
    public static function forUuid(CustomTableUuid $tableUuid): self
    {
        return new self('Custom table '.$tableUuid->getValue().' was not found.');
    }
}
