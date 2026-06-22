<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 */
final class CustomTableMemberRole extends Model
{
    protected $fillable = ['code', 'name', 'description'];
}
