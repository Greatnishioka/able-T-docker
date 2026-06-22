<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 */
final class DashboardMemberRole extends Model
{
    protected $fillable = ['code', 'name', 'description'];
}
