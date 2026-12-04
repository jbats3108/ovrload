<?php

namespace App\Routines\Data\Summary;

use App\Exercises\Enums\ExerciseEquipment;
use App\Routines\Models\RoutineWarmUpStep;
use App\Shared\Enums\WarmUpWeightMode;
use App\Shared\Support\WarmUpStepSupport;
use App\Shared\Support\Weight;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class RoutineSummaryWarmUpStepData extends Data
{
    public function __construct(
        public readonly WarmUpWeightMode $mode,
        public readonly int $reps,
        public readonly ?int $percent,
        /** Absolute load resolved for this step, in kg. Null when it cannot be computed (e.g. bar step without a plate profile). */
        public readonly ?float $loadKg,
        public readonly bool $hasSetupAfter,
    ) {}

    public static function fromStep(
        RoutineWarmUpStep $step,
        int $workingWeightG,
        ?int $defaultBarWeightG,
        ?ExerciseEquipment $equipment,
    ): self {
        $mode = $step->weight_mode ?? WarmUpWeightMode::Percent;

        $loadG = WarmUpStepSupport::targetWeightG(
            $mode,
            $step->percent_of_working,
            $workingWeightG,
            $defaultBarWeightG,
            $equipment,
            $step->weight_g,
        );

        return new self(
            mode: $mode,
            reps: (int) ($step->reps ?? 0),
            percent: $mode === WarmUpWeightMode::Bar ? null : $step->percent_of_working,
            loadKg: $loadG === null ? null : Weight::gramsToKg($loadG),
            hasSetupAfter: (bool) $step->has_setup_after,
        );
    }
}
