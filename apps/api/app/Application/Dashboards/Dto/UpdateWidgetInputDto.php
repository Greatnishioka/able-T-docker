<?php

namespace App\Application\Dashboards\Dto;

use App\Domain\Dashboards\ValueObject\WidgetColumnUuid;
use App\Domain\Dashboards\ValueObject\WidgetMetric;
use App\Domain\Dashboards\ValueObject\WidgetSortDirection;
use App\Domain\Dashboards\ValueObject\WidgetType;

final readonly class UpdateWidgetInputDto
{
    /**
     * @param  list<WidgetFilterInputDto>|null  $filters
     * @param  list<string>  $provided  request に明示的に含まれた field key の一覧
     */
    public function __construct(
        public ?string $title,
        public ?WidgetType $type,
        public ?WidgetMetric $metric,
        public ?WidgetColumnUuid $groupByColumnUuid,
        public ?WidgetColumnUuid $valueColumnUuid,
        public ?WidgetColumnUuid $sortColumnUuid,
        public ?WidgetSortDirection $sortDirection,
        public ?int $limit,
        public ?int $position,
        public ?array $filters,
        public array $provided,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromValidated(array $data): self
    {
        /** @var list<array{column_uuid:string,operator:string,value?:mixed,value_to?:mixed}> $filterData */
        $filterData = is_array($data['filters'] ?? null) ? $data['filters'] : [];

        return new self(
            isset($data['title']) && is_string($data['title']) ? $data['title'] : null,
            isset($data['type']) && is_string($data['type']) ? new WidgetType($data['type']) : null,
            isset($data['metric']) && is_string($data['metric']) ? new WidgetMetric($data['metric']) : null,
            isset($data['group_by_column_uuid']) && is_string($data['group_by_column_uuid']) ? new WidgetColumnUuid($data['group_by_column_uuid']) : null,
            isset($data['value_column_uuid']) && is_string($data['value_column_uuid']) ? new WidgetColumnUuid($data['value_column_uuid']) : null,
            isset($data['sort_column_uuid']) && is_string($data['sort_column_uuid']) ? new WidgetColumnUuid($data['sort_column_uuid']) : null,
            isset($data['sort_direction']) && is_string($data['sort_direction']) ? new WidgetSortDirection($data['sort_direction']) : null,
            isset($data['limit']) ? (int) $data['limit'] : null,
            isset($data['position']) ? (int) $data['position'] : null,
            array_key_exists('filters', $data) ? array_map(static fn (array $filter): WidgetFilterInputDto => WidgetFilterInputDto::fromValidated($filter), $filterData) : null,
            array_keys($data),
        );
    }

    /**
     * 指定 field が request に含まれていたかを返す。
     */
    public function has(string $field): bool
    {
        return in_array($field, $this->provided, true);
    }
}
