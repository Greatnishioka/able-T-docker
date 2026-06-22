<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $name
 * @property string|null $default_value
 * @property CustomColumnType $type
 */
final class CustomColumnDetail extends Model
{
    protected $fillable = ['column_id', 'column_type_id', 'name', 'default_value'];

    /**
     * @return BelongsTo<CustomColumn, $this>
     */
    public function column(): BelongsTo
    {
        return $this->belongsTo(CustomColumn::class, 'column_id');
    }

    /**
     * @return BelongsTo<CustomColumnType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(CustomColumnType::class, 'column_type_id');
    }
}
