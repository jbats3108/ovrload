<?php

namespace App\Routines\Data\Editor;

use App\Routines\Data\RoutineBlockStructureData;
use App\Routines\Models\Routine;
use App\Routines\Models\RoutineBlock;
use App\Routines\Models\RoutineBlockExercise;
use App\Routines\Models\RoutineSetGroup;
use App\Shared\Enums\PrescriptionMode;
use App\Shared\Enums\WarmUpWeightMode;
use App\Shared\Support\Weight;
use App\Users\Enums\ProgressionStyle;
use App\Users\Enums\ProgressiveMidBlock;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class RoutineEditorPageData extends Data
{
    /**
     * @param  DataCollection<int, RoutineEditorBlockData>  $blocks
     * @param  DataCollection<int, RoutineEditorExerciseOptionData>  $exercises
     */
    public function __construct(
        public readonly int $id,
        public readonly string $slug,
        public readonly string $name,
        public readonly ?int $defaultExerciseProfileId,
        public readonly int $deloadEveryN,
        public readonly string $progressionStyle,
        public readonly string $progressiveMidBlock,
        public readonly string $updatedAt,
        #[DataCollectionOf(RoutineEditorBlockData::class)]
        public readonly DataCollection $blocks,
        #[DataCollectionOf(RoutineEditorExerciseOptionData::class)]
        public readonly DataCollection $exercises,
        public readonly string $weightUnit,
    ) {}

    /**
     * @param  DataCollection<int, RoutineEditorExerciseOptionData>  $exercises
     */
    public static function fromRoutine(Routine $routine, DataCollection $exercises, string $weightUnit): self
    {
        $routine->loadMissing(Routine::EDITOR_STRUCTURE);

        $blocks = $routine->blocks->map(function (RoutineBlock $block): RoutineEditorBlockData {
            $structure = RoutineBlockStructureData::fromRoutineBlock($block);
            $working = $structure->workingGroup;
            $warmUp = $structure->warmUpGroup;

            return new RoutineEditorBlockData(
                isSuperset: $structure->isSuperset,
                hasSetupAfter: $structure->hasSetupAfter,
                hasSetupAfterWarmUp: $structure->hasSetupAfterWarmUp,
                sharedProfileId: $structure->sharedProfileId,
                sharedProfileFingerprint: $structure->sharedProfileFingerprint,
                exercises: RoutineEditorBlockExerciseData::collect(
                    $structure->blockExercises->map(fn (RoutineBlockExercise $row): RoutineEditorBlockExerciseData => new RoutineEditorBlockExerciseData(
                        exerciseId: $row->exercise_id,
                        workingWeightKg: Weight::gramsToKg($row->working_weight_g),
                        note: $row->note,
                        prescribedReps: $row->prescribed_reps,
                        prescriptionMode: $row->prescription_mode ?? PrescriptionMode::Reps,
                        prescribedDurationSeconds: $row->prescribed_duration_seconds,
                        achievementFloor: $row->achievement_floor_override,
                        progressionTarget: $row->progression_target_override,
                        floorIsDerived: $row->floor_is_derived,
                        exerciseProfileId: $row->exercise_profile_id,
                        exerciseProfileFingerprint: $row->exercise_profile_fingerprint,
                        deloadWeightFactor: (float) $row->deload_weight_factor,
                        deloadRepsFactor: (float) $row->deload_reps_factor,
                        deloadExerciseId: $row->deload_exercise_id,
                        deloadWorkingWeightKg: $row->deload_working_weight_g !== null
                            ? Weight::gramsToKg($row->deload_working_weight_g)
                            : null,
                        deloadNote: $row->deload_note,
                    )),
                    DataCollection::class,
                ),
                working: new SyncSetGroupData(
                    setCount: $working instanceof RoutineSetGroup ? $working->set_count : 3,
                    restSeconds: $working instanceof RoutineSetGroup ? $working->rest_seconds : 120,
                    dropsets: $structure->dropsets,
                ),
                warmUp: new SyncWarmUpData(
                    setCount: $warmUp instanceof RoutineSetGroup ? $warmUp->set_count : 0,
                    restSeconds: $warmUp instanceof RoutineSetGroup ? $warmUp->rest_seconds : 60,
                    steps: SyncWarmUpStepData::collect(
                        $warmUp instanceof RoutineSetGroup
                            ? $warmUp->warmUpSteps->map(fn ($step): SyncWarmUpStepData => new SyncWarmUpStepData(
                                mode: $step->weight_mode ?? WarmUpWeightMode::Percent,
                                percent: $step->percent_of_working !== null ? (int) $step->percent_of_working : null,
                                weightKg: $step->weight_g !== null ? Weight::gramsToKg((int) $step->weight_g) : null,
                                reps: (int) ($step->reps ?? 5),
                                hasSetupAfter: (bool) $step->has_setup_after,
                            ))
                            : [],
                        DataCollection::class,
                    ),
                ),
                type: $structure->type,
                stageRestSeconds: $structure->stageRestSeconds,
            );
        });

        return new self(
            id: $routine->id,
            slug: $routine->getSlug(),
            name: $routine->getName(),
            defaultExerciseProfileId: $routine->default_exercise_profile_id,
            deloadEveryN: (int) $routine->deload_every_n,
            progressionStyle: ($routine->progression_style ?? ProgressionStyle::StraightSets)->value,
            progressiveMidBlock: ($routine->progressive_mid_block ?? ProgressiveMidBlock::Ask)->value,
            updatedAt: $routine->updated_at?->toIso8601String() ?? now()->toIso8601String(),
            blocks: RoutineEditorBlockData::collect($blocks, DataCollection::class),
            exercises: $exercises,
            weightUnit: $weightUnit,
        );
    }
}
