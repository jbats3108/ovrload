<?php

namespace App\Routines\Data\Editor;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class RoutineEditorExerciseOptionData extends Data
{
    /**
     * @param  ?float  $lastWeightKg  Heaviest set from the most recent finished workout, if any.
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly string $primaryMuscleGroup,
        public readonly bool $isCustom = false,
        public readonly ?string $equipment = null,
        public readonly ?float $lastWeightKg = null,
        public readonly ?int $lastReps = null,
        public readonly ?string $lastAchievedAt = null,
        public readonly ?string $lastRoutineName = null,
        public readonly ?string $viaExerciseName = null,
    ) {}
}
