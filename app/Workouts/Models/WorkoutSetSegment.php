<?php

namespace App\Workouts\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Fillable([
    'workout_set_id',
    'position',
    'weight_g',
])]
class WorkoutSetSegment extends Model
{
    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'weight_g' => 'integer',
        ];
    }
}
