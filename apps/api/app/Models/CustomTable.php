<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $table_uuid
 * @property CustomTableDetail|null $detail
 */
final class CustomTable extends Model
{
    use SoftDeletes;

    protected $fillable = ['table_uuid'];

    /**
     * @return HasOne<CustomTableDetail, $this>
     */
    public function detail(): HasOne
    {
        return $this->hasOne(CustomTableDetail::class, 'table_id');
    }

    /**
     * @return HasMany<CustomTableMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(CustomTableMember::class, 'table_id');
    }

    /**
     * @return HasMany<CustomColumn, $this>
     */
    public function columns(): HasMany
    {
        return $this->hasMany(CustomColumn::class, 'table_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<CustomRow, $this>
     */
    public function rows(): HasMany
    {
        return $this->hasMany(CustomRow::class, 'table_id')->orderBy('id');
    }
}
