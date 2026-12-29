<?php

namespace App\Exercises\Data;

use App\Exercises\Models\Exercise;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\Different;
use Spatie\LaravelData\Attributes\Validation\Exists;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class StoreExerciseAliasData extends Data
{
    public function __construct(
        #[Exists(Exercise::class, 'id')]
        public readonly int $sourceExerciseId,

        #[Exists(Exercise::class, 'id')]
        #[Different('sourceExerciseId')]
        public readonly int $targetExerciseId,
    ) {}
}
