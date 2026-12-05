<?php

namespace App\Routines\Support;

/**
 * One of a block's set groups (working or warm-up) plus the rows that hang off it.
 *
 * The writer builds these while validating the payload and only writes them once every
 * block has been planned, so the whole tree can go in as a handful of bulk inserts.
 */
final readonly class PlannedRoutineSetGroup
{
    /**
     * @param  array<string, mixed>  $attributes  set_count and rest_seconds
     * @param  list<array<string, mixed>>  $steps
     * @param  list<array<string, mixed>>  $segments
     */
    public function __construct(
        public string $type,
        public array $attributes,
        public array $steps = [],
        public array $segments = [],
    ) {}
}
