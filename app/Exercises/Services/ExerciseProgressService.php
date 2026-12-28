<?php

namespace App\Exercises\Services;

use App\Exercises\Data\ExerciseProgressData;
use App\Shared\Enums\SetGroupType;
use App\Shared\Support\Weight;
use App\Users\Models\User;
use App\Workouts\Enums\WorkoutMode;
use App\Workouts\Enums\WorkoutStatus;
use App\Workouts\Models\Workout;
use App\Workouts\Models\WorkoutBlockExercise;
use App\Workouts\Models\WorkoutSet;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * "What did I actually lift last time?" for an exercise, across every routine.
 *
 * Read-only: nothing here changes a routine working weight, a workout snapshot, or progression.
 *
 * @phpstan-type ProgressRow array{
 *     sort_at: int,
 *     workout_id: int,
 *     weight_g: int,
 *     reps: int,
 *     achieved_at: string,
 *     routine_name: string,
 *     exercise_name: string
 * }
 */
final readonly class ExerciseProgressService
{
    public function __construct(
        private ExerciseAliasService $aliases,
    ) {}

    /**
     * Latest achieved top set per requested exercise, keyed by that exercise's id.
     * A missing key means there is no usable history.
     *
     * @param  list<int>  $exerciseIds
     * @return array<int, ExerciseProgressData>
     */
    public function forExercises(User $user, array $exerciseIds): array
    {
        $targetIds = array_values(array_unique(array_filter($exerciseIds, static fn (int $id): bool => $id > 0)));

        if ($targetIds === []) {
            return [];
        }

        $aliasMap = $this->aliases->mapFor($user);

        $sourcesByTarget = [];
        $scanIds = [];

        foreach ($targetIds as $targetId) {
            $sources = $aliasMap->contributingSourcesFor($targetId);
            $sourcesByTarget[$targetId] = $sources;
            $scanIds = array_merge($scanIds, [$targetId], $sources);
        }

        $rows = $this->latestAchievedSets($user, array_values(array_unique($scanIds)));

        $progress = [];

        foreach ($targetIds as $targetId) {
            $candidates = [];

            foreach ([$targetId, ...$sourcesByTarget[$targetId]] as $sourceId) {
                if (isset($rows[$sourceId])) {
                    $candidates[$sourceId] = $rows[$sourceId];
                }
            }

            $bestSourceId = null;

            foreach ($candidates as $sourceId => $row) {
                if ($bestSourceId === null || $this->isMoreRecent($row, $candidates[$bestSourceId])) {
                    $bestSourceId = $sourceId;
                }
            }

            if ($bestSourceId === null) {
                continue;
            }

            $row = $candidates[$bestSourceId];

            $progress[$targetId] = new ExerciseProgressData(
                weightKg: Weight::gramsToKg($row['weight_g']),
                reps: $row['reps'],
                achievedAt: $row['achieved_at'],
                routineName: $row['routine_name'],
                viaExerciseName: $bestSourceId === $targetId ? null : $row['exercise_name'],
            );
        }

        return $progress;
    }

    /**
     * Heaviest achieved working set per exercise, from the newest qualifying workout only.
     *
     * @param  list<int>  $exerciseIds
     * @return array<int, ProgressRow>
     */
    private function latestAchievedSets(User $user, array $exerciseIds): array
    {
        $workouts = Workout::query()
            ->where('user_id', $user->id)
            ->where('status', WorkoutStatus::Finished)
            ->where('mode', '!=', WorkoutMode::Deload)
            ->whereHas('blocks.blockExercises', fn (Builder $query): Builder => $query->whereIn('exercise_id', $exerciseIds))
            ->with([
                'routine:id,name',
                'blocks.blockExercises' => fn ($query) => $query->whereIn('exercise_id', $exerciseIds),
                'blocks.blockExercises.sets.setGroup',
                'blocks.blockExercises.sets.segments',
            ])
            ->orderByDesc('finished_at')
            ->orderByDesc('id')
            ->get();

        $rows = [];

        foreach ($workouts as $workout) {
            $finishedAt = $workout->finished_at ?? $workout->created_at;
            $routineName = $workout->routine?->getName() ?? 'Workout';

            foreach ($workout->blocks as $block) {
                foreach ($block->blockExercises as $blockExercise) {
                    $achieved = $this->topAchievedSet($blockExercise);

                    if (! $achieved instanceof WorkoutSet) {
                        continue;
                    }

                    $exerciseId = $blockExercise->exercise_id;
                    $current = $rows[$exerciseId] ?? null;

                    // Workouts arrive newest-first, so an older workout never displaces a newer one.
                    if ($current !== null && $current['workout_id'] !== $workout->id) {
                        continue;
                    }

                    if ($current !== null && $achieved->weight_g <= $current['weight_g']) {
                        continue;
                    }

                    $rows[$exerciseId] = [
                        'sort_at' => $finishedAt?->getTimestamp() ?? 0,
                        'workout_id' => $workout->id,
                        'weight_g' => (int) $achieved->weight_g,
                        'reps' => (int) $achieved->reps,
                        'achieved_at' => $finishedAt?->toIso8601String() ?? '',
                        'routine_name' => $routineName,
                        'exercise_name' => $blockExercise->exercise_name,
                    ];
                }
            }
        }

        return $rows;
    }

    private function topAchievedSet(WorkoutBlockExercise $blockExercise): ?WorkoutSet
    {
        $floor = $blockExercise->achievement_floor ?? 1;

        $achieved = $this->completedWorkingSets($blockExercise)
            ->filter(fn (WorkoutSet $set): bool => $set->reps !== null && $set->reps >= $floor)
            ->sortBy([
                ['weight_g', 'desc'],
                ['set_index', 'asc'],
                ['id', 'asc'],
            ])
            ->first();

        return $achieved instanceof WorkoutSet ? $achieved : null;
    }

    /**
     * Completed, rep-based working sets — warm-ups, dropsets, timed sets and skips excluded.
     *
     * @return Collection<int, WorkoutSet>
     */
    private function completedWorkingSets(WorkoutBlockExercise $blockExercise): Collection
    {
        return $blockExercise->sets
            ->filter(fn (WorkoutSet $set): bool => $set->completed_at !== null
                && $set->setGroup !== null
                && $set->setGroup->type === SetGroupType::Working
                && $set->reps !== null
                && $set->weight_g !== null
                && ! $set->isDropset())
            ->values();
    }

    /**
     * @param  ProgressRow  $candidate
     * @param  ProgressRow  $current
     */
    private function isMoreRecent(array $candidate, array $current): bool
    {
        if ($candidate['sort_at'] !== $current['sort_at']) {
            return $candidate['sort_at'] > $current['sort_at'];
        }

        if ($candidate['workout_id'] !== $current['workout_id']) {
            return $candidate['workout_id'] > $current['workout_id'];
        }

        return $candidate['weight_g'] > $current['weight_g'];
    }
}
