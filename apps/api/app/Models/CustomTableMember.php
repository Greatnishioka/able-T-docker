<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CustomTableMember extends Model
{
    protected $fillable = ['table_id', 'user_id', 'role_id'];

    /**
     * @return BelongsTo<CustomTableMemberRole, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(CustomTableMemberRole::class, 'role_id');
    }

    /**
     * @return BelongsTo<CustomTable, $this>
     */
    public function table(): BelongsTo
    {
        return $this->belongsTo(CustomTable::class, 'table_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
