<?php

namespace App\Exercises\Data;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * The heaviest working set a lifter actually achieved for an exercise, from their
 * most recent finished standard workout.
 */
#[MapName(SnakeCaseMapper::class)]
class ExerciseProgressData extends Data
{
    /**
     * @param  string  $achievedAt  ISO 8601 timestamp of the workout that produced the set.
     * @param  string  $routineName  Routine that workout was played from.
     * @param  ?string  $viaExerciseName  Set when the history came from a linked exercise.
     */
    public function __construct(
        public readonly float $weightKg,
        public readonly int $reps,
        public readonly string $achievedAt,
        public readonly string $routineName,
        public readonly ?string $viaExerciseName = null,
    ) {}
}
