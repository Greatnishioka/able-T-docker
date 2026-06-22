<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $code
 * @property string $name
 * @property string|null $description
 */
final class CustomColumnConstraintType extends Model
{
    protected $fillable = ['code', 'name', 'description'];
}
