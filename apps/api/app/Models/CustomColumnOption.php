<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $option_uuid
 * @property string $label
 * @property string $value
 * @property int $sort_order
 */
final class CustomColumnOption extends Model
{
    protected $fillable = ['option_uuid', 'column_id', 'label', 'value', 'sort_order'];

    /**
     * @return BelongsTo<CustomColumn, $this>
     */
    public function column(): BelongsTo
    {
        return $this->belongsTo(CustomColumn::class, 'column_id');
    }
}
