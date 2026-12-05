<?php

namespace App\Routines\Data\Editor;

use App\Shared\Data\Validation\DeloadRepsFactor;
use App\Shared\Data\Validation\DeloadWeightFactor;
use App\Shared\Enums\PrescriptionMode;
use App\Shared\Support\Weight;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Different;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Attributes\Validation\RequiredWith;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class SyncBlockExerciseData extends Data
{
    public function __construct(
        public readonly int $exerciseId,

        #[Min(0)]
        public readonly float $workingWeightKg,

        #[Nullable, Max(64)]
        public readonly ?string $note = null,

        #[Nullable, Min(1), Max(100)]
        public readonly ?int $prescribedReps = null,

        public readonly PrescriptionMode $prescriptionMode = PrescriptionMode::Reps,

        #[Nullable, Min(1), Max(3600)]
        public readonly ?int $prescribedDurationSeconds = null,

        #[Nullable, Min(1), Max(100)]
        public readonly ?int $achievementFloor = null,

        #[Nullable]
        public readonly ?bool $floorIsDerived = null,

        #[Nullable, Min(1), Max(100)]
        public readonly ?int $progressionTarget = null,

        #[Nullable]
        public readonly ?int $exerciseProfileId = null,

        public readonly ?string $exerciseProfileFingerprint = null,

        #[Nullable, DeloadWeightFactor]
        public readonly ?float $deloadWeightFactor = null,

        #[Nullable, DeloadRepsFactor]
        public readonly ?float $deloadRepsFactor = null,

        #[Nullable, Different('exercise_id'), RequiredWith('deload_working_weight_kg')]
        public readonly ?int $deloadExerciseId = null,

        #[Nullable, Min(0), RequiredWith('deload_exercise_id')]
        public readonly ?float $deloadWorkingWeightKg = null,

        #[Nullable, Max(64)]
        public readonly ?string $deloadNote = null,
    ) {}

    public function workingWeightGrams(): int
    {
        return Weight::kgToGrams($this->workingWeightKg);
    }

    public function deloadWorkingWeightGrams(): ?int
    {
        if ($this->deloadWorkingWeightKg === null) {
            return null;
        }

        return Weight::kgToGrams($this->deloadWorkingWeightKg);
    }
}
