<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $column_id
 * @property string $value
 * @property CustomColumn $column
 */
final class CustomNumberValue extends Model
{
    protected $fillable = ['row_id', 'column_id', 'value'];

    /**
     * @return BelongsTo<CustomColumn, $this>
     */
    public function column(): BelongsTo
    {
        return $this->belongsTo(CustomColumn::class, 'column_id');
    }
}
