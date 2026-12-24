<?php

namespace Tests\Feature\Workouts\Http\Controllers;

use App\ExerciseProfiles\Models\ExerciseProfile;
use App\Exercises\Models\Exercise;
use App\Routines\Models\Routine;
use App\Routines\Models\RoutineBlock;
use App\Routines\Models\RoutineBlockExercise;
use App\Routines\Models\RoutineDropsetSegment;
use App\Routines\Models\RoutineSetGroup;
use App\Routines\Models\RoutineWarmUpStep;
use App\Shared\Enums\BlockType;
use App\Shared\Enums\PrescriptionMode;
use App\Shared\Enums\SetGroupType;
use App\Shared\Enums\WarmUpWeightMode;
use App\Workouts\Enums\WorkoutStatus;
use App\Workouts\Models\WorkoutSet;
use App\Workouts\Services\WorkoutService;
use Database\Seeders\ExerciseProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\Helpers\CreatesPlayableWorkout;
use Tests\Helpers\UserHelper;
use Tests\TestCase;

class PlayWorkoutControllerTest extends TestCase
{
    use CreatesPlayableWorkout;
    use RefreshDatabase;
    use UserHelper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedUsers(false);
        $this->seed(ExerciseProfileSeeder::class);
    }

    #[Test]
    public function it_renders_the_player_for_the_owner(): void
    {
        $workout = $this->createPlayableWorkout();

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('workouts/Play')
                ->where('workout.id', $workout->ulid)
                ->where('workout.routine_name', $workout->routine->getName())
                ->has('workout.blocks', 1)
                ->where('workout.blocks.0.exercises.0.achievement_floor', $this->user->achievement_floor_default)
                ->has('plate_profile.bars')
                ->has('plate_profile.plates')
                ->where('dumbbell_inventory.weights_g', [])
            );
    }

    #[Test]
    public function it_sends_the_saved_dumbbell_rack_to_the_player(): void
    {
        $workout = $this->createPlayableWorkout();

        $this->actingAs($this->user)->put(route('training.dumbbells.update'), [
            'weights' => [
                ['weight_g' => 12_500],
                ['weight_g' => 10_000],
            ],
        ]);

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('workouts/Play')
                ->where('dumbbell_inventory.weights_g', [10_000, 12_500]));
    }

    #[Test]
    public function it_renders_circuit_block_with_dual_rest_periods_in_player(): void
    {
        $routine = Routine::factory()->create(['user_id' => $this->user->id]);
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
            'type' => BlockType::Circuit,
            'is_superset' => false,
            'stage_rest_seconds' => 15,
        ]);

        $exA = Exercise::factory()->create(['user_id' => $this->user->id]);
        $exB = Exercise::factory()->create(['user_id' => $this->user->id]);
        $exC = Exercise::factory()->create(['user_id' => $this->user->id]);

        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => $exA->id,
            'position' => 1,
            'prescription_mode' => PrescriptionMode::Reps,
            'prescribed_reps' => 12,
            'working_weight_g' => 20000,
        ]);
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => $exB->id,
            'position' => 2,
            'prescription_mode' => PrescriptionMode::Duration,
            'prescribed_duration_seconds' => 45,
            'working_weight_g' => 0,
        ]);
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => $exC->id,
            'position' => 3,
            'prescription_mode' => PrescriptionMode::Reps,
            'prescribed_reps' => 8,
            'working_weight_g' => 15000,
        ]);

        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 2,
            'rest_seconds' => 60,
        ]);

        $workout = app(WorkoutService::class)->createWorkout($routine);

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('workouts/Play')
                ->where('workout.blocks.0.type', 'circuit')
                ->where('workout.blocks.0.stage_rest_seconds', 15)
                ->where('workout.blocks.0.exercises.1.prescription_mode', 'duration')
                ->where('workout.blocks.0.exercises.1.prescribed_duration_seconds', 45)
                ->where('workout.blocks.0.sets.0.rest_seconds', 15)
                ->where('workout.blocks.0.sets.1.rest_seconds', 15)
                ->where('workout.blocks.0.sets.2.rest_seconds', 60)
            );
    }

    #[Test]
    public function it_uses_round_rest_not_station_rest_for_one_station_circuits(): void
    {
        $routine = Routine::factory()->create(['user_id' => $this->user->id]);
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
            'type' => BlockType::Circuit,
            'is_superset' => false,
            'stage_rest_seconds' => 15,
        ]);

        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => Exercise::factory()->create(['user_id' => $this->user->id])->id,
            'position' => 1,
            'prescription_mode' => PrescriptionMode::Duration,
            'prescribed_duration_seconds' => 40,
            'working_weight_g' => 0,
        ]);

        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 2,
            'rest_seconds' => 90,
        ]);

        $workout = app(WorkoutService::class)->createWorkout($routine);

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('workouts/Play')
                ->where('workout.blocks.0.type', 'circuit')
                ->where('workout.blocks.0.exercises.0.prescription_mode', 'duration')
                ->where('workout.blocks.0.sets.0.rest_seconds', 90)
                ->where('workout.blocks.0.sets.1.rest_seconds', 90)
            );
    }

    #[Test]
    public function it_renders_and_completes_a_timed_single_block(): void
    {
        $routine = Routine::factory()->create(['user_id' => $this->user->id]);
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
            'type' => BlockType::Single,
            'is_superset' => false,
        ]);

        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => Exercise::factory()->create(['user_id' => $this->user->id])->id,
            'position' => 1,
            'prescription_mode' => PrescriptionMode::Duration,
            'prescribed_duration_seconds' => 60,
            'working_weight_g' => 0,
        ]);

        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 2,
            'rest_seconds' => 45,
        ]);

        $workout = app(WorkoutService::class)->createWorkout($routine);
        $set = $workout->blocks->first()->workingSetGroup->sets->first();

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('workouts/Play')
                ->where('workout.blocks.0.type', 'single')
                ->where('workout.blocks.0.exercises.0.prescription_mode', 'duration')
                ->where('workout.blocks.0.exercises.0.prescribed_duration_seconds', 60)
                ->where('workout.blocks.0.sets.0.target_duration_seconds', 60)
                ->where('workout.blocks.0.sets.0.rest_seconds', 45)
            );

        $this->actingAs($this->user)
            ->post(route('workouts.sets.complete', ['workout' => $workout, 'set' => $set]), [
                'duration_seconds' => 55,
                'weight_kg' => 0,
            ])
            ->assertRedirect();

        $set->refresh();
        $this->assertSame(55, $set->duration_seconds);
        $this->assertNull($set->reps);
        $this->assertNotNull($set->completed_at);
    }

    #[Test]
    public function it_snapshots_bump_threshold_from_prescribed_reps(): void
    {
        $this->user->update([
            'achievement_floor_default' => 4,
            'progression_target_default' => 99,
        ]);
        $workout = $this->createPlayableWorkout();
        $prescribed = $workout->blocks->first()->blockExercises->first()->prescribed_reps;

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('workouts/Play')
                ->where('workout.blocks.0.exercises.0.achievement_floor', 4)
                ->where('workout.blocks.0.exercises.0.progression_target', $prescribed)
                ->where('workout.blocks.0.exercises.0.prescribed_reps', $prescribed)
            );
    }

    #[Test]
    public function it_uses_a_profile_derived_floor_in_the_workout_snapshot(): void
    {
        $profile = ExerciseProfile::query()->where('slug', 'preset-strength')->firstOrFail();
        $this->user->update(['achievement_floor_default' => 1]);
        $routine = Routine::factory()->withUser($this->user)->create([
            'default_exercise_profile_id' => $profile->id,
        ]);
        $exercise = Exercise::factory()->create();
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
            'shared_exercise_profile_id' => $profile->id,
            'shared_profile_fingerprint' => $profile->recipe()->sharedFingerprint(),
        ]);
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => $exercise->id,
            'position' => 1,
            'working_weight_g' => 60000,
            'prescribed_reps' => 6,
            'exercise_profile_id' => $profile->id,
            'exercise_profile_fingerprint' => $profile->recipe()->fingerprint(),
            'floor_is_derived' => true,
        ]);
        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 1,
            'rest_seconds' => 180,
        ]);
        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::WarmUp,
            'set_count' => 0,
            'rest_seconds' => 60,
        ]);

        $workout = app(WorkoutService::class)->createWorkout($routine);

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('workout.blocks.0.exercises.0.achievement_floor', 4));
    }

    #[Test]
    public function it_soft_fails_other_users(): void
    {
        $workout = $this->createPlayableWorkout();

        $this->actingAs($this->secondUser)
            ->get(route('workouts.play', $workout))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'Workout not found. Check the URL and try again.');
    }

    #[Test]
    public function it_completes_a_set_and_finishes_the_workout(): void
    {
        $workout = $this->createPlayableWorkout();
        $set = WorkoutSet::query()
            ->whereHas('setGroup.block', fn ($q) => $q->where('workout_id', $workout->id))
            ->firstOrFail();

        $this->actingAs($this->user)
            ->post(route('workouts.sets.complete', ['workout' => $workout, 'set' => $set]), [
                'reps' => 5,
                'weight_kg' => 80,
                'note' => 'Pin 8',
            ])
            ->assertRedirect();

        $set->refresh();
        $this->assertSame(5, $set->reps);
        $this->assertSame('Pin 8', $set->note);
        $this->assertSame(80000, $set->weight_g);
        $this->assertNotNull($set->completed_at);

        $this->actingAs($this->user)
            ->post(route('workouts.finish', $workout))
            ->assertRedirect(route('dashboard'));

        $this->assertSame(WorkoutStatus::Finished, $workout->fresh()->status);
    }

    #[Test]
    public function it_persists_a_logged_plate_stack_for_resume(): void
    {
        $workout = $this->createPlayableWorkout();
        $set = WorkoutSet::query()
            ->whereHas('setGroup.block', fn ($q) => $q->where('workout_id', $workout->id))
            ->firstOrFail();

        $this->actingAs($this->user)
            ->post(route('workouts.sets.complete', ['workout' => $workout, 'set' => $set]), [
                'reps' => 5,
                'weight_kg' => 80,
                'plate_stack' => [
                    'bar_g' => 20000,
                    'per_side' => [
                        ['denomination_g' => 20000, 'count' => 1],
                        ['denomination_g' => 10000, 'count' => 1],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame([
            'bar_g' => 20000,
            'per_side' => [
                ['denomination_g' => 20000, 'count' => 1],
                ['denomination_g' => 10000, 'count' => 1],
            ],
        ], $set->fresh()->plate_stack);

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertInertia(fn (Assert $page): Assert => $page
                ->where('workout.blocks.0.sets.0.plate_stack.bar_g', 20000)
                ->where('workout.blocks.0.sets.0.plate_stack.per_side.0.denomination_g', 20000)
            );
    }

    #[Test]
    public function it_persists_a_logged_plate_stack_on_warm_up_sets(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create();
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
        ]);
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => Exercise::factory()->barbell()->create()->id,
            'position' => 1,
            'working_weight_g' => 100000,
            'prescribed_reps' => 5,
        ]);
        $warmUpGroup = RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::WarmUp,
            'set_count' => 1,
            'rest_seconds' => 45,
        ]);
        RoutineWarmUpStep::create([
            'routine_set_group_id' => $warmUpGroup->id,
            'position' => 1,
            'percent_of_working' => 60,
            'reps' => 5,
            'weight_mode' => WarmUpWeightMode::Percent,
        ]);
        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 1,
            'rest_seconds' => 90,
        ]);

        $workout = app(WorkoutService::class)->createWorkout($routine);
        $warmUp = WorkoutSet::query()
            ->whereHas('setGroup', fn ($q) => $q->where('type', SetGroupType::WarmUp)->whereHas('block', fn ($b) => $b->where('workout_id', $workout->id)))
            ->firstOrFail();

        $this->actingAs($this->user)
            ->post(route('workouts.sets.complete', ['workout' => $workout, 'set' => $warmUp]), [
                'reps' => 5,
                'weight_kg' => 60,
                'plate_stack' => [
                    'bar_g' => 20000,
                    'per_side' => [
                        ['denomination_g' => 20000, 'count' => 1],
                    ],
                ],
            ])
            ->assertRedirect();

        $this->assertSame([
            'bar_g' => 20000,
            'per_side' => [
                ['denomination_g' => 20000, 'count' => 1],
            ],
        ], $warmUp->fresh()->plate_stack);
    }

    #[Test]
    public function it_rejects_recompleting_an_already_logged_set(): void
    {
        $workout = $this->createPlayableWorkout();
        $set = WorkoutSet::query()
            ->whereHas('setGroup.block', fn ($q) => $q->where('workout_id', $workout->id))
            ->firstOrFail();

        $this->actingAs($this->user)
            ->post(route('workouts.sets.complete', ['workout' => $workout, 'set' => $set]), [
                'reps' => 5,
                'weight_kg' => 80,
            ])
            ->assertRedirect();

        $completedAt = $set->fresh()->completed_at;

        $this->actingAs($this->user)
            ->post(route('workouts.sets.complete', ['workout' => $workout, 'set' => $set]), [
                'reps' => 8,
                'weight_kg' => 100,
            ])
            ->assertRedirect()
            ->assertSessionHasErrors('set');

        $set->refresh();
        $this->assertSame(5, $set->reps);
        $this->assertSame(80000, $set->weight_g);
        $this->assertEquals($completedAt?->timestamp, $set->completed_at?->timestamp);
    }

    #[Test]
    public function it_accepts_fractional_kilogram_weights(): void
    {
        $workout = $this->createPlayableWorkout();
        $set = WorkoutSet::query()
            ->whereHas('setGroup.block', fn ($q) => $q->where('workout_id', $workout->id))
            ->firstOrFail();

        $this->actingAs($this->user)
            ->post(route('workouts.sets.complete', ['workout' => $workout, 'set' => $set]), [
                'reps' => 8,
                'weight_kg' => 28.75,
            ])
            ->assertRedirect();

        $set->refresh();
        $this->assertSame(28750, $set->weight_g);
        $this->assertNotNull($set->completed_at);
    }

    #[Test]
    public function it_snapshots_setup_after_warm_up_into_the_player(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create();
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
            'has_setup_after_warm_up' => true,
        ]);
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => Exercise::factory()->create()->id,
            'position' => 1,
            'working_weight_g' => 80000,
            'prescribed_reps' => 6,
        ]);
        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::WarmUp,
            'set_count' => 1,
            'rest_seconds' => 45,
        ]);
        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 1,
            'rest_seconds' => 90,
        ]);

        $workout = app(WorkoutService::class)->createWorkout($routine);

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('workouts/Play')
                ->where('workout.blocks.0.has_setup_after_warm_up', true)
            );
    }

    #[Test]
    public function it_snapshots_setup_after_on_warm_up_steps_into_the_player(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create();
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
        ]);
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => Exercise::factory()->create()->id,
            'position' => 1,
            'working_weight_g' => 80000,
            'prescribed_reps' => 6,
        ]);
        $warmUpGroup = RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::WarmUp,
            'set_count' => 2,
            'rest_seconds' => 45,
        ]);
        RoutineWarmUpStep::create([
            'routine_set_group_id' => $warmUpGroup->id,
            'position' => 1,
            'percent_of_working' => 40,
            'reps' => 5,
            'has_setup_after' => true,
        ]);
        RoutineWarmUpStep::create([
            'routine_set_group_id' => $warmUpGroup->id,
            'position' => 2,
            'percent_of_working' => 60,
            'reps' => 3,
            'has_setup_after' => false,
        ]);
        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 1,
            'rest_seconds' => 90,
        ]);

        $workout = app(WorkoutService::class)->createWorkout($routine);

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('workouts/Play')
                ->where('workout.blocks.0.sets.0.has_setup_after', true)
                ->where('workout.blocks.0.sets.1.has_setup_after', false)
            );
    }

    #[Test]
    public function it_uses_fixed_warm_up_weight_as_the_player_target(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create();
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
        ]);
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => Exercise::factory()->create()->id,
            'position' => 1,
            'working_weight_g' => 200_000,
            'prescribed_reps' => 5,
        ]);
        $warmUpGroup = RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::WarmUp,
            'set_count' => 1,
            'rest_seconds' => 45,
        ]);
        RoutineWarmUpStep::create([
            'routine_set_group_id' => $warmUpGroup->id,
            'position' => 1,
            'weight_mode' => WarmUpWeightMode::Fixed,
            'percent_of_working' => null,
            'weight_g' => 60_000,
            'reps' => 5,
        ]);
        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 1,
            'rest_seconds' => 90,
        ]);

        $workout = app(WorkoutService::class)->createWorkout($routine);

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('workouts/Play')
                ->where('workout.blocks.0.sets.0.group_type', 'warm_up')
                ->where('workout.blocks.0.sets.0.target_weight_kg', 60)
                ->where('workout.blocks.0.sets.0.target_reps', 5)
            );
    }

    #[Test]
    public function it_snapshots_exercise_equipment_into_the_player(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create();
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
        ]);
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => Exercise::factory()->dumbbell()->create([
                'name' => 'Alternate Hammer Curl',
            ])->id,
            'position' => 1,
            'working_weight_g' => 20000,
            'prescribed_reps' => 10,
        ]);
        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 1,
            'rest_seconds' => 90,
        ]);

        $workout = app(WorkoutService::class)->createWorkout($routine);

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('workouts/Play')
                ->where('workout.blocks.0.sets.0.equipment', 'dumbbell')
                ->where('workout.blocks.0.exercises.0.equipment', 'dumbbell')
            );
    }

    #[Test]
    public function it_snapshots_dropsets_into_the_player_and_completes_them(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create();
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
        ]);
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => Exercise::factory()->create()->id,
            'position' => 1,
            'working_weight_g' => 20000,
            'prescribed_reps' => 12,
        ]);
        $working = RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 1,
            'rest_seconds' => 90,
        ]);
        RoutineDropsetSegment::create([
            'routine_set_group_id' => $working->id,
            'set_index' => 0,
            'position' => 1,
            'weight_g' => 20000,
        ]);
        RoutineDropsetSegment::create([
            'routine_set_group_id' => $working->id,
            'set_index' => 0,
            'position' => 2,
            'weight_g' => 15000,
        ]);

        $workout = app(WorkoutService::class)->createWorkout($routine);
        $set = WorkoutSet::query()
            ->whereHas('setGroup.block', fn ($q) => $q->where('workout_id', $workout->id))
            ->firstOrFail();

        $this->actingAs($this->user)
            ->get(route('workouts.play', $workout))
            ->assertOk()
            ->assertInertia(fn (Assert $page): Assert => $page
                ->component('workouts/Play')
                ->where('workout.blocks.0.sets.0.is_dropset', true)
                ->where('workout.blocks.0.sets.0.segments.0.weight_kg', 20)
                ->where('workout.blocks.0.sets.0.segments.1.weight_kg', 15)
            );

        $this->actingAs($this->user)
            ->post(route('workouts.sets.complete', ['workout' => $workout, 'set' => $set]), [
                'reps' => 10,
                'segments' => [
                    ['weight_kg' => 18],
                    ['weight_kg' => 14],
                    ['weight_kg' => 10],
                ],
            ])
            ->assertRedirect();

        $set->refresh()->load('segments');
        $this->assertSame(10, $set->reps);
        $this->assertNull($set->weight_g);
        $this->assertSame([18000, 14000, 10000], $set->segments->pluck('weight_g')->all());
    }

    #[Test]
    public function it_promotes_a_set_to_dropset_via_http(): void
    {
        $workout = $this->createPlayableWorkout();
        $set = WorkoutSet::query()
            ->whereHas('setGroup.block', fn ($q) => $q->where('workout_id', $workout->id))
            ->firstOrFail();

        $this->actingAs($this->user)
            ->post(route('workouts.sets.promote-dropset', ['workout' => $workout, 'set' => $set]), [
                'segments' => [
                    ['weight_kg' => 80],
                    ['weight_kg' => 60],
                ],
            ])
            ->assertRedirect();

        $set->refresh()->load('segments');
        $this->assertTrue($set->isDropset());
        $this->assertSame([80000, 60000], $set->segments->pluck('weight_g')->all());
    }

    #[Test]
    public function it_demotes_a_dropset_via_http(): void
    {
        $workout = $this->createPlayableWorkout();
        $set = WorkoutSet::query()
            ->whereHas('setGroup.block', fn ($q) => $q->where('workout_id', $workout->id))
            ->firstOrFail();

        $this->actingAs($this->user)
            ->post(route('workouts.sets.promote-dropset', ['workout' => $workout, 'set' => $set]), [
                'segments' => [
                    ['weight_kg' => 80],
                    ['weight_kg' => 60],
                ],
            ])
            ->assertRedirect();

        $this->actingAs($this->user)
            ->post(route('workouts.sets.demote-dropset', ['workout' => $workout, 'set' => $set]))
            ->assertRedirect();

        $set->refresh()->load('segments');
        $this->assertFalse($set->isDropset());
        $this->assertCount(0, $set->segments);
    }

    #[Test]
    public function it_completes_a_timed_set_via_http(): void
    {
        $routine = Routine::factory()->create(['user_id' => $this->user->id]);
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
            'type' => BlockType::Circuit,
            'is_superset' => false,
            'stage_rest_seconds' => 15,
        ]);
        for ($i = 1; $i <= 3; $i++) {
            RoutineBlockExercise::create([
                'routine_block_id' => $block->id,
                'exercise_id' => Exercise::factory()->create(['user_id' => $this->user->id])->id,
                'position' => $i,
                'prescription_mode' => $i === 1 ? PrescriptionMode::Duration : PrescriptionMode::Reps,
                'prescribed_duration_seconds' => $i === 1 ? 45 : null,
                'prescribed_reps' => $i === 1 ? null : 10,
                'working_weight_g' => 0,
            ]);
        }
        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 1,
            'rest_seconds' => 60,
        ]);
        $workout = app(WorkoutService::class)->createWorkout($routine);
        $set = $workout->blocks->first()->workingSetGroup->sets->first();

        $this->actingAs($this->user)
            ->post(route('workouts.sets.complete', ['workout' => $workout, 'set' => $set]), [
                'duration_seconds' => 42,
                'weight_kg' => 0,
            ])
            ->assertRedirect();

        $set->refresh();
        $this->assertSame(42, $set->duration_seconds);
        $this->assertNull($set->reps);
        $this->assertNotNull($set->completed_at);
        $this->assertFalse($set->is_skipped);
    }

    #[Test]
    public function it_skips_a_set_via_http(): void
    {
        $routine = Routine::factory()->create(['user_id' => $this->user->id]);
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
            'type' => BlockType::Circuit,
            'is_superset' => false,
            'stage_rest_seconds' => 15,
        ]);
        for ($i = 1; $i <= 3; $i++) {
            RoutineBlockExercise::create([
                'routine_block_id' => $block->id,
                'exercise_id' => Exercise::factory()->create(['user_id' => $this->user->id])->id,
                'position' => $i,
                'prescription_mode' => PrescriptionMode::Reps,
                'prescribed_reps' => 10,
                'working_weight_g' => 0,
            ]);
        }
        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 1,
            'rest_seconds' => 60,
        ]);
        $workout = app(WorkoutService::class)->createWorkout($routine);
        $set = $workout->blocks->first()->workingSetGroup->sets->first();

        $this->actingAs($this->user)
            ->post(route('workouts.sets.complete', ['workout' => $workout, 'set' => $set]), [
                'is_skipped' => true,
            ])
            ->assertRedirect();

        $set->refresh();
        $this->assertTrue($set->is_skipped);
        $this->assertNotNull($set->completed_at);
    }

    #[Test]
    public function it_skips_a_round_via_http(): void
    {
        $routine = Routine::factory()->create(['user_id' => $this->user->id]);
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
            'type' => BlockType::Circuit,
            'is_superset' => false,
            'stage_rest_seconds' => 15,
        ]);
        for ($i = 1; $i <= 3; $i++) {
            RoutineBlockExercise::create([
                'routine_block_id' => $block->id,
                'exercise_id' => Exercise::factory()->create(['user_id' => $this->user->id])->id,
                'position' => $i,
                'prescription_mode' => PrescriptionMode::Reps,
                'prescribed_reps' => 10,
                'working_weight_g' => 0,
            ]);
        }
        RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 2,
            'rest_seconds' => 60,
        ]);
        $workout = app(WorkoutService::class)->createWorkout($routine);
        $workoutBlock = $workout->blocks->first();

        $this->actingAs($this->user)
            ->post(route('workouts.blocks.skip-round', ['workout' => $workout, 'block' => $workoutBlock]), [
                'round_index' => 0,
            ])
            ->assertRedirect();

        $setsRound0 = $workoutBlock->fresh()->workingSetGroup->sets->where('set_index', 0)->values();
        $this->assertTrue($setsRound0[0]->is_skipped);
        $this->assertTrue($setsRound0[1]->is_skipped);
        $this->assertTrue($setsRound0[2]->is_skipped);

        $setsRound1 = $workoutBlock->fresh()->workingSetGroup->sets->where('set_index', 1)->values();
        $this->assertFalse($setsRound1[0]->is_skipped);
        $this->assertNull($setsRound1[0]->completed_at);
    }
}
