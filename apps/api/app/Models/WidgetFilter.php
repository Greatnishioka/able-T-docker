<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $widget_id
 * @property int $column_id
 * @property string|null $value
 * @property string|null $value_to
 * @property int $position
 */
final class WidgetFilter extends Model
{
    protected $fillable = ['widget_id', 'column_id', 'operator_id', 'value', 'value_to', 'position'];

    /**
     * @return BelongsTo<Widget, $this>
     */
    public function widget(): BelongsTo
    {
        return $this->belongsTo(Widget::class, 'widget_id');
    }

    /**
     * @return BelongsTo<CustomColumn, $this>
     */
    public function column(): BelongsTo
    {
        return $this->belongsTo(CustomColumn::class, 'column_id');
    }

    /**
     * @return BelongsTo<FilterOperator, $this>
     */
    public function operator(): BelongsTo
    {
        return $this->belongsTo(FilterOperator::class, 'operator_id');
    }
}
