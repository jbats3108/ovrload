<?php

namespace App\Routines\Models;

use App\ExerciseProfiles\Models\ExerciseProfile;
use App\Exercises\Models\Exercise;
use App\Shared\Enums\PrescriptionMode;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Override;

#[Fillable([
    'routine_block_id',
    'exercise_profile_id',
    'exercise_profile_fingerprint',
    'exercise_id',
    'position',
    'prescription_mode',
    'prescribed_duration_seconds',
    'working_weight_g',
    'note',
    'deload_exercise_id',
    'deload_working_weight_g',
    'deload_note',
    'prescribed_reps',
    'achievement_floor_override',
    'floor_is_derived',
    'progression_target_override',
    'deload_weight_factor',
    'deload_reps_factor',
])]
class RoutineBlockExercise extends Model
{
    /** @var array<string, mixed> */
    #[Override]
    protected $attributes = [
        'deload_weight_factor' => 0.5,
        'deload_reps_factor' => 0.5,
    ];

    /** @return array<string, string> */
    #[Override]
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'exercise_profile_id' => 'integer',
            'prescription_mode' => PrescriptionMode::class,
            'prescribed_duration_seconds' => 'integer',
            'working_weight_g' => 'integer',
            'deload_working_weight_g' => 'integer',
            'prescribed_reps' => 'integer',
            'achievement_floor_override' => 'integer',
            'floor_is_derived' => 'boolean',
            'progression_target_override' => 'integer',
            'deload_weight_factor' => 'decimal:3',
            'deload_reps_factor' => 'decimal:3',
        ];
    }

    public function isTimed(): bool
    {
        return $this->prescription_mode === PrescriptionMode::Duration;
    }

    public function isRepBased(): bool
    {
        return $this->prescription_mode === PrescriptionMode::Reps;
    }

    /** @return BelongsTo<ExerciseProfile, $this> */
    public function exerciseProfile(): BelongsTo
    {
        return $this->belongsTo(ExerciseProfile::class, 'exercise_profile_id');
    }

    /** @return BelongsTo<Exercise, $this> */
    public function exercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class);
    }

    /** @return BelongsTo<Exercise, $this> */
    public function deloadExercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class, 'deload_exercise_id');
    }

    public function hasDeloadAlternate(): bool
    {
        return $this->deload_exercise_id !== null;
    }
}
