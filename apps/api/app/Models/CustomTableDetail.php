<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $name
 * @property string|null $description
 */
final class CustomTableDetail extends Model
{
    protected $fillable = ['table_id', 'name', 'description'];

    /**
     * @return BelongsTo<CustomTable, $this>
     */
    public function table(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class, 'table_id');
    }
}
