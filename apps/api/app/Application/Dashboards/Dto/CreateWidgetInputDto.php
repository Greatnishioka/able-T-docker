<?php

namespace App\Application\Dashboards\Dto;

use App\Domain\Dashboards\ValueObject\WidgetColumnUuid;
use App\Domain\Dashboards\ValueObject\WidgetMetric;
use App\Domain\Dashboards\ValueObject\WidgetSortDirection;
use App\Domain\Dashboards\ValueObject\WidgetSourceTableUuid;
use App\Domain\Dashboards\ValueObject\WidgetType;

final readonly class CreateWidgetInputDto
{
    /**
     * @param  list<WidgetFilterInputDto>  $filters
     */
    public function __construct(
        public WidgetSourceTableUuid $sourceTableUuid,
        public WidgetType $type,
        public ?string $title,
        public ?WidgetMetric $metric,
        public ?WidgetColumnUuid $groupByColumnUuid,
        public ?WidgetColumnUuid $valueColumnUuid,
        public ?WidgetColumnUuid $sortColumnUuid,
        public ?WidgetSortDirection $sortDirection,
        public ?int $limit,
        public ?int $position,
        public array $filters,
    ) {}

    /**
     * @param  array{source_table_uuid:string,type:string,title?:string|null,metric?:string|null,group_by_column_uuid?:string|null,value_column_uuid?:string|null,sort_column_uuid?:string|null,sort_direction?:string|null,limit?:int|null,position?:int|null,filters?:list<array{column_uuid:string,operator:string,value?:mixed,value_to?:mixed}>}  $data
     */
    public static function fromValidated(array $data): self
    {
        return new self(
            new WidgetSourceTableUuid($data['source_table_uuid']),
            new WidgetType($data['type']),
            $data['title'] ?? null,
            isset($data['metric']) ? new WidgetMetric($data['metric']) : null,
            isset($data['group_by_column_uuid']) ? new WidgetColumnUuid($data['group_by_column_uuid']) : null,
            isset($data['value_column_uuid']) ? new WidgetColumnUuid($data['value_column_uuid']) : null,
            isset($data['sort_column_uuid']) ? new WidgetColumnUuid($data['sort_column_uuid']) : null,
            isset($data['sort_direction']) ? new WidgetSortDirection($data['sort_direction']) : null,
            isset($data['limit']) ? (int) $data['limit'] : null,
            isset($data['position']) ? (int) $data['position'] : null,
            array_map(static fn (array $filter): WidgetFilterInputDto => WidgetFilterInputDto::fromValidated($filter), $data['filters'] ?? []),
        );
    }
}
