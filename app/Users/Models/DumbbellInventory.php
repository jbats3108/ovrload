<?php

namespace App\Users\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'user_id',
    'name',
])]
class DumbbellInventory extends Model
{
    public const string DEFAULT_NAME = 'Gym';

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<DumbbellInventoryWeight, $this> */
    public function weights(): HasMany
    {
        return $this->hasMany(DumbbellInventoryWeight::class)->orderBy('position');
    }
}
