<?php

namespace App\Workouts\Services;

use App\Workouts\Exceptions\WorkoutServiceException;
use App\Workouts\Models\WorkoutSet;
use Carbon\Carbon;
use Carbon\CarbonInterface;

final readonly class WorkoutSetLogger
{
    /**
     * @param  list<int>|null  $segmentWeightGrams
     * @param  array{bar_g: int, per_side: list<array{denomination_g: int, count: int}>}|null  $plateStack
     * @param  bool  $deleteExistingSegments  Pass false only when the caller already cleared this set's
     *                                        segments: replacement segments reuse positions 1..n and
     *                                        `workout_set_segments` is unique per (set, position).
     *
     * @throws WorkoutServiceException
     */
    public function applyLoggedValues(
        WorkoutSet $set,
        ?int $reps = null,
        ?int $weightGrams = null,
        ?array $segmentWeightGrams = null,
        ?array $plateStack = null,
        ?CarbonInterface $completedAt = null,
        bool $deleteExistingSegments = true,
        ?int $durationSeconds = null,
        bool $isSkipped = false,
        ?string $note = null,
    ): void {
        // These land in unsigned columns, which Larastan types as `int<0, max>`. Callers
        // validate them with Spatie's `#[Min(0)]`, so re-narrow the local copies.
        $reps = $reps === null ? null : max(0, $reps);
        $weightGrams = $weightGrams === null ? null : max(0, $weightGrams);
        $durationSeconds = $durationSeconds === null ? null : max(0, $durationSeconds);

        if ($isSkipped) {
            $set->replaceSegments([], $deleteExistingSegments);
            $set->reps = null;
            $set->duration_seconds = null;
            $set->weight_g = null;
            $set->plate_stack = null;
            $set->note = null;
            $set->is_skipped = true;
            $set->completed_at = Carbon::instance($completedAt ?? now());

            return;
        }

        // A non-null segment list always logs as a dropset, so it needs at least two segments.
        if ($segmentWeightGrams !== null && count($segmentWeightGrams) < 2) {
            throw new WorkoutServiceException(WorkoutService::DROPSET_REQUIRES_SEGMENTS_ERROR);
        }

        $set->is_skipped = false;
        $set->note = self::normalizeNote($note);

        if ($segmentWeightGrams !== null) {
            $set->replaceSegments($segmentWeightGrams, $deleteExistingSegments);
            $set->reps = $reps;
            $set->duration_seconds = null;
            $set->weight_g = null;
            $set->plate_stack = null;
        } else {
            if ($weightGrams === null && $set->isDropset()) {
                throw new WorkoutServiceException(WorkoutService::PLANNED_DROPSET_REQUIRES_SEGMENTS_ERROR);
            }

            $set->replaceSegments([], $deleteExistingSegments);
            $set->reps = $durationSeconds !== null ? null : $reps;
            $set->duration_seconds = $durationSeconds;
            $set->weight_g = $weightGrams ?? 0;
            $set->plate_stack = $plateStack;
        }

        $set->completed_at = $completedAt instanceof CarbonInterface ? Carbon::instance($completedAt) : now();
    }

    private static function normalizeNote(?string $note): ?string
    {
        $normalized = trim((string) $note);

        return $normalized === '' ? null : $normalized;
    }
}
