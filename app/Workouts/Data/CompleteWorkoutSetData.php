<?php

namespace App\Workouts\Data;

use App\Shared\Data\WeightKgSegmentData;
use App\Shared\Support\Weight;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Min;
use Spatie\LaravelData\Attributes\Validation\Nullable;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class CompleteWorkoutSetData extends Data
{
    /**
     * @param  DataCollection<int, WeightKgSegmentData>|null  $segments
     */
    public function __construct(
        #[Nullable, Min(0), Max(100)]
        public readonly ?int $reps = null,

        #[Nullable, Min(0), Max(3600)]
        public readonly ?int $durationSeconds = null,

        #[Nullable, Min(0)]
        public readonly ?float $weightKg = null,

        #[Nullable, Max(64)]
        public readonly ?string $note = null,

        #[Nullable]
        #[DataCollectionOf(WeightKgSegmentData::class)]
        #[Min(2), Max(20)]
        public readonly ?DataCollection $segments = null,

        #[Nullable]
        public readonly ?PlateStackData $plateStack = null,

        public readonly bool $isSkipped = false,
    ) {}

    public function weightGrams(): ?int
    {
        if ($this->weightKg === null) {
            return null;
        }

        return Weight::kgToGrams($this->weightKg);
    }

    /**
     * @return list<int>|null
     */
    public function segmentWeightGrams(): ?array
    {
        if (! $this->segments instanceof DataCollection) {
            return null;
        }

        return WeightKgSegmentData::gramsList($this->segments);
    }
}
