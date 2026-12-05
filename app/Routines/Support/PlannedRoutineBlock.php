<?php

namespace App\Routines\Support;

/**
 * A routine block's rows, built and validated before any of them are written.
 */
final readonly class PlannedRoutineBlock
{
    /**
     * @param  array<string, mixed>  $attributes
     * @param  list<array<string, mixed>>  $exercises
     * @param  list<PlannedRoutineSetGroup>  $setGroups
     */
    public function __construct(
        public int $position,
        public array $attributes,
        public array $exercises,
        public array $setGroups,
    ) {}
}
