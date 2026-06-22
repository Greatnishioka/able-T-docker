<?php

namespace App\Http\Resources\Dashboards;

use App\Domain\Dashboards\Entity\WidgetResultEntity;

final class DashboardDataResources
{
    /**
     * @param  list<WidgetResultEntity>  $results
     * @return array{message:string,data:array{widgets:list<array<string, mixed>>}}
     */
    public function makeResponse(string $message, array $results): array
    {
        return [
            'message' => $message,
            'data' => ['widgets' => array_map(fn (WidgetResultEntity $result): array => $this->payload($result), $results)],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(WidgetResultEntity $result): array
    {
        return [
            'widget_uuid' => $result->widgetUuid->getValue(),
            'type' => $result->type->getValue(),
            'title' => $result->title,
            // result は全 widget 種別で同一構造（未使用キーは null / 空配列）。フロントは type を見つつ
            // 形は常に一定なので undefined を気にせず読める。
            'result' => [
                'value' => $result->value,
                'columns' => $result->columns ?? [],
                'rows' => $result->rows ?? [],
                'groups' => $result->groups ?? [],
            ],
        ];
    }
}
