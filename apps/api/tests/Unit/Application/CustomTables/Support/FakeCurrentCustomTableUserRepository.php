<?php

namespace Tests\Unit\Application\CustomTables\Support;

use App\Application\CustomTables\Port\CurrentCustomTableUserRepository;
use App\Domain\CustomTables\ValueObject\CustomTableUserId;

final class FakeCurrentCustomTableUserRepository implements CurrentCustomTableUserRepository
{
    public function __construct(
        private readonly CustomTableUserId $userId,
    ) {}

    public function currentUserId(): CustomTableUserId
    {
        return $this->userId;
    }
}
