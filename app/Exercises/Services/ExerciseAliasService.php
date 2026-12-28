<?php

namespace App\Exercises\Services;

use App\Exercises\Data\ExerciseAliasData;
use App\Exercises\Data\StoreExerciseAliasData;
use App\Exercises\Exceptions\ExerciseAliasException;
use App\Exercises\Models\Exercise;
use App\Exercises\Models\ExerciseAlias;
use App\Exercises\Support\ExerciseAliasMap;
use App\Users\Models\User;
use Illuminate\Support\Collection;

/**
 * Per-user "share progress with" links between exercises.
 *
 * Links are display-only: they widen which logged history a picker hint may draw on.
 * They never rewrite routine weights, workout snapshots, or progression.
 */
final class ExerciseAliasService
{
    public const string SAME_EXERCISE_ERROR = 'Choose two different exercises.';

    public const string UNKNOWN_EXERCISE_ERROR = 'That exercise is not available.';

    public const string DUPLICATE_SOURCE_ERROR = 'That exercise already shares progress with another.';

    public const string CYCLE_ERROR = 'Those two exercises would share progress with each other.';

    /**
     * @return Collection<int, ExerciseAlias>
     */
    public function forUser(User $user): Collection
    {
        return ExerciseAlias::query()
            ->where('user_id', $user->id)
            ->with(['sourceExercise', 'targetExercise'])
            ->get();
    }

    /**
     * @return list<ExerciseAliasData>
     */
    public function payloadFor(User $user): array
    {
        return array_values($this->forUser($user)
            ->sortBy(fn (ExerciseAlias $alias): string => $alias->sourceExercise->getName())
            ->map(fn (ExerciseAlias $alias): ExerciseAliasData => ExerciseAliasData::fromAlias($alias))
            ->values()
            ->all());
    }

    /**
     * @throws ExerciseAliasException
     */
    public function create(User $user, StoreExerciseAliasData $data): ExerciseAlias
    {
        $source = $this->resolveExercise($user, $data->sourceExerciseId);
        $target = $this->resolveExercise($user, $data->targetExerciseId);

        if ($source->id === $target->id) {
            throw new ExerciseAliasException(self::SAME_EXERCISE_ERROR);
        }

        $edges = $this->edgesFor($user);

        if (isset($edges[$source->id])) {
            throw new ExerciseAliasException(self::DUPLICATE_SOURCE_ERROR);
        }

        $this->assertNoCycle($source->id, $target->id, $edges);

        return ExerciseAlias::create([
            'user_id' => $user->id,
            'source_exercise_id' => $source->id,
            'target_exercise_id' => $target->id,
        ]);
    }

    /**
     * @throws ExerciseAliasException
     */
    public function delete(User $user, ExerciseAlias $alias): void
    {
        $this->assertOwnedBy($user, $alias);

        $alias->delete();
    }

    public function mapFor(User $user): ExerciseAliasMap
    {
        return ExerciseAliasMap::fromEdges($this->edgesFor($user));
    }

    /**
     * @return array<int, int> source exercise id => target exercise id
     */
    public function edgesFor(User $user): array
    {
        $edges = [];

        foreach (ExerciseAlias::query()->where('user_id', $user->id)->get(['source_exercise_id', 'target_exercise_id']) as $alias) {
            $edges[$alias->source_exercise_id] = $alias->target_exercise_id;
        }

        return $edges;
    }

    /**
     * @throws ExerciseAliasException
     */
    public function assertOwnedBy(User $user, ExerciseAlias $alias): void
    {
        if ($alias->user_id !== $user->id) {
            throw new ExerciseAliasException(self::UNKNOWN_EXERCISE_ERROR);
        }
    }

    /**
     * @throws ExerciseAliasException
     */
    private function resolveExercise(User $user, int $exerciseId): Exercise
    {
        $exercise = Exercise::query()->forUser($user)->whereKey($exerciseId)->first();

        if (! $exercise instanceof Exercise) {
            throw new ExerciseAliasException(self::UNKNOWN_EXERCISE_ERROR);
        }

        return $exercise;
    }

    /**
     * Reject a link that would make two exercises count toward each other,
     * directly or through a chain.
     *
     * @param  array<int, int>  $edges
     *
     * @throws ExerciseAliasException
     */
    private function assertNoCycle(int $sourceId, int $targetId, array $edges): void
    {
        $cursor = $targetId;
        $visited = [];

        while (true) {
            if ($cursor === $sourceId) {
                throw new ExerciseAliasException(self::CYCLE_ERROR);
            }

            if (isset($visited[$cursor]) || ! isset($edges[$cursor])) {
                return;
            }

            $visited[$cursor] = true;
            $cursor = $edges[$cursor];
        }
    }
}
