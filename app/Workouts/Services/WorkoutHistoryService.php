<?php

namespace App\Workouts\Services;

use App\Shared\Enums\SetGroupType;
use App\Workouts\Data\History\UpdateHistoryWorkingSetData;
use App\Workouts\Data\History\UpdateWorkoutHistoryData;
use App\Workouts\Data\Progression\ProgressionSessionData;
use App\Workouts\Enums\WorkoutStatus;
use App\Workouts\Exceptions\WorkoutServiceException;
use App\Workouts\Models\Workout;
use App\Workouts\Models\WorkoutSet;
use Illuminate\Support\Facades\DB;
use Spatie\LaravelData\DataCollection;

final readonly class WorkoutHistoryService
{
    public const string WORKOUT_NOT_FINISHED_ERROR = 'Only finished workouts can be edited in history';

    public const string WARM_UP_SETS_READ_ONLY_ERROR = 'Warm-up sets cannot be edited in history';

    public const string DUPLICATE_SET_IDS_ERROR = 'Each set can only appear once in a history save';

    public function __construct(
        private WorkoutProgressionService $progressionService,
        private WorkoutSetLogger $setLogger,
    ) {}

    /**
     * @throws WorkoutServiceException
     */
    public function updateWorkingSets(Workout $workout, UpdateWorkoutHistoryData $data): ?ProgressionSessionData
    {
        if ($workout->status !== WorkoutStatus::Finished) {
            throw new WorkoutServiceException(self::WORKOUT_NOT_FINISHED_ERROR);
        }

        $setIds = $data->sets->toCollection()->map(fn (UpdateHistoryWorkingSetData $set): int => $set->id)->all();

        if (count($setIds) !== count(array_unique($setIds))) {
            throw new WorkoutServiceException(self::DUPLICATE_SET_IDS_ERROR);
        }

        /** @var list<UpdateHistoryWorkingSetData> $updates */
        $updates = $data->sets->all();

        DB::transaction(function () use ($workout, $setIds, $updates): void {
            $setsById = WorkoutSet::query()
                ->whereIn('id', $setIds)
                ->with(['segments', 'setGroup.block'])
                ->get()
                ->keyBy('id');

            foreach ($updates as $update) {
                $set = $setsById->get($update->id);
                abort_unless($set instanceof WorkoutSet, 404);
                $set->assertBelongsToWorkout($workout);
                $this->applyWorkingSetUpdate($set, $update);
            }
        });

        if (! $workout->isEligibleForProgressionReEval()) {
            return null;
        }

        // Editing a finished workout can re-offer bumps (e.g. reps raised to Target
        // after a sub-target finish). Only suppress new bumps while an unconsumed
        // finish proposal is pending, so carry-forward cannot overwrite it.
        $session = $this->progressionService->reEvaluateProgression(
            $workout,
            collectNewBumps: ! $this->progressionService->hasProgressionSession($workout),
        );

        if ($session->hasActions()) {
            $this->progressionService->storeProgressionSession($workout, $session);
        }

        return $session->hasActions() ? $session : null;
    }

    /**
     * @throws WorkoutServiceException
     */
    private function applyWorkingSetUpdate(WorkoutSet $set, UpdateHistoryWorkingSetData $data): void
    {
        $set->loadMissing('segments', 'setGroup');

        if ($set->setGroup->type !== SetGroupType::Working) {
            throw new WorkoutServiceException(self::WARM_UP_SETS_READ_ONLY_ERROR);
        }

        if ($data->isSkipped) {
            $this->setLogger->applyLoggedValues(
                $set,
                reps: null,
                durationSeconds: null,
                isSkipped: true,
                note: null,
            );
        } elseif ($data->segments instanceof DataCollection) {
            $this->setLogger->applyLoggedValues(
                $set,
                reps: $data->reps,
                segmentWeightGrams: $data->segmentWeightGrams(),
                durationSeconds: $data->durationSeconds,
                isSkipped: false,
                note: $data->note,
            );
        } elseif ($set->isDropset()) {
            // Unsigned columns: `reps`/`duration_seconds` are `int<0, max>` for Larastan.
            $set->reps = $data->reps === null ? null : max(0, $data->reps);
            $set->duration_seconds = $data->durationSeconds === null ? null : max(0, $data->durationSeconds);
            $set->is_skipped = false;
            $set->note = self::normalizeNote($data->note);
        } else {
            $this->setLogger->applyLoggedValues(
                $set,
                reps: $data->reps,
                weightGrams: $data->weightGrams() ?? 0,
                plateStack: null,
                durationSeconds: $data->durationSeconds,
                isSkipped: false,
                note: $data->note,
            );
        }

        $set->completed_at ??= now();

        $set->save();
    }

    private static function normalizeNote(?string $note): ?string
    {
        $normalized = trim((string) $note);

        return $normalized === '' ? null : $normalized;
    }
}
