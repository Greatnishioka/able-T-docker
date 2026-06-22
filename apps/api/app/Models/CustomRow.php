<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $row_uuid
 */
final class CustomRow extends Model
{
    protected $fillable = ['row_uuid', 'table_id'];

    /**
     * @return BelongsTo<CustomTable, $this>
     */
    public function table(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class, 'table_id');
    }

    /**
     * @return HasMany<CustomTextValue, $this>
     */
    public function textValues(): HasMany
    {
        return $this->hasMany(CustomTextValue::class, 'row_id');
    }

    /**
     * @return HasMany<CustomNumberValue, $this>
     */
    public function numberValues(): HasMany
    {
        return $this->hasMany(CustomNumberValue::class, 'row_id');
    }

    /**
     * @return HasMany<CustomBooleanValue, $this>
     */
    public function booleanValues(): HasMany
    {
        return $this->hasMany(CustomBooleanValue::class, 'row_id');
    }

    /**
     * @return HasMany<CustomDateValue, $this>
     */
    public function dateValues(): HasMany
    {
        return $this->hasMany(CustomDateValue::class, 'row_id');
    }

    /**
     * @return HasMany<CustomSelectValue, $this>
     */
    public function selectValues(): HasMany
    {
        return $this->hasMany(CustomSelectValue::class, 'row_id');
    }
}
