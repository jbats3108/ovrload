<?php

namespace App\Routines\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Fillable([
    'routine_set_group_id',
    'set_index',
    'position',
    'weight_g',
])]
class RoutineDropsetSegment extends Model
{
    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'set_index' => 'integer',
            'position' => 'integer',
            'weight_g' => 'integer',
        ];
    }
}
