<?php

namespace App\Routines\Data\Summary;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class RoutineSummaryWarmUpData extends Data
{
    /**
     * @param  DataCollection<int, RoutineSummaryWarmUpStepData>  $steps
     */
    public function __construct(
        public readonly int $setCount,
        public readonly int $restSeconds,
        #[DataCollectionOf(RoutineSummaryWarmUpStepData::class)]
        public readonly DataCollection $steps,
    ) {}
}
