<?php

namespace App\Routines\Data\Summary;

use App\Shared\Data\WeightKgSegmentData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class RoutineSummaryDropsetData extends Data
{
    /**
     * @param  DataCollection<int, WeightKgSegmentData>  $segments
     */
    public function __construct(
        public readonly int $setIndex,
        #[DataCollectionOf(WeightKgSegmentData::class)]
        public readonly DataCollection $segments,
    ) {}
}
