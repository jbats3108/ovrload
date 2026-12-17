<?php

namespace App\Workouts\Models;

use App\Shared\Enums\SetGroupType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Override;

#[Fillable([
    'workout_block_id',
    'type',
    'set_count',
    'rest_seconds',
])]
class WorkoutSetGroup extends Model
{
    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'type' => SetGroupType::class,
            'set_count' => 'integer',
            'rest_seconds' => 'integer',
        ];
    }

    /** @return BelongsTo<WorkoutBlock, $this> */
    public function block(): BelongsTo
    {
        return $this->belongsTo(WorkoutBlock::class, 'workout_block_id');
    }

    /** @return HasMany<WorkoutWarmUpStep, $this> */
    public function warmUpSteps(): HasMany
    {
        return $this->hasMany(WorkoutWarmUpStep::class)->orderBy('position');
    }

    /** @return HasMany<WorkoutSet, $this> */
    public function sets(): HasMany
    {
        return $this->hasMany(WorkoutSet::class)->orderBy('set_index');
    }
}
