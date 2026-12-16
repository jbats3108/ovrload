<?php

namespace Tests\Feature\Routines;

use App\Exercises\Enums\ExerciseEquipment;
use App\Exercises\Models\Exercise;
use App\MuscleGroups\Models\MuscleGroup;
use App\Routines\Models\Routine;
use App\Shared\Enums\BlockType;
use App\Shared\Enums\PrescriptionMode;
use App\Shared\Enums\SetGroupType;
use App\Shared\Enums\WarmUpWeightMode;
use App\Users\Enums\ProgressionStyle;
use App\Users\Enums\ProgressiveMidBlock;
use App\Users\Enums\WarmUpDefaultsScope;
use App\Users\Models\User;
use App\Workouts\Enums\WorkoutStatus;
use App\Workouts\Models\BumpRecord;
use App\Workouts\Models\Workout;
use App\Workouts\Models\WorkoutSet;
use Database\Seeders\ExerciseProfileSeeder;
use Database\Seeders\RoleSeeder;
use Database\Seeders\RoutineSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class RoutineSeederTest extends TestCase
{
    use RefreshDatabase;

    #[Test]
    public function it_seeds_demo_routines_with_mixed_permutations_for_user1(): void
    {
        $user = $this->seedUserWithCatalog();

        $this->seed(RoutineSeeder::class);

        $user->refresh();
        $this->assertSame(WarmUpDefaultsScope::FirstBlock, $user->warm_up_defaults_scope);

        $routines = Routine::query()->where('user_id', $user->id)->get();
        $this->assertEqualsCanonicalizing(RoutineSeeder::DEMO_NAMES, $routines->pluck('name')->all());

        $barbell = Routine::query()->where('user_id', $user->id)->where('name', 'Barbell Strength')->firstOrFail();
        $barbell->load(['blocks.setGroups.warmUpSteps', 'blocks.blockExercises.exercise']);
        $this->assertCount(3, $barbell->blocks);
        $this->assertTrue($barbell->blocks[0]->has_setup_after_warm_up);
        $warmUpSteps = $barbell->blocks[0]->setGroups->firstWhere('type', SetGroupType::WarmUp)->warmUpSteps;
        $this->assertCount(4, $warmUpSteps);
        $this->assertSame(WarmUpWeightMode::Bar, $warmUpSteps->first()->weight_mode);
        $this->assertSame(10, $warmUpSteps->first()->reps);
        $this->assertCount(0, $barbell->blocks[1]->setGroups->firstWhere('type', SetGroupType::WarmUp)->warmUpSteps);
        $this->assertSame(ExerciseEquipment::Barbell, $barbell->blocks[0]->blockExercises[0]->exercise->equipment);

        $dumbbell = Routine::query()->where('user_id', $user->id)->where('name', 'Dumbbell Accessories')->firstOrFail();
        $dumbbell->load(['blocks.setGroups.warmUpSteps', 'blocks.blockExercises']);
        $this->assertCount(4, $dumbbell->blocks);
        foreach ($dumbbell->blocks as $block) {
            $this->assertGreaterThan(0, $block->setGroups->firstWhere('type', SetGroupType::WarmUp)->warmUpSteps->count());
        }
        $this->assertSame(28750, $dumbbell->blocks[3]->blockExercises[0]->working_weight_g);

        $superset = Routine::query()->where('user_id', $user->id)->where('name', 'Superset Pump')->firstOrFail();
        $superset->load(['blocks.setGroups.warmUpSteps']);
        $this->assertTrue($superset->blocks[0]->is_superset);
        $this->assertTrue($superset->blocks[1]->is_superset);
        $this->assertFalse($superset->blocks[2]->is_superset);
        $this->assertGreaterThan(0, $superset->blocks[0]->setGroups->firstWhere('type', SetGroupType::WarmUp)->warmUpSteps->count());
        $this->assertCount(0, $superset->blocks[1]->setGroups->firstWhere('type', SetGroupType::WarmUp)->warmUpSteps);
        $this->assertGreaterThan(0, $superset->blocks[2]->setGroups->firstWhere('type', SetGroupType::WarmUp)->warmUpSteps->count());

        $dropset = Routine::query()->where('user_id', $user->id)->where('name', 'Dropset Finishers')->firstOrFail();
        $dropset->load(['blocks.setGroups.dropsetSegments']);
        $working0 = $dropset->blocks[0]->setGroups->firstWhere('type', SetGroupType::Working);
        $this->assertSame([2], $working0->dropsetSegments->pluck('set_index')->unique()->values()->all());
        $this->assertCount(3, $working0->dropsetSegments);
        $working1 = $dropset->blocks[1]->setGroups->firstWhere('type', SetGroupType::Working);
        $this->assertSame([1], $working1->dropsetSegments->pluck('set_index')->unique()->values()->all());

        $this->assertSame(ProgressionStyle::ProgressiveOverload, $barbell->progression_style);
        $this->assertSame(ProgressiveMidBlock::Auto, $barbell->progressive_mid_block);
        $this->assertSame(ProgressionStyle::ProgressiveOverload, $dumbbell->progression_style);
        $this->assertSame(ProgressiveMidBlock::Ask, $dumbbell->progressive_mid_block);
        $this->assertSame(ProgressionStyle::StraightSets, $superset->progression_style);
        $this->assertSame(ProgressionStyle::StraightSets, $dropset->progression_style);

        $circuit = Routine::query()->where('user_id', $user->id)->where('name', 'Circuit Conditioning')->firstOrFail();
        $circuit->load(['blocks.blockExercises', 'blocks.setGroups.warmUpSteps']);
        $this->assertSame(ProgressionStyle::StraightSets, $circuit->progression_style);
        $this->assertCount(1, $circuit->blocks);
        $circuitBlock = $circuit->blocks[0];
        $this->assertSame(BlockType::Circuit, $circuitBlock->type);
        $this->assertSame(15, $circuitBlock->stage_rest_seconds);
        $this->assertCount(3, $circuitBlock->blockExercises);
        $this->assertTrue($circuitBlock->blockExercises->every(
            static fn ($exercise): bool => $exercise->exercise_profile_id !== null,
        ));
        $this->assertSame(PrescriptionMode::Reps, $circuitBlock->blockExercises[0]->prescription_mode);
        $this->assertSame(PrescriptionMode::Duration, $circuitBlock->blockExercises[1]->prescription_mode);
        $this->assertSame(40, $circuitBlock->blockExercises[1]->prescribed_duration_seconds);
        $this->assertSame(PrescriptionMode::Reps, $circuitBlock->blockExercises[2]->prescription_mode);
        $workingCircuit = $circuitBlock->setGroups->firstWhere('type', SetGroupType::Working);
        $this->assertSame(3, $workingCircuit->set_count);
        $this->assertSame(60, $workingCircuit->rest_seconds);
        $this->assertCount(0, $circuitBlock->setGroups->firstWhere('type', SetGroupType::WarmUp)->warmUpSteps);
    }

    /**
     * Seeded history backs History (and the `.fit` export) without playing a session:
     * one real-window workout per routine, one historical (single-instant) workout,
     * and no progression drift on the demo routine weights.
     */
    #[Test]
    public function it_seeds_finished_demo_workouts_for_history_and_export(): void
    {
        $user = $this->seedUserWithCatalog();

        $this->seed(RoutineSeeder::class);

        $workouts = Workout::query()->where('user_id', $user->id)->get();
        $this->assertCount(3, $workouts);
        $this->assertTrue($workouts->every(
            static fn (Workout $workout): bool => $workout->status === WorkoutStatus::Finished,
        ));
        $this->assertTrue($workouts->every(
            static fn (Workout $workout): bool => $workout->started_at !== null && $workout->finished_at !== null,
        ));

        // Real window: sets land inside it, in non-decreasing order.
        $barbellWorkout = $this->seededWorkout($user, 'Barbell Strength');
        $this->assertTrue($barbellWorkout->finished_at->greaterThan($barbellWorkout->started_at));

        $sets = $this->seededSets($barbellWorkout);
        $this->assertGreaterThan(1, $sets->count());
        $this->assertTrue($sets->every(fn (WorkoutSet $set): bool => $set->completed_at !== null
            && $set->completed_at->greaterThanOrEqualTo($barbellWorkout->started_at)
            && $set->completed_at->lessThanOrEqualTo($barbellWorkout->finished_at)));

        $timestamps = $sets->sortBy('completed_at')->map(fn (WorkoutSet $set): int => (int) $set->completed_at?->getTimestamp())->values()->all();
        $expectedOrder = $timestamps;
        sort($expectedOrder);
        $this->assertSame($expectedOrder, $timestamps);

        // Historical shape: started == finished and every set shares that instant.
        $historical = $this->seededWorkout($user, 'Superset Pump');
        $this->assertTrue($historical->started_at?->equalTo($historical->finished_at) ?? false);

        $historicalSets = $this->seededSets($historical);
        $this->assertGreaterThan(1, $historicalSets->count());
        $this->assertTrue($historicalSets->every(
            fn (WorkoutSet $set): bool => $set->completed_at?->equalTo($historical->started_at) ?? false,
        ));

        // Logging one rep under target must not bump or carry-forward the demo weights.
        $barbell = Routine::query()->where('user_id', $user->id)->where('name', 'Barbell Strength')->firstOrFail();
        $barbell->load('blocks.blockExercises');
        $this->assertSame(80000, $barbell->blocks[0]->blockExercises[0]->working_weight_g);
        $this->assertSame(0, BumpRecord::query()->count());
    }

    private function seededWorkout(User $user, string $routineName): Workout
    {
        $routine = Routine::query()->where('user_id', $user->id)->where('name', $routineName)->firstOrFail();

        return $routine->workouts()->firstOrFail();
    }

    /**
     * @return Collection<int, WorkoutSet>
     */
    private function seededSets(Workout $workout)
    {
        return WorkoutSet::query()
            ->whereHas('setGroup.block', fn ($query) => $query->where('workout_id', $workout->id))
            ->get();
    }

    private function seedUserWithCatalog(): User
    {
        $this->seed(RoleSeeder::class);
        $this->seed(ExerciseProfileSeeder::class);
        $this->seedCatalogExercises();

        return User::factory()->withRole('user')->create([
            'email' => 'user1@test.com',
        ]);
    }

    private function seedCatalogExercises(): void
    {
        $group = MuscleGroup::factory()->create();

        $exercises = [
            ['Barbell Bench Press - Medium Grip', ExerciseEquipment::Barbell],
            ['Bent Over Barbell Row', ExerciseEquipment::Barbell],
            ['Barbell Squat', ExerciseEquipment::Barbell],
            ['Dumbbell Bench Press', ExerciseEquipment::Dumbbell],
            ['Arnold Dumbbell Press', ExerciseEquipment::Dumbbell],
            ['Alternate Hammer Curl', ExerciseEquipment::Dumbbell],
            ['Bench Dips', ExerciseEquipment::BodyOnly],
            ['Close-Grip Barbell Bench Press', ExerciseEquipment::Barbell],
            ['Barbell Curl', ExerciseEquipment::Barbell],
            ['Bent Over Two-Dumbbell Row', ExerciseEquipment::Dumbbell],
            ['Barbell Shoulder Press', ExerciseEquipment::Barbell],
            ['Push-Up', ExerciseEquipment::BodyOnly],
            ['Plank', ExerciseEquipment::BodyOnly],
            ['Pull-Up', ExerciseEquipment::BodyOnly],
        ];

        foreach ($exercises as [$name, $equipment]) {
            Exercise::factory()->create([
                'name' => $name,
                'slug' => Str::slug($name),
                'user_id' => null,
                'primary_muscle_group_id' => $group->id,
                'equipment' => $equipment,
            ]);
        }
    }
}
