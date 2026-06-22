<?php

namespace App\Domain\Dashboards\Entity;

use App\Domain\Common\Entity\Entity;
use App\Domain\Dashboards\ValueObject\WidgetType;
use App\Domain\Dashboards\ValueObject\WidgetUuid;

final readonly class WidgetResultEntity implements Entity
{
    /**
     * widget をライブ集計した結果。種別に応じて value（kpi）/ columns,rows（table,list）/ groups（bar,line,pie）を保持する。
     *
     * @param  list<array{column_uuid:string,name:string|null,type:string|null}>|null  $columns
     * @param  list<array{row_uuid:string,values:array<string, mixed>}>|null  $rows
     * @param  list<array{label:string,value:float|null}>|null  $groups
     */
    public function __construct(
        public WidgetUuid $widgetUuid,
        public WidgetType $type,
        public ?string $title,
        public ?float $value,
        public ?array $columns,
        public ?array $rows,
        public ?array $groups,
    ) {}
}
