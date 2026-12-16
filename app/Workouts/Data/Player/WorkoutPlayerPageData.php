<?php

namespace App\Workouts\Data\Player;

use App\Users\Enums\ProgressionStyle;
use App\Users\Enums\ProgressiveMidBlock;
use App\Users\Models\User;
use App\Users\Services\PlateProfileService;
use App\Workouts\Models\Workout;
use App\Workouts\Models\WorkoutBlock;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class WorkoutPlayerPageData extends Data
{
    /**
     * @param  DataCollection<int, WorkoutPlayerBlockData>  $blocks
     */
    public function __construct(
        public readonly string $id,
        public readonly string $routineName,
        public readonly string $mode,
        public readonly string $progressionStyle,
        public readonly string $progressiveMidBlock,
        public readonly string $status,
        public readonly string $weightUnit,
        #[DataCollectionOf(WorkoutPlayerBlockData::class)]
        public readonly DataCollection $blocks,
        public readonly ?string $startedAt = null,
        public readonly ?string $finishedAt = null,
    ) {}

    public static function fromWorkout(Workout $workout, User $user): self
    {
        $workout->loadMissing([
            'routine',
            'blocks.blockExercises',
            'blocks.blockExercises.exercise' => fn ($query) => $query
                ->withTrashed()
                ->with(['primaryMuscleGroup:id,slug', 'secondaryMuscleGroup:id,slug']),
            'blocks.setGroups.sets.segments',
            'blocks.setGroups.warmUpSteps',
        ]);

        $defaultBarWeightG = app(PlateProfileService::class)->defaultBarWeightG($user);

        return new self(
            id: $workout->ulid,
            routineName: $workout->routine->getName(),
            mode: $workout->mode->value,
            progressionStyle: ($workout->progression_style ?? ProgressionStyle::StraightSets)->value,
            progressiveMidBlock: ($workout->progressive_mid_block ?? ProgressiveMidBlock::Ask)->value,
            status: $workout->status->value,
            weightUnit: $user->weight_unit->value,
            blocks: WorkoutPlayerBlockData::collect(
                $workout->blocks->map(fn (WorkoutBlock $block): WorkoutPlayerBlockData => WorkoutPlayerBlockData::fromBlock($block, $defaultBarWeightG)),
                DataCollection::class,
            ),
            // The .fit export needs a closed window; historical workouts set both to the same instant.
            startedAt: $workout->started_at?->toIso8601String(),
            finishedAt: $workout->finished_at?->toIso8601String(),
        );
    }
}
