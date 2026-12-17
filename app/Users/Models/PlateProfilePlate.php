<?php

namespace App\Users\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Fillable([
    'plate_profile_id',
    'denomination_g',
    'count',
    'colour',
])]
class PlateProfilePlate extends Model
{
    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'denomination_g' => 'integer',
            'count' => 'integer',
        ];
    }
}
