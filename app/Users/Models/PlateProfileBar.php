<?php

namespace App\Users\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Fillable([
    'plate_profile_id',
    'name',
    'weight_g',
    'is_default',
])]
class PlateProfileBar extends Model
{
    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'weight_g' => 'integer',
            'is_default' => 'boolean',
        ];
    }
}
