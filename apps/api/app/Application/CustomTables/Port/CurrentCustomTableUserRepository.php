<?php

namespace App\Application\CustomTables\Port;

use App\Domain\CustomTables\ValueObject\CustomTableUserId;

interface CurrentCustomTableUserRepository
{
    public function currentUserId(): CustomTableUserId;
}
