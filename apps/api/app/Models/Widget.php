<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $widget_uuid
 * @property int $dashboard_id
 * @property int $source_table_id
 * @property string|null $title
 * @property int|null $limit_count
 * @property int $position
 */
final class Widget extends Model
{
    protected $fillable = [
        'widget_uuid',
        'dashboard_id',
        'source_table_id',
        'widget_type_id',
        'title',
        'metric_id',
        'group_by_column_id',
        'value_column_id',
        'sort_column_id',
        'sort_direction_id',
        'limit_count',
        'position',
    ];

    /**
     * @return BelongsTo<Dashboard, $this>
     */
    public function dashboard(): BelongsTo
    {
        return $this->belongsTo(Dashboard::class, 'dashboard_id');
    }

    /**
     * @return BelongsTo<CustomTable, $this>
     */
    public function sourceTable(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class, 'source_table_id');
    }

    /**
     * @return BelongsTo<WidgetType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(WidgetType::class, 'widget_type_id');
    }

    /**
     * @return BelongsTo<WidgetMetric, $this>
     */
    public function metric(): BelongsTo
    {
        return $this->belongsTo(WidgetMetric::class, 'metric_id');
    }

    /**
     * @return BelongsTo<CustomColumn, $this>
     */
    public function groupByColumn(): BelongsTo
    {
        return $this->belongsTo(CustomColumn::class, 'group_by_column_id');
    }

    /**
     * @return BelongsTo<CustomColumn, $this>
     */
    public function valueColumn(): BelongsTo
    {
        return $this->belongsTo(CustomColumn::class, 'value_column_id');
    }

    /**
     * @return BelongsTo<CustomColumn, $this>
     */
    public function sortColumn(): BelongsTo
    {
        return $this->belongsTo(CustomColumn::class, 'sort_column_id');
    }

    /**
     * @return BelongsTo<SortDirection, $this>
     */
    public function sortDirection(): BelongsTo
    {
        return $this->belongsTo(SortDirection::class, 'sort_direction_id');
    }

    /**
     * @return HasMany<WidgetFilter, $this>
     */
    public function filters(): HasMany
    {
        return $this->hasMany(WidgetFilter::class, 'widget_id')->orderBy('position')->orderBy('id');
    }
}
