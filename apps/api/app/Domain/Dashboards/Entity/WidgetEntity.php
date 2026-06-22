<?php

namespace App\Domain\Dashboards\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\Dashboards\ValueObject\WidgetColumnUuid;
use App\Domain\Dashboards\ValueObject\WidgetFilterCriterion;
use App\Domain\Dashboards\ValueObject\WidgetMetric;
use App\Domain\Dashboards\ValueObject\WidgetSortDirection;
use App\Domain\Dashboards\ValueObject\WidgetSourceTableUuid;
use App\Domain\Dashboards\ValueObject\WidgetType;
use App\Domain\Dashboards\ValueObject\WidgetUuid;

final readonly class WidgetEntity implements Entity
{
    /**
     * Dashboard widget の定義を保持する。identity は widgetUuid。
     *
     * @param  list<WidgetFilterCriterion>  $filters
     */
    public function __construct(
        public WidgetUuid $widgetUuid,
        public WidgetSourceTableUuid $sourceTableUuid,
        public WidgetType $type,
        public ?string $title,
        public ?WidgetMetric $metric,
        public ?WidgetColumnUuid $groupByColumnUuid,
        public ?WidgetColumnUuid $valueColumnUuid,
        public ?WidgetColumnUuid $sortColumnUuid,
        public ?WidgetSortDirection $sortDirection,
        public ?int $limit,
        public int $position,
        public array $filters,
        public ?string $createdAt,
        public ?string $updatedAt,
    ) {}
}
