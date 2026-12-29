<?php

namespace App\Exercises\Support;

use App\Exercises\Models\ExerciseAlias;
use Illuminate\Support\Collection;

/**
 * Immutable view of a user's alias edges, with cycle-safe walks.
 *
 * @phpstan-type AliasEdges array<int, int>
 */
final readonly class ExerciseAliasMap
{
    /**
     * @param  AliasEdges  $edges  source exercise id => target exercise id
     */
    private function __construct(private array $edges) {}

    /**
     * @param  Collection<int, ExerciseAlias>  $aliases
     */
    public static function fromAliases(Collection $aliases): self
    {
        $edges = [];

        foreach ($aliases as $alias) {
            $edges[$alias->source_exercise_id] = $alias->target_exercise_id;
        }

        return new self($edges);
    }

    /**
     * @param  AliasEdges  $edges
     */
    public static function fromEdges(array $edges): self
    {
        return new self($edges);
    }

    /**
     * @return AliasEdges
     */
    public function edges(): array
    {
        return $this->edges;
    }

    /**
     * Every exercise whose logged history should count toward this exercise, transitively.
     * Excludes the exercise itself. Cycle-safe.
     *
     * @return list<int>
     */
    public function contributingSourcesFor(int $exerciseId): array
    {
        $sourcesByTarget = $this->sourcesByTarget();

        $sources = [];
        $visited = [$exerciseId => true];
        $queue = [$exerciseId];

        while ($queue !== []) {
            $current = array_pop($queue);

            foreach ($sourcesByTarget[$current] ?? [] as $source) {
                if (isset($visited[$source])) {
                    continue;
                }

                $visited[$source] = true;
                $sources[] = $source;
                $queue[] = $source;
            }
        }

        return $sources;
    }

    /**
     * @return array<int, list<int>>
     */
    private function sourcesByTarget(): array
    {
        $sourcesByTarget = [];

        foreach ($this->edges as $source => $target) {
            $sourcesByTarget[$target][] = $source;
        }

        return $sourcesByTarget;
    }
}
