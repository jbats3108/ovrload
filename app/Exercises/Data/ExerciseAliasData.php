<?php

namespace App\Exercises\Data;

use App\Exercises\Models\ExerciseAlias;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class ExerciseAliasData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly int $sourceExerciseId,
        public readonly string $sourceExerciseName,
        public readonly int $targetExerciseId,
        public readonly string $targetExerciseName,
    ) {}

    public static function fromAlias(ExerciseAlias $alias): self
    {
        $alias->loadMissing(['sourceExercise', 'targetExercise']);

        return new self(
            id: $alias->id,
            sourceExerciseId: $alias->source_exercise_id,
            sourceExerciseName: $alias->sourceExercise->getName(),
            targetExerciseId: $alias->target_exercise_id,
            targetExerciseName: $alias->targetExercise->getName(),
        );
    }
}
