<?php

namespace App\Domain\CustomTables\Entity;

use App\Domain\Common\Entity\Entity;

final readonly class CustomRowSearchResultEntity implements Entity
{
    /**
     * Row search の検索結果と pagination metadata を保持する。
     *
     * @param  list<CustomRowEntity>  $rows
     */
    public function __construct(
        public array $rows,
        public PaginationEntity $pagination,
    ) {}
}
