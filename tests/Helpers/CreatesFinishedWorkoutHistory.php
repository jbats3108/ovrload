<?php

declare(strict_types=1);

namespace Tests\Helpers;

use App\Exercises\Models\Exercise;
use App\Routines\Models\Routine;
use App\Shared\Enums\SetGroupType;
use App\Users\Models\User;
use App\Workouts\Enums\WorkoutMode;
use App\Workouts\Enums\WorkoutStatus;
use App\Workouts\Models\Workout;
use App\Workouts\Models\WorkoutBlock;
use App\Workouts\Models\WorkoutBlockExercise;
use App\Workouts\Models\WorkoutSet;
use App\Workouts\Models\WorkoutSetGroup;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * Builds finished workout history directly so progress lookups can be tested
 * without playing a session.
 */
trait CreatesFinishedWorkoutHistory
{
    /**
     * @param  list<array{
     *     weight_g: int,
     *     reps?: int|null,
     *     completed?: bool,
     *     skipped?: bool,
     *     dropset?: bool
     * }>  $sets
     */
    protected function recordFinishedWorkout(
        User $user,
        Exercise $exercise,
        array $sets,
        ?CarbonInterface $finishedAt = null,
        WorkoutMode $mode = WorkoutMode::Standard,
        SetGroupType $groupType = SetGroupType::Working,
        int $achievementFloor = 1,
        bool $isAdHoc = false,
        ?string $routineName = null,
    ): Workout {
        $finishedAt ??= Carbon::now();

        $routine = Routine::factory()->withUser($user)->create(
            $routineName === null ? [] : ['name' => $routineName],
        );

        $workout = Workout::create([
            'user_id' => $user->id,
            'routine_id' => $routine->id,
            'mode' => $mode,
            'status' => WorkoutStatus::Finished,
            'started_at' => $finishedAt->copy()->subHour(),
            'finished_at' => $finishedAt,
        ]);

        $block = WorkoutBlock::create([
            'workout_id' => $workout->id,
            'position' => 1,
            'is_superset' => false,
            'is_ad_hoc' => $isAdHoc,
            'has_setup_after' => false,
        ]);

        $group = WorkoutSetGroup::create([
            'workout_block_id' => $block->id,
            'type' => $groupType,
            'set_count' => count($sets),
            'rest_seconds' => 120,
        ]);

        $blockExercise = WorkoutBlockExercise::create([
            'workout_block_id' => $block->id,
            'exercise_id' => $exercise->id,
            'position' => 1,
            'exercise_name' => $exercise->getName(),
            'working_weight_g' => $sets[0]['weight_g'] ?? 0,
            'prescribed_reps' => 6,
            'achievement_floor' => $achievementFloor,
        ]);

        foreach ($sets as $index => $set) {
            $completed = $set['completed'] ?? true;
            $skipped = $set['skipped'] ?? false;

            $workoutSet = WorkoutSet::create([
                'workout_set_group_id' => $group->id,
                'workout_block_exercise_id' => $blockExercise->id,
                'set_index' => $index,
                'reps' => array_key_exists('reps', $set) ? $set['reps'] : 5,
                'weight_g' => $set['weight_g'],
                'completed_at' => $completed && ! $skipped ? $finishedAt : null,
                'is_skipped' => $skipped,
            ]);

            if ($set['dropset'] ?? false) {
                $workoutSet->replaceSegments([$set['weight_g'], $set['weight_g'] - 10000]);
            }
        }

        return $workout;
    }
}
