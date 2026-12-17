<?php

namespace App\Users\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'name',
])]
class PlateProfile extends Model
{
    /** @return HasMany<PlateProfileBar, $this> */
    public function bars(): HasMany
    {
        return $this->hasMany(PlateProfileBar::class);
    }

    /** @return HasMany<PlateProfilePlate, $this> */
    public function plates(): HasMany
    {
        return $this->hasMany(PlateProfilePlate::class);
    }
}
