<?php

namespace Tests\Unit\ExerciseProfiles\Services;

use App\ExerciseProfiles\Exceptions\ExerciseProfileNotEditableException;
use App\ExerciseProfiles\Models\ExerciseProfile;
use App\ExerciseProfiles\Services\ExerciseProfileAssignmentService;
use App\Exercises\Models\Exercise;
use App\Routines\Models\Routine;
use App\Routines\Models\RoutineBlock;
use App\Routines\Models\RoutineBlockExercise;
use App\Routines\Models\RoutineSetGroup;
use App\Routines\Models\RoutineWarmUpStep;
use App\Shared\Enums\SetGroupType;
use App\Shared\Enums\WarmUpWeightMode;
use App\Users\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExerciseProfileAssignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private ExerciseProfileAssignmentService $assignments;

    protected function setUp(): void
    {
        parent::setUp();

        $this->assignments = app(ExerciseProfileAssignmentService::class);
    }

    #[Test]
    public function it_rejects_syncing_a_profile_the_user_does_not_own(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $profile = $this->profile($other);

        $this->expectException(ExerciseProfileNotEditableException::class);

        $this->assignments->syncProfile($user, $profile);
    }

    #[Test]
    public function it_rejects_syncing_an_archived_profile(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->archived()->create();

        $this->expectException(ExerciseProfileNotEditableException::class);

        $this->assignments->syncProfile($user, $profile);
    }

    #[Test]
    public function it_materialises_the_shared_recipe_onto_the_block(): void
    {
        $user = User::factory()->create();
        $profile = $this->profile($user, [
            'working_rest_seconds' => 90,
            'warm_up_steps' => [['percent' => 40, 'reps' => 8]],
        ]);
        $routine = Routine::factory()->withUser($user)->create();
        $block = $this->sharedBlock($routine, $profile);
        $block->forceFill(['has_setup_after_warm_up' => true])->save();
        $this->workingGroup($block, restSeconds: 120);
        $warmUp = $this->warmUpGroup($block, [['percent' => 40, 'reps' => 8]]);
        $warmUp->warmUpSteps()->firstOrFail()->forceFill(['has_setup_after' => true])->save();

        // Editing the profile leaves the block's stored fingerprint stale until the sync rewrites it.
        $profile->update([
            'working_rest_seconds' => 150,
            'warm_up_steps' => [['percent' => 50, 'reps' => 5], ['percent' => 70, 'reps' => 3]],
        ]);

        $updated = $this->assignments->syncProfile($user, $profile->fresh());

        $this->assertSame(1, $updated);

        $block->refresh()->load('setGroups.warmUpSteps');
        $groups = $block->setGroups->keyBy(fn (RoutineSetGroup $group): string => $group->type->value);

        $this->assertSame(150, $groups[SetGroupType::Working->value]->rest_seconds);

        $warmUpSteps = $groups[SetGroupType::WarmUp->value]->warmUpSteps;
        $this->assertSame(2, $groups[SetGroupType::WarmUp->value]->set_count);
        $this->assertSame([1, 2], $warmUpSteps->pluck('position')->all());
        $this->assertSame([5, 3], $warmUpSteps->pluck('reps')->all());
        $this->assertSame([50, 70], $warmUpSteps->pluck('percent_of_working')->all());
        $this->assertSame([true, false], $warmUpSteps->pluck('has_setup_after')->all());
        $this->assertTrue($block->has_setup_after_warm_up);
        $this->assertSame($profile->recipe()->sharedFingerprint(), $block->shared_profile_fingerprint);
    }

    #[Test]
    public function it_clears_the_warm_up_setup_flag_when_the_recipe_has_no_warm_up_steps(): void
    {
        $user = User::factory()->create();
        $profile = $this->profile($user, ['warm_up_steps' => []]);
        $routine = Routine::factory()->withUser($user)->create();
        $block = $this->sharedBlock($routine, $profile);
        $block->forceFill(['has_setup_after_warm_up' => true])->save();
        $this->warmUpGroup($block, [['percent' => 40, 'reps' => 8]]);

        $this->assignments->syncProfile($user, $profile->fresh());

        $block->refresh()->load('setGroups.warmUpSteps');
        $warmUp = $block->setGroups->firstWhere('type', SetGroupType::WarmUp);

        $this->assertFalse($block->has_setup_after_warm_up);
        $this->assertSame(0, $warmUp->set_count);
        $this->assertCount(0, $warmUp->warmUpSteps);
    }

    #[Test]
    public function it_skips_exercises_that_are_not_assigned_to_the_profile(): void
    {
        $user = User::factory()->create();
        $profile = $this->profile($user);
        $other = $this->profile($user, ['name' => 'Other Kiwi']);
        $routine = Routine::factory()->withUser($user)->create();
        $block = $this->sharedBlock($routine, $profile);
        $this->addExercise($block, position: 2, profile: $other, prescribedReps: 6);
        $this->addExercise($block, position: 3, profile: $profile, prescribedReps: 6);

        $updated = $this->assignments->syncProfile($user, $profile->fresh());

        $this->assertSame(2, $updated);

        $exercises = $block->refresh()->load('blockExercises')->blockExercises;
        $this->assertSame(6, $exercises->firstWhere('position', 2)->prescribed_reps);
        $this->assertSame(8, $exercises->firstWhere('position', 3)->prescribed_reps);
    }

    #[Test]
    public function it_writes_derived_and_explicit_floor_state_from_the_recipe(): void
    {
        $user = User::factory()->create();
        $derived = $this->profile($user, ['floor_override' => null]);
        $explicit = $this->profile($user, ['name' => 'Explicit Floor', 'floor_override' => 5]);
        $derivedExercise = $this->exerciseAssignedTo($user, $derived);
        $explicitExercise = $this->exerciseAssignedTo($user, $explicit);

        $this->assignments->syncProfile($user, $derived->fresh());
        $this->assignments->syncProfile($user, $explicit->fresh());

        $this->assertTrue($derivedExercise->refresh()->floor_is_derived);
        $this->assertNull($derivedExercise->achievement_floor_override);

        $this->assertFalse($explicitExercise->refresh()->floor_is_derived);
        $this->assertSame(5, $explicitExercise->achievement_floor_override);
    }

    #[Test]
    public function it_maps_assigned_routines_for_every_tracked_profile(): void
    {
        $user = User::factory()->create();
        $tracked = $this->profile($user, ['name' => 'Tracked']);
        $untracked = $this->profile($user, ['name' => 'Untracked']);
        $routine = Routine::factory()->withUser($user)->create([
            'name' => 'Leg Day',
            'default_exercise_profile_id' => $untracked->id,
        ]);
        $this->addExercise($this->block($routine, 1), position: 1, profile: $tracked, prescribedReps: 6);

        $map = $this->assignments->assignedRoutinesByProfileId($user, new Collection([$tracked]));

        $this->assertSame([['name' => 'Leg Day', 'slug' => $routine->slug]], $map[$tracked->id]);
    }

    #[Test]
    public function it_returns_an_empty_map_when_no_profiles_are_tracked(): void
    {
        $user = User::factory()->create();

        $this->assertSame([], $this->assignments->assignedRoutinesByProfileId($user, new Collection));
    }

    #[Test]
    public function it_counts_stale_assignments_for_every_tracked_profile(): void
    {
        $user = User::factory()->create();
        $first = $this->profile($user, ['name' => 'First']);
        $second = $this->profile($user, ['name' => 'Second']);
        $firstBlock = $this->block(Routine::factory()->withUser($user)->create(), 1);
        $this->addExercise($firstBlock, position: 1, profile: null, prescribedReps: 6);
        $firstExercise = $this->addExercise($firstBlock, position: 2, profile: $first, prescribedReps: 6);
        $secondExercise = $this->exerciseAssignedTo($user, $second);

        $first->update(['target_reps' => 10, 'recipe_fingerprint' => $first->recipe()->fingerprint()]);
        $second->update(['target_reps' => 12, 'recipe_fingerprint' => $second->recipe()->fingerprint()]);

        $counts = $this->assignments->staleAssignmentCountsForUser(
            $user,
            new Collection([$first->refresh(), $second->refresh()]),
        );

        $this->assertSame([$first->id => 1, $second->id => 1], $counts);
        $this->assertSame(6, $firstExercise->refresh()->prescribed_reps);
        $this->assertSame(6, $secondExercise->refresh()->prescribed_reps);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function profile(User $user, array $attributes = []): ExerciseProfile
    {
        return ExerciseProfile::factory()->forUser($user)->create(array_merge([
            'target_reps' => 8,
            'working_rest_seconds' => 150,
            'warm_up_steps' => [['percent' => 50, 'reps' => 5]],
        ], $attributes));
    }

    private function block(Routine $routine, int $position): RoutineBlock
    {
        return RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => $position,
        ]);
    }

    private function sharedBlock(Routine $routine, ExerciseProfile $profile, int $position = 1): RoutineBlock
    {
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => $position,
            'shared_exercise_profile_id' => $profile->id,
            'shared_profile_fingerprint' => $profile->recipe()->sharedFingerprint(),
        ]);
        $this->addExercise($block, position: 1, profile: null, prescribedReps: $profile->target_reps);

        return $block;
    }

    private function addExercise(
        RoutineBlock $block,
        int $position,
        ?ExerciseProfile $profile,
        int $prescribedReps,
    ): RoutineBlockExercise {
        return RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => Exercise::factory()->create()->id,
            'position' => $position,
            'working_weight_g' => 60_000,
            'prescribed_reps' => $prescribedReps,
            'exercise_profile_id' => $profile?->id,
            'exercise_profile_fingerprint' => $profile?->recipe()->fingerprint(),
        ]);
    }

    private function exerciseAssignedTo(User $user, ExerciseProfile $profile, int $prescribedReps = 6): RoutineBlockExercise
    {
        $routine = Routine::factory()->withUser($user)->create();

        return $this->addExercise($this->block($routine, 1), position: 1, profile: $profile, prescribedReps: $prescribedReps);
    }

    private function workingGroup(RoutineBlock $block, int $restSeconds): RoutineSetGroup
    {
        return RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::Working,
            'set_count' => 1,
            'rest_seconds' => $restSeconds,
        ]);
    }

    /**
     * @param  list<array{percent: int, reps: int}>  $steps
     */
    private function warmUpGroup(RoutineBlock $block, array $steps): RoutineSetGroup
    {
        $group = RoutineSetGroup::create([
            'routine_block_id' => $block->id,
            'type' => SetGroupType::WarmUp,
            'set_count' => count($steps),
        ]);

        foreach ($steps as $index => $step) {
            RoutineWarmUpStep::create([
                'routine_set_group_id' => $group->id,
                'position' => $index + 1,
                'weight_mode' => WarmUpWeightMode::Percent,
                'percent_of_working' => $step['percent'],
                'reps' => $step['reps'],
            ]);
        }

        return $group;
    }
}
