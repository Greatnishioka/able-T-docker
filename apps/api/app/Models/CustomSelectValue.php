<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $column_id
 * @property int $selected_option_id
 * @property CustomColumn $column
 * @property CustomColumnOption|null $selectedOption
 */
final class CustomSelectValue extends Model
{
    protected $fillable = ['row_id', 'column_id', 'selected_option_id'];

    /**
     * @return BelongsTo<CustomColumn, $this>
     */
    public function column(): BelongsTo
    {
        return $this->belongsTo(CustomColumn::class, 'column_id');
    }

    /**
     * @return BelongsTo<CustomColumnOption, $this>
     */
    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(CustomColumnOption::class, 'selected_option_id');
    }
}
