<?php

namespace App\Domain\CustomTables\Entity;

use App\Domain\Common\Entity\Entity;

final readonly class PaginationEntity implements Entity
{
    /**
     * Pagination metadata を保持する。
     */
    public function __construct(
        public int $currentPage,
        public int $perPage,
        public int $total,
        public int $lastPage,
    ) {}
}
