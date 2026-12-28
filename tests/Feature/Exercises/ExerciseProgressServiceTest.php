<?php

namespace Tests\Feature\Exercises;

use App\Exercises\Data\ExerciseProgressData;
use App\Exercises\Data\StoreExerciseAliasData;
use App\Exercises\Models\Exercise;
use App\Exercises\Services\ExerciseAliasService;
use App\Exercises\Services\ExerciseProgressService;
use App\Shared\Enums\SetGroupType;
use App\Users\Models\User;
use App\Workouts\Enums\WorkoutMode;
use App\Workouts\Enums\WorkoutStatus;
use App\Workouts\Models\Workout;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\Helpers\CreatesFinishedWorkoutHistory;
use Tests\TestCase;

class ExerciseProgressServiceTest extends TestCase
{
    use CreatesFinishedWorkoutHistory;
    use RefreshDatabase;

    private ExerciseProgressService $service;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(ExerciseProgressService::class);
        $this->user = User::factory()->create();
    }

    #[Test]
    public function it_reports_the_top_set_from_the_latest_standard_workout(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [['weight_g' => 100000, 'reps' => 5]], Carbon::parse('2026-01-05 18:00:00'));
        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5]], Carbon::parse('2026-01-12 18:00:00'), routineName: 'Barbell Strength');

        $progress = $this->progressFor($squat);

        $this->assertNotNull($progress);
        $this->assertSame(140.0, $progress->weightKg);
        $this->assertSame(5, $progress->reps);
        $this->assertSame('Barbell Strength', $progress->routineName);
        $this->assertSame('2026-01-12T18:00:00+00:00', $progress->achievedAt);
        $this->assertNull($progress->viaExerciseName);
    }

    #[Test]
    public function it_prefers_the_newest_workout_over_a_heavier_older_one(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [['weight_g' => 150000, 'reps' => 3]], Carbon::parse('2026-01-05 18:00:00'));
        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5]], Carbon::parse('2026-01-12 18:00:00'));

        $progress = $this->progressFor($squat);

        $this->assertNotNull($progress);
        $this->assertSame(140.0, $progress->weightKg);
        $this->assertSame(5, $progress->reps);
    }

    #[Test]
    public function it_uses_the_heaviest_achieved_set_within_the_workout(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [
            ['weight_g' => 100000, 'reps' => 5],
            ['weight_g' => 140000, 'reps' => 3],
            ['weight_g' => 120000, 'reps' => 6],
        ]);

        $progress = $this->progressFor($squat);

        $this->assertNotNull($progress);
        $this->assertSame(140.0, $progress->weightKg);
        $this->assertSame(3, $progress->reps);
    }

    #[Test]
    public function it_ignores_sets_below_the_achievement_floor(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [
            ['weight_g' => 140000, 'reps' => 3],
            ['weight_g' => 100000, 'reps' => 5],
        ], achievementFloor: 5);

        $progress = $this->progressFor($squat);

        $this->assertNotNull($progress);
        $this->assertSame(100.0, $progress->weightKg);
        $this->assertSame(5, $progress->reps);
    }

    #[Test]
    public function it_batches_a_lookup_across_exercises(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $bench = $this->sharedExercise('Barbell Bench Press', 'barbell-bench-press');

        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5]]);
        $this->finishedWorkout($bench, [['weight_g' => 90000, 'reps' => 5]]);

        $progress = $this->service->forExercises($this->user, [$squat->id, $bench->id, 987654]);

        $this->assertCount(2, $progress);
        $this->assertSame(140.0, $progress[$squat->id]->weightKg);
        $this->assertSame(90.0, $progress[$bench->id]->weightKg);
    }

    #[Test]
    public function it_returns_nothing_without_history(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->assertSame([], $this->service->forExercises($this->user, [$squat->id]));
    }

    #[Test]
    public function it_returns_nothing_for_an_empty_request(): void
    {
        $this->assertSame([], $this->service->forExercises($this->user, []));
    }

    #[Test]
    public function it_ignores_deload_workouts(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5]], Carbon::parse('2026-01-05 18:00:00'));
        $this->finishedWorkout($squat, [['weight_g' => 70000, 'reps' => 5]], Carbon::parse('2026-01-12 18:00:00'), mode: WorkoutMode::Deload);

        $progress = $this->progressFor($squat);

        $this->assertNotNull($progress);
        $this->assertSame(140.0, $progress->weightKg);
    }

    #[Test]
    public function it_ignores_unfinished_workouts(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5]], Carbon::parse('2026-01-05 18:00:00'));
        $inProgress = $this->finishedWorkout($squat, [['weight_g' => 160000, 'reps' => 5]], Carbon::parse('2026-01-12 18:00:00'));
        $inProgress->update(['status' => WorkoutStatus::InProgress]);

        $progress = $this->progressFor($squat);

        $this->assertNotNull($progress);
        $this->assertSame(140.0, $progress->weightKg);
    }

    #[Test]
    public function it_ignores_discarded_workouts(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5]], Carbon::parse('2026-01-05 18:00:00'));
        $discarded = $this->finishedWorkout($squat, [['weight_g' => 160000, 'reps' => 5]], Carbon::parse('2026-01-12 18:00:00'));
        $discarded->update(['status' => WorkoutStatus::Discarded]);

        $this->assertSame(140.0, $this->progressFor($squat)?->weightKg);
    }

    #[Test]
    public function it_ignores_deleted_workouts(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5]], Carbon::parse('2026-01-05 18:00:00'));
        $removed = $this->finishedWorkout($squat, [['weight_g' => 160000, 'reps' => 5]], Carbon::parse('2026-01-12 18:00:00'));
        $removed->delete();

        $this->assertSame(140.0, $this->progressFor($squat)?->weightKg);
    }

    #[Test]
    public function it_ignores_warm_up_sets(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [['weight_g' => 100000, 'reps' => 5]], Carbon::parse('2026-01-05 18:00:00'));
        $this->recordFinishedWorkout(
            $this->user,
            $squat,
            [['weight_g' => 120000, 'reps' => 5]],
            Carbon::parse('2026-01-12 18:00:00'),
            groupType: SetGroupType::WarmUp,
        );

        $this->assertSame(100.0, $this->progressFor($squat)?->weightKg);
    }

    #[Test]
    public function it_ignores_dropsets(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5, 'dropset' => true]]);

        $this->assertSame([], $this->service->forExercises($this->user, [$squat->id]));
    }

    #[Test]
    public function it_ignores_timed_sets(): void
    {
        $plank = $this->sharedExercise('Plank', 'plank');

        $this->finishedWorkout($plank, [['weight_g' => 20000, 'reps' => null]]);

        $this->assertSame([], $this->service->forExercises($this->user, [$plank->id]));
    }

    #[Test]
    public function it_ignores_skipped_sets(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5, 'skipped' => true]]);

        $this->assertSame([], $this->service->forExercises($this->user, [$squat->id]));
    }

    #[Test]
    public function it_ignores_incomplete_sets(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5, 'completed' => false]]);

        $this->assertSame([], $this->service->forExercises($this->user, [$squat->id]));
    }

    #[Test]
    public function it_includes_ad_hoc_blocks(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->recordFinishedWorkout(
            $this->user,
            $squat,
            [['weight_g' => 145000, 'reps' => 5]],
            isAdHoc: true,
        );

        $this->assertSame(145.0, $this->progressFor($squat)?->weightKg);
    }

    #[Test]
    public function it_ignores_another_users_history(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $otherUser = User::factory()->create();
        $this->recordFinishedWorkout($otherUser, $squat, [['weight_g' => 200000, 'reps' => 5]]);

        $this->assertSame([], $this->service->forExercises($this->user, [$squat->id]));
    }

    #[Test]
    public function it_draws_on_a_linked_source_exercise(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');

        $this->link($squat, $backSquat);
        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5]], routineName: 'Leg Day');

        $progress = $this->progressFor($backSquat);

        $this->assertNotNull($progress);
        $this->assertSame(140.0, $progress->weightKg);
        $this->assertSame('Leg Day', $progress->routineName);
        $this->assertSame('Barbell Squat', $progress->viaExerciseName);
    }

    #[Test]
    public function it_prefers_the_targets_own_newer_history_over_a_linked_source(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');

        $this->link($squat, $backSquat);
        $this->finishedWorkout($squat, [['weight_g' => 160000, 'reps' => 3]], Carbon::parse('2026-01-05 18:00:00'));
        $this->finishedWorkout($backSquat, [['weight_g' => 140000, 'reps' => 5]], Carbon::parse('2026-01-12 18:00:00'));

        $progress = $this->progressFor($backSquat);

        $this->assertNotNull($progress);
        $this->assertSame(140.0, $progress->weightKg);
        $this->assertNull($progress->viaExerciseName);
    }

    #[Test]
    public function it_does_not_leak_a_targets_history_back_to_its_source(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');

        $this->link($squat, $backSquat);
        $this->finishedWorkout($backSquat, [['weight_g' => 140000, 'reps' => 5]]);

        $this->assertSame([], $this->service->forExercises($this->user, [$squat->id]));
    }

    #[Test]
    public function it_draws_on_a_chain_of_linked_exercises(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');
        $hackSquat = $this->sharedExercise('Hack Squat', 'hack-squat');

        $this->link($squat, $backSquat);
        $this->link($backSquat, $hackSquat);
        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5]]);

        $progress = $this->progressFor($hackSquat);

        $this->assertNotNull($progress);
        $this->assertSame(140.0, $progress->weightKg);
        $this->assertSame('Barbell Squat', $progress->viaExerciseName);
    }

    #[Test]
    public function it_ignores_a_link_owned_by_another_user(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');

        $otherUser = User::factory()->create();
        $this->link($squat, $backSquat, $otherUser);
        $this->finishedWorkout($squat, [['weight_g' => 140000, 'reps' => 5]]);

        $this->assertSame([], $this->service->forExercises($this->user, [$backSquat->id]));
    }

    private function progressFor(Exercise $exercise): ?ExerciseProgressData
    {
        return $this->service->forExercises($this->user, [$exercise->id])[$exercise->id] ?? null;
    }

    private function link(Exercise $source, Exercise $target, ?User $user = null): void
    {
        app(ExerciseAliasService::class)->create($user ?? $this->user, new StoreExerciseAliasData(
            sourceExerciseId: $source->id,
            targetExerciseId: $target->id,
        ));
    }

    private function sharedExercise(string $name, string $slug): Exercise
    {
        return Exercise::factory()->shared()->create([
            'name' => $name,
            'slug' => $slug,
        ]);
    }

    /**
     * @param  list<array{weight_g: int, reps?: int|null, completed?: bool, skipped?: bool, dropset?: bool}>  $sets
     */
    private function finishedWorkout(
        Exercise $exercise,
        array $sets,
        ?Carbon $finishedAt = null,
        WorkoutMode $mode = WorkoutMode::Standard,
        int $achievementFloor = 1,
        ?string $routineName = null,
    ): Workout {
        return $this->recordFinishedWorkout(
            $this->user,
            $exercise,
            $sets,
            finishedAt: $finishedAt,
            mode: $mode,
            achievementFloor: $achievementFloor,
            routineName: $routineName,
        );
    }
}
