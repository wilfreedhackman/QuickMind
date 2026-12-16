<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Promo d'étudiants.
 *
 * @property int $id
 * @property string $name
 * @property string $code
 */
class Cohort extends Model
{
    protected $fillable = ['name', 'code'];

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
