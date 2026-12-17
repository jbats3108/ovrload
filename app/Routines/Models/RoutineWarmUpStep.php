<?php

namespace App\Routines\Models;

use App\Shared\Enums\WarmUpWeightMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Override;

#[Fillable([
    'routine_set_group_id',
    'position',
    'weight_mode',
    'percent_of_working',
    'weight_g',
    'reps',
    'has_setup_after',
])]
class RoutineWarmUpStep extends Model
{
    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'weight_mode' => WarmUpWeightMode::class,
            'percent_of_working' => 'integer',
            'weight_g' => 'integer',
            'reps' => 'integer',
            'has_setup_after' => 'boolean',
        ];
    }
}
