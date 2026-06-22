<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $column_id
 * @property Carbon|string $value
 * @property CustomColumn $column
 */
final class CustomDateValue extends Model
{
    protected $fillable = ['row_id', 'column_id', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'date:Y-m-d',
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
