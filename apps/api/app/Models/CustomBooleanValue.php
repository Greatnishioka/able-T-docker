<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $column_id
 * @property bool $value
 * @property CustomColumn $column
 */
final class CustomBooleanValue extends Model
{
    protected $fillable = ['row_id', 'column_id', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<CustomColumn, $this>
     */
    public function column(): BelongsTo
    {
        return $this->belongsTo(CustomColumn::class, 'column_id');
    }
}
