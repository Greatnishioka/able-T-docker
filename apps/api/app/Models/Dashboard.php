<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * @property int $id
 * @property string $dashboard_uuid
 * @property int $visibility_id
 * @property string|null $share_token
 * @property DashboardDetail|null $detail
 * @property DashboardVisibility|null $visibility
 */
final class Dashboard extends Model
{
    use SoftDeletes;

    protected $fillable = ['dashboard_uuid', 'visibility_id', 'share_token'];

    /**
     * @return HasOne<DashboardDetail, $this>
     */
    public function detail(): HasOne
    {
        return $this->hasOne(DashboardDetail::class, 'dashboard_id');
    }

    /**
     * @return BelongsTo<DashboardVisibility, $this>
     */
    public function visibility(): BelongsTo
    {
        return $this->belongsTo(DashboardVisibility::class, 'visibility_id');
    }

    /**
     * @return HasMany<DashboardMember, $this>
     */
    public function members(): HasMany
    {
        return $this->hasMany(DashboardMember::class, 'dashboard_id');
    }

    /**
     * @return HasMany<Widget, $this>
     */
    public function widgets(): HasMany
    {
        return $this->hasMany(Widget::class, 'dashboard_id')->orderBy('position')->orderBy('id');
    }
}
