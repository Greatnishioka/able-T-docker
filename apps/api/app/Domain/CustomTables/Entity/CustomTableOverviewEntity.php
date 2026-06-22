<?php

namespace App\Domain\CustomTables\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\CustomTables\ValueObject\CustomTableMemberRole;
use App\Domain\CustomTables\ValueObject\CustomTableOwner;
use App\Domain\CustomTables\ValueObject\CustomTableUuid;

final readonly class CustomTableOverviewEntity implements Entity
{
    /**
     * スプレッドシート一覧向けの custom table サマリ read model。
     * identity は tableUuid。role は閲覧中 user の権限、owner はテーブル所有者を表す。
     */
    public function __construct(
        public CustomTableUuid $tableUuid,
        public ?string $name,
        public ?string $description,
        public CustomTableMemberRole $role,
        public ?CustomTableOwner $owner,
        public int $memberCount,
        public int $columnCount,
        public int $rowCount,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}
