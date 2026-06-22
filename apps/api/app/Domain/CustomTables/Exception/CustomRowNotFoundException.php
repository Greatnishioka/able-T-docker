<?php

namespace App\Domain\CustomTables\Exception;

use App\Domain\CustomTables\ValueObject\CustomRowUuid;
use RuntimeException;

final class CustomRowNotFoundException extends RuntimeException
{
    /**
     * 該当 custom row が存在しないことを表す Domain 例外を生成する。
     */
    public static function forUuid(CustomRowUuid $rowUuid): self
    {
        return new self('Custom row '.$rowUuid->getValue().' was not found.');
    }
}
