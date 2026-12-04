<?php

namespace App\Routines\Data\Summary;

use App\Routines\Models\Routine;
use App\Users\Enums\ProgressionStyle;
use App\Users\Enums\ProgressiveMidBlock;
use App\Users\Models\User;
use App\Users\Services\PlateProfileService;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class RoutineSummaryPageData extends Data
{
    /**
     * @param  DataCollection<int, RoutineSummaryBlockData>  $blocks
     */
    public function __construct(
        public readonly int $id,
        public readonly string $slug,
        public readonly string $name,
        public readonly string $weightUnit,
        public readonly string $progressionStyle,
        public readonly string $progressiveMidBlock,
        public readonly int $deloadEveryN,
        public readonly ?string $defaultExerciseProfileName,
        public readonly string $updatedAt,
        #[DataCollectionOf(RoutineSummaryBlockData::class)]
        public readonly DataCollection $blocks,
    ) {}

    public static function fromRoutine(Routine $routine, User $user): self
    {
        $routine->loadMissing([
            ...Routine::EDITOR_STRUCTURE_WITH_DELOAD,
            'defaultExerciseProfile',
        ]);

        $defaultBarWeightG = app(PlateProfileService::class)->defaultBarWeightG($user);

        $blocks = [];
        foreach ($routine->blocks as $block) {
            $blocks[] = RoutineSummaryBlockData::fromBlock($block, $defaultBarWeightG);
        }

        return new self(
            id: $routine->id,
            slug: $routine->getSlug(),
            name: $routine->getName(),
            weightUnit: $user->weight_unit->value,
            progressionStyle: ($routine->progression_style ?? ProgressionStyle::StraightSets)->value,
            progressiveMidBlock: ($routine->progressive_mid_block ?? ProgressiveMidBlock::Ask)->value,
            deloadEveryN: (int) ($routine->deload_every_n ?? 0),
            defaultExerciseProfileName: $routine->defaultExerciseProfile?->displayName(),
            updatedAt: $routine->updated_at?->toIso8601String() ?? now()->toIso8601String(),
            blocks: RoutineSummaryBlockData::collect($blocks, DataCollection::class),
        );
    }
}
