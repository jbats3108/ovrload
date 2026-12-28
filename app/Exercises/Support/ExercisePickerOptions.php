<?php

namespace App\Exercises\Support;

use App\Exercises\Models\Exercise;
use App\Exercises\Services\ExerciseProgressService;
use App\Routines\Data\Editor\RoutineEditorExerciseOptionData;
use App\Users\Models\User;
use Inertia\DeferProp;
use Inertia\Inertia;

final class ExercisePickerOptions
{
    public function __construct(
        private readonly ExerciseProgressService $progress,
    ) {}

    /**
     * @return DeferProp
     */
    public function deferFor(User $user, bool $withProgress = false): mixed
    {
        return Inertia::defer(fn (): array => $this->listFor($user, $withProgress));
    }

    /**
     * @return list<RoutineEditorExerciseOptionData>
     */
    public function listFor(User $user, bool $withProgress = false): array
    {
        $exercises = Exercise::query()
            ->with(['primaryMuscleGroup', 'secondaryMuscleGroup'])
            ->forUser($user)
            ->orderBy('name')
            ->get();

        $progress = [];

        if ($withProgress) {
            $exerciseIds = [];

            foreach ($exercises as $exercise) {
                $exerciseIds[] = $exercise->id;
            }

            $progress = $this->progress->forExercises($user, $exerciseIds);
        }

        return array_values($exercises
            ->map(fn (Exercise $exercise): RoutineEditorExerciseOptionData => new RoutineEditorExerciseOptionData(
                id: $exercise->id,
                name: $exercise->getName(),
                primaryMuscleGroup: $exercise->primaryMuscleGroup->getName(),
                isCustom: $exercise->isCustom(),
                equipment: $exercise->equipment?->value,
                lastWeightKg: $progress[$exercise->id]->weightKg ?? null,
                lastReps: $progress[$exercise->id]->reps ?? null,
                lastAchievedAt: $progress[$exercise->id]->achievedAt ?? null,
                lastRoutineName: $progress[$exercise->id]->routineName ?? null,
                viaExerciseName: $progress[$exercise->id]->viaExerciseName ?? null,
            ))
            ->all());
    }
}
