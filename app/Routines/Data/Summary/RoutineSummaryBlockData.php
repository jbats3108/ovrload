<?php

namespace App\Routines\Data\Summary;

use App\Routines\Data\Editor\SyncDropsetData;
use App\Routines\Data\RoutineBlockStructureData;
use App\Routines\Models\RoutineBlock;
use App\Routines\Models\RoutineBlockExercise;
use App\Routines\Models\RoutineSetGroup;
use App\Shared\Enums\BlockType;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class RoutineSummaryBlockData extends Data
{
    /**
     * @param  DataCollection<int, RoutineSummaryExerciseData>  $exercises
     */
    public function __construct(
        public readonly int $position,
        public readonly BlockType $type,
        public readonly bool $hasSetupAfter,
        public readonly bool $hasSetupAfterWarmUp,
        public readonly ?int $stageRestSeconds,
        #[DataCollectionOf(RoutineSummaryExerciseData::class)]
        public readonly DataCollection $exercises,
        public readonly RoutineSummarySetGroupData $working,
        public readonly ?RoutineSummaryWarmUpData $warmUp = null,
    ) {}

    public static function fromBlock(RoutineBlock $block, ?int $defaultBarWeightG): self
    {
        $structure = RoutineBlockStructureData::fromRoutineBlock($block);
        $working = $structure->workingGroup;
        $warmUp = $structure->warmUpGroup;

        $exercises = [];
        foreach ($block->blockExercises as $row) {
            $exercises[] = RoutineSummaryExerciseData::fromRoutineBlockExercise($row);
        }

        $dropsets = [];
        foreach ($structure->dropsets as $dropset) {
            /** @var SyncDropsetData $dropset */
            $dropsets[] = new RoutineSummaryDropsetData(
                setIndex: $dropset->setIndex,
                segments: $dropset->segments,
            );
        }

        $lead = $block->blockExercises->first();
        $leadWorkingWeightG = $lead instanceof RoutineBlockExercise ? (int) $lead->working_weight_g : 0;
        $leadEquipment = $lead instanceof RoutineBlockExercise ? $lead->exercise?->equipment : null;

        $warmUpData = null;
        if ($warmUp instanceof RoutineSetGroup && $warmUp->warmUpSteps->isNotEmpty()) {
            $steps = [];
            foreach ($warmUp->warmUpSteps as $step) {
                $steps[] = RoutineSummaryWarmUpStepData::fromStep(
                    $step,
                    $leadWorkingWeightG,
                    $defaultBarWeightG,
                    $leadEquipment,
                );
            }

            $warmUpData = new RoutineSummaryWarmUpData(
                setCount: (int) $warmUp->set_count,
                restSeconds: (int) $warmUp->rest_seconds,
                steps: RoutineSummaryWarmUpStepData::collect($steps, DataCollection::class),
            );
        }

        return new self(
            position: $structure->position,
            type: $structure->type,
            hasSetupAfter: $structure->hasSetupAfter,
            hasSetupAfterWarmUp: $structure->hasSetupAfterWarmUp,
            stageRestSeconds: $structure->stageRestSeconds,
            exercises: RoutineSummaryExerciseData::collect($exercises, DataCollection::class),
            working: new RoutineSummarySetGroupData(
                setCount: $working instanceof RoutineSetGroup ? (int) $working->set_count : 0,
                restSeconds: $working instanceof RoutineSetGroup ? (int) $working->rest_seconds : 0,
                dropsets: RoutineSummaryDropsetData::collect($dropsets, DataCollection::class),
            ),
            warmUp: $warmUpData,
        );
    }
}
