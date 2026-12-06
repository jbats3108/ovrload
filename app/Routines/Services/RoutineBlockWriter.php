<?php

namespace App\Routines\Services;

use App\ExerciseProfiles\Support\ExerciseProfileAssignment;
use App\Routines\Data\Editor\SyncBlockExerciseData;
use App\Routines\Data\Editor\SyncDropsetData;
use App\Routines\Data\Editor\SyncRoutineBlockData;
use App\Routines\Data\Editor\SyncWarmUpData;
use App\Routines\Data\Editor\SyncWarmUpStepData;
use App\Routines\Models\Routine;
use App\Routines\Models\RoutineBlock;
use App\Routines\Models\RoutineSetGroup;
use App\Routines\Support\PlannedRoutineBlock;
use App\Routines\Support\PlannedRoutineSetGroup;
use App\Routines\Support\RoutineBlockShape;
use App\Routines\Support\RoutineReferenceSet;
use App\Shared\Data\WeightKgSegmentData;
use App\Shared\Enums\BlockType;
use App\Shared\Enums\SetGroupType;
use App\Shared\Enums\WarmUpWeightMode;
use App\Shared\Support\Weight;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final readonly class RoutineBlockWriter
{
    public function __construct(
        private RoutineBlockProfileGuard $profiles,
        private RoutineBlockExerciseWriter $exercises,
    ) {}

    public function create(
        Routine $routine,
        int $position,
        SyncRoutineBlockData $blockData,
        bool $isLastBlock = false,
        ?RoutineReferenceSet $references = null,
    ): void {
        $references ??= RoutineReferenceSet::forBlock($routine->user, $blockData);

        $this->persist($routine, [
            $this->planBlock($routine, $position, $blockData, $isLastBlock, $references),
        ]);
    }

    /**
     * Plan and write every block of a routine in one pass.
     *
     * @param  list<SyncRoutineBlockData>  $blocks
     */
    public function replaceBlocks(Routine $routine, array $blocks, RoutineReferenceSet $references): void
    {
        $blocks = array_values($blocks);
        $lastIndex = count($blocks) - 1;
        $plans = [];

        foreach ($blocks as $index => $blockData) {
            $plans[] = $this->planBlock($routine, $index + 1, $blockData, $index === $lastIndex, $references);
        }

        $this->persist($routine, $plans);
    }

    private function planBlock(
        Routine $routine,
        int $position,
        SyncRoutineBlockData $blockData,
        bool $isLastBlock,
        RoutineReferenceSet $references,
    ): PlannedRoutineBlock {
        $blockType = $blockData->blockType();
        $isSuperset = $blockType === BlockType::Superset;
        $isCircuit = $blockType === BlockType::Circuit;
        /** @var list<SyncBlockExerciseData> $exercises */
        $exercises = $blockData->exercises->all();
        $warmUp = $blockData->warmUp ?? new SyncWarmUpData;
        $steps = $warmUp->stepList();
        $dropsets = $blockData->working->dropsetList();

        RoutineBlockShape::assert($blockType, $exercises, $dropsets, $steps, $blockData->sharedProfileId);

        $sharedProfile = $this->profiles->resolveSharedProfile(
            $routine->user,
            $blockData,
            $exercises,
            $isSuperset,
            $isCircuit,
            $references,
        );
        $this->profiles->assertSharedProfileNotTampered($sharedProfile, $blockData, $steps);
        $sharedFingerprint = ExerciseProfileAssignment::sharedProfileFingerprint(
            $sharedProfile,
            $blockData->sharedProfileFingerprint,
        );

        $exerciseRows = [];

        foreach (array_values($exercises) as $index => $exerciseData) {
            /** @var SyncBlockExerciseData $exerciseData */
            $exerciseRows[] = $this->exercises->forStorage(
                $routine->user,
                $exerciseData,
                $index + 1,
                $isSuperset,
                $isCircuit,
                $sharedProfile,
                $references,
            );
        }

        $setGroups = [
            new PlannedRoutineSetGroup(
                type: SetGroupType::Working->value,
                attributes: [
                    'set_count' => $blockData->working->setCount,
                    'rest_seconds' => $blockData->working->restSeconds,
                ],
                segments: $this->planDropsetSegments($blockData->working->setCount, $dropsets),
            ),
        ];

        if (! $isCircuit) {
            $setGroups[] = new PlannedRoutineSetGroup(
                type: SetGroupType::WarmUp->value,
                attributes: [
                    'set_count' => max(count($steps), $warmUp->setCount),
                    'rest_seconds' => $warmUp->restSeconds,
                ],
                steps: $this->planWarmUpSteps($steps),
            );
        }

        return new PlannedRoutineBlock(
            position: $position,
            attributes: [
                'routine_id' => $routine->id,
                'shared_exercise_profile_id' => $sharedProfile?->id,
                'shared_profile_fingerprint' => $sharedFingerprint,
                'type' => $blockType->value,
                'is_superset' => $isSuperset,
                'stage_rest_seconds' => $isCircuit ? ($blockData->stageRestSeconds ?? 15) : null,
                'has_setup_after' => $isLastBlock ? false : $blockData->hasSetupAfter,
                'has_setup_after_warm_up' => $isCircuit ? false : $blockData->hasSetupAfterWarmUp,
            ],
            exercises: $exerciseRows,
            setGroups: $setGroups,
        );
    }

    /**
     * @param  list<SyncWarmUpStepData>  $steps
     * @return list<array<string, mixed>>
     */
    private function planWarmUpSteps(array $steps): array
    {
        $rows = [];

        foreach ($steps as $stepIndex => $step) {
            $rows[] = [
                'position' => $stepIndex + 1,
                'weight_mode' => $step->mode->value,
                'percent_of_working' => $step->mode === WarmUpWeightMode::Percent
                    ? min(100, (int) $step->percent)
                    : null,
                'weight_g' => $step->mode === WarmUpWeightMode::Fixed && $step->weightKg !== null
                    ? Weight::kgToGrams($step->weightKg)
                    : null,
                'reps' => min(100, $step->reps),
                'has_setup_after' => $step->hasSetupAfter,
            ];
        }

        return $rows;
    }

    /**
     * @param  list<SyncDropsetData>  $dropsets
     * @return list<array<string, mixed>>
     */
    private function planDropsetSegments(int $setCount, array $dropsets): array
    {
        /** @var list<int> $seenIndexes */
        $seenIndexes = [];
        $rows = [];

        foreach ($dropsets as $dropset) {
            if ($dropset->setIndex < 0 || $dropset->setIndex >= $setCount) {
                throw new InvalidArgumentException(
                    "Dropset set index {$dropset->setIndex} is outside working set count {$setCount}."
                );
            }

            if (in_array($dropset->setIndex, $seenIndexes, true)) {
                throw new InvalidArgumentException(
                    "Duplicate dropset entry for set index {$dropset->setIndex}."
                );
            }

            $seenIndexes[] = $dropset->setIndex;

            $segments = array_values($dropset->segments->all());

            if (count($segments) < 2) {
                throw new InvalidArgumentException('A dropset requires at least two segments.');
            }

            foreach ($segments as $segmentIndex => $segment) {
                /** @var WeightKgSegmentData $segment */
                $rows[] = [
                    'set_index' => $dropset->setIndex,
                    'position' => $segmentIndex + 1,
                    'weight_g' => $segment->weightGrams(),
                ];
            }
        }

        return $rows;
    }

    /**
     * Write the planned block tree with one insert per table.
     *
     * @param  list<PlannedRoutineBlock>  $plans
     */
    private function persist(Routine $routine, array $plans): void
    {
        if ($plans === []) {
            return;
        }

        $now = now();

        $blockRows = [];

        foreach ($plans as $plan) {
            $blockRows[] = ['position' => $plan->position] + $plan->attributes + [
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        DB::table('routine_blocks')->insert($blockRows);

        $blockIds = $this->blockIdsByPosition($routine, array_column($blockRows, 'position'));

        $exerciseRows = [];
        $setGroupRows = [];

        foreach ($plans as $plan) {
            $blockId = $blockIds[$plan->position];

            foreach ($plan->exercises as $row) {
                $exerciseRows[] = ['routine_block_id' => $blockId] + $row + [
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach ($plan->setGroups as $group) {
                $setGroupRows[] = [
                    'routine_block_id' => $blockId,
                    'type' => $group->type,
                ] + $group->attributes + [
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }
        }

        if ($exerciseRows !== []) {
            DB::table('routine_block_exercises')->insert($exerciseRows);
        }

        DB::table('routine_set_groups')->insert($setGroupRows);

        $groupIds = $this->setGroupIdsByBlock($blockIds);

        $stepRows = [];
        $segmentRows = [];

        foreach ($plans as $plan) {
            $blockId = $blockIds[$plan->position];

            foreach ($plan->setGroups as $group) {
                $groupId = $groupIds[$blockId][$group->type];

                foreach ($group->steps as $row) {
                    $stepRows[] = ['routine_set_group_id' => $groupId] + $row + [
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                foreach ($group->segments as $row) {
                    $segmentRows[] = ['routine_set_group_id' => $groupId] + $row + [
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        if ($stepRows !== []) {
            DB::table('routine_warm_up_steps')->insert($stepRows);
        }

        if ($segmentRows !== []) {
            DB::table('routine_dropset_segments')->insert($segmentRows);
        }
    }

    /**
     * @param  list<int|string>  $positions
     * @return array<int, int>
     */
    private function blockIdsByPosition(Routine $routine, array $positions): array
    {
        $ids = [];

        $blocks = RoutineBlock::query()
            ->where('routine_id', $routine->id)
            ->whereIn('position', $positions)
            ->get(['id', 'position']);

        foreach ($blocks as $block) {
            $ids[(int) $block->position] = (int) $block->id;
        }

        return $ids;
    }

    /**
     * @param  array<int, int>  $blockIds
     * @return array<int, array<string, int>>
     */
    private function setGroupIdsByBlock(array $blockIds): array
    {
        $ids = [];

        $groups = RoutineSetGroup::query()
            ->whereIn('routine_block_id', array_values($blockIds))
            ->get(['id', 'routine_block_id', 'type']);

        foreach ($groups as $group) {
            $ids[(int) $group->routine_block_id][$group->type->value] = (int) $group->id;
        }

        return $ids;
    }
}
