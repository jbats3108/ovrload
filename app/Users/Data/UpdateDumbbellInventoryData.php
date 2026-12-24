<?php

namespace App\Users\Data;

use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\DataCollection;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class UpdateDumbbellInventoryData extends Data
{
    /**
     * An empty rack is a valid state, so the key may be omitted entirely rather than sent
     * as `[]` (an inferred `required` rejects an empty array) — see ADR-0001.
     *
     * @param  DataCollection<int, SyncDumbbellWeightData>|null  $weights
     */
    public function __construct(
        #[DataCollectionOf(SyncDumbbellWeightData::class)]
        #[Max(100)]
        public readonly ?DataCollection $weights = null,
    ) {}

    /**
     * Ascending, de-duplicated grams ready for persistence.
     *
     * @return list<int>
     */
    public function sortedWeightsGrams(): array
    {
        $grams = $this->weightsGrams();

        sort($grams);

        return array_values(array_unique($grams));
    }

    public function hasDuplicateWeights(): bool
    {
        $grams = $this->weightsGrams();

        return count($grams) !== count(array_unique($grams));
    }

    /**
     * @return list<int>
     */
    private function weightsGrams(): array
    {
        if (! $this->weights instanceof DataCollection) {
            return [];
        }

        return array_values(array_map(
            static fn (SyncDumbbellWeightData $weight): int => $weight->weightG,
            array_values($this->weights->all()),
        ));
    }
}
