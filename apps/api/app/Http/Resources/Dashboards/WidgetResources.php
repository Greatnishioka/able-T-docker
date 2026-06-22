<?php

namespace App\Http\Resources\Dashboards;

use App\Domain\Dashboards\Entity\WidgetEntity;
use App\Domain\Dashboards\ValueObject\WidgetFilterCriterion;

final class WidgetResources
{
    /**
     * @return array{message:string,data:array{widget:array<string, mixed>}}
     */
    public function makeResponse(string $message, WidgetEntity $widget): array
    {
        return ['message' => $message, 'data' => ['widget' => $this->payload($widget)]];
    }

    /**
     * @param  list<WidgetEntity>  $widgets
     * @return array{message:string,data:array{widgets:list<array<string, mixed>>}}
     */
    public function makeListResponse(string $message, array $widgets): array
    {
        return [
            'message' => $message,
            'data' => ['widgets' => array_map(fn (WidgetEntity $widget): array => $this->payload($widget), $widgets)],
        ];
    }

    /**
     * @return array{message:string,data:array<string, never>}
     */
    public function makeEmptyResponse(string $message): array
    {
        return ['message' => $message, 'data' => []];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(WidgetEntity $widget): array
    {
        return [
            'widget_uuid' => $widget->widgetUuid->getValue(),
            'source_table_uuid' => $widget->sourceTableUuid->getValue(),
            'type' => $widget->type->getValue(),
            'title' => $widget->title,
            'metric' => $widget->metric?->getValue(),
            'group_by_column_uuid' => $widget->groupByColumnUuid?->getValue(),
            'value_column_uuid' => $widget->valueColumnUuid?->getValue(),
            'sort_column_uuid' => $widget->sortColumnUuid?->getValue(),
            'sort_direction' => $widget->sortDirection?->getValue(),
            'limit' => $widget->limit,
            'position' => $widget->position,
            'filters' => array_map(static fn (WidgetFilterCriterion $filter): array => [
                'column_uuid' => $filter->columnUuid->getValue(),
                'operator' => $filter->operator,
                'value' => $filter->value,
                'value_to' => $filter->valueTo,
            ], $widget->filters),
            'created_at' => $widget->createdAt,
            'updated_at' => $widget->updatedAt,
        ];
    }
}
