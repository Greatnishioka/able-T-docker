<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class DashboardMember extends Model
{
    protected $fillable = ['dashboard_id', 'user_id', 'role_id'];

    /**
     * @return BelongsTo<DashboardMemberRole, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(DashboardMemberRole::class, 'role_id');
    }

    /**
     * @return BelongsTo<Dashboard, $this>
     */
    public function dashboard(): BelongsTo
    {
        return $this->belongsTo(Dashboard::class, 'dashboard_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
