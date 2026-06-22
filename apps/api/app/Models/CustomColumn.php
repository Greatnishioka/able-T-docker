<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $column_uuid
 * @property int $sort_order
 * @property bool $is_required
 * @property CustomColumnDetail|null $detail
 * @property Collection<int, CustomColumnOption> $options
 * @property Collection<int, CustomColumnConstraint> $constraints
 */
final class CustomColumn extends Model
{
    protected $fillable = ['column_uuid', 'table_id', 'sort_order', 'is_required'];

    protected function casts(): array
    {
        return [
            'is_required' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<CustomTable, $this>
     */
    public function table(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class, 'table_id');
    }

    /**
     * @return HasOne<CustomColumnDetail, $this>
     */
    public function detail(): HasOne
    {
        return $this->hasOne(CustomColumnDetail::class, 'column_id');
    }

    /**
     * @return HasMany<CustomColumnOption, $this>
     */
    public function options(): HasMany
    {
        return $this->hasMany(CustomColumnOption::class, 'column_id')->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<CustomColumnConstraint, $this>
     */
    public function constraints(): HasMany
    {
        return $this->hasMany(CustomColumnConstraint::class, 'column_id')->orderBy('id');
    }
}
