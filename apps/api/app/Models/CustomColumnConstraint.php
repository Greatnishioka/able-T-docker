<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property string $constraint_uuid
 * @property int $column_id
 * @property int $constraint_type_id
 * @property array<string, mixed>|null $parameters
 * @property CustomColumnConstraintType|null $type
 */
final class CustomColumnConstraint extends Model
{
    protected $fillable = ['constraint_uuid', 'column_id', 'constraint_type_id', 'parameters'];

    protected function casts(): array
    {
        return [
            'parameters' => 'array',
        ];
    }

    /**
     * @return BelongsTo<CustomColumn, $this>
     */
    public function column(): BelongsTo
    {
        return $this->belongsTo(CustomColumn::class, 'column_id');
    }

    /**
     * @return BelongsTo<CustomColumnConstraintType, $this>
     */
    public function type(): BelongsTo
    {
        return $this->belongsTo(CustomColumnConstraintType::class, 'constraint_type_id');
    }
}
