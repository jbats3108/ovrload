<?php

namespace App\Routines\Data\Summary;

use App\Routines\Models\RoutineBlockExercise;
use App\Shared\Enums\PrescriptionMode;
use App\Shared\Support\Weight;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class RoutineSummaryExerciseData extends Data
{
    public function __construct(
        public readonly int $position,
        public readonly ?int $exerciseId,
        public readonly string $name,
        public readonly bool $isTimed,
        public readonly float $workingWeightKg,
        public readonly ?int $prescribedReps,
        public readonly ?int $prescribedDurationSeconds,
        public readonly ?string $note,
        public readonly float $deloadWeightFactor,
        public readonly float $deloadRepsFactor,
        public readonly ?string $deloadAlternateName,
        public readonly ?float $deloadAlternateWeightKg,
        public readonly ?string $deloadAlternateNote,
    ) {}

    public static function fromRoutineBlockExercise(RoutineBlockExercise $row): self
    {
        return new self(
            position: (int) $row->position,
            exerciseId: $row->exercise_id,
            name: $row->exercise?->getName() ?? 'Exercise',
            isTimed: ($row->prescription_mode ?? PrescriptionMode::Reps) === PrescriptionMode::Duration,
            workingWeightKg: Weight::gramsToKg((int) $row->working_weight_g),
            prescribedReps: $row->prescribed_reps,
            prescribedDurationSeconds: $row->prescribed_duration_seconds,
            note: $row->note,
            deloadWeightFactor: (float) $row->deload_weight_factor,
            deloadRepsFactor: (float) $row->deload_reps_factor,
            deloadAlternateName: $row->deloadExercise?->getName(),
            deloadAlternateWeightKg: $row->deload_working_weight_g !== null
                ? Weight::gramsToKg((int) $row->deload_working_weight_g)
                : null,
            deloadAlternateNote: $row->deload_note,
        );
    }
}
