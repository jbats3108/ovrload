<?php

namespace App\Exercises\Models;

use App\Users\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Per-user link: progress logged on the source exercise counts toward the target exercise.
 *
 * Display-only mapping — it never changes a routine's working weight or a workout snapshot.
 */
#[Fillable([
    'user_id',
    'source_exercise_id',
    'target_exercise_id',
])]
class ExerciseAlias extends Model
{
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Exercise, $this> */
    public function sourceExercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class, 'source_exercise_id');
    }

    /** @return BelongsTo<Exercise, $this> */
    public function targetExercise(): BelongsTo
    {
        return $this->belongsTo(Exercise::class, 'target_exercise_id');
    }
}
