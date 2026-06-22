<?php

namespace App\Domain\CustomTables\ValueObject;

final readonly class CustomTableOwner
{
    /**
     * テーブルの owner を表す。identity は user uuid で、name / email は表示用属性。
     */
    public function __construct(
        public CustomTableMemberUserUuid $userUuid,
        public ?string $name,
        public ?string $email,
    ) {}
}
