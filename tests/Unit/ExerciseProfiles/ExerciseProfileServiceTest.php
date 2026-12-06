<?php

namespace Tests\Unit\ExerciseProfiles;

use App\ExerciseProfiles\Data\SaveExerciseProfileData;
use App\ExerciseProfiles\Enums\ExerciseProfileKind;
use App\ExerciseProfiles\Enums\ExerciseProfileStatus;
use App\ExerciseProfiles\Exceptions\ExerciseProfileNotEditableException;
use App\ExerciseProfiles\Models\ExerciseProfile;
use App\ExerciseProfiles\Services\ExerciseProfileService;
use App\Exercises\Models\Exercise;
use App\Routines\Models\Routine;
use App\Routines\Models\RoutineBlock;
use App\Routines\Models\RoutineBlockExercise;
use App\Users\Models\User;
use Database\Seeders\ExerciseProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\Test;
use Tests\Helpers\UserHelper;
use Tests\TestCase;

class ExerciseProfileServiceTest extends TestCase
{
    use RefreshDatabase;
    use UserHelper;

    private ExerciseProfileService $profiles;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(ExerciseProfileSeeder::class);
        $this->profiles = app(ExerciseProfileService::class);
    }

    #[Test]
    public function it_reports_zero_stale_assignments_when_fingerprints_match(): void
    {
        $user = User::factory()->create();
        $profile = $this->assignedProfile($user);

        $count = $this->staleCountFor($user, $profile);

        $this->assertSame(0, $count);
    }

    #[Test]
    public function it_counts_only_the_exercise_assignment_when_target_reps_change(): void
    {
        $user = User::factory()->create();
        $profile = $this->assignedProfile($user);

        $profile->update([
            'target_reps' => 8,
            'recipe_fingerprint' => $profile->recipe()->fingerprint(),
        ]);

        $this->assertSame(1, $this->staleCountFor($user, $profile->fresh()));
    }

    #[Test]
    public function it_counts_both_assignments_when_shared_recipe_fields_change(): void
    {
        $user = User::factory()->create();
        $profile = $this->assignedProfile($user);

        $profile->update([
            'working_rest_seconds' => 180,
            'recipe_fingerprint' => $profile->recipe()->fingerprint(),
        ]);

        $this->assertSame(2, $this->staleCountFor($user, $profile->fresh()));
    }

    #[Test]
    public function sync_updates_linked_assignments_but_skips_custom_exercises(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create([
            'target_reps' => 6,
            'working_rest_seconds' => 120,
            'warm_up_steps' => [['percent' => 50, 'reps' => 5]],
        ]);
        $other = ExerciseProfile::factory()->forUser($user)->create(['name' => 'Other']);
        $routine = Routine::factory()->withUser($user)->create();
        $linked = $this->createAssignedBlock($routine, $profile);
        $custom = $this->createAssignedBlock($routine, $profile, customExercise: true);
        $foreign = $this->createAssignedBlock($routine, $other);

        $profile->update([
            'target_reps' => 8,
            'recipe_fingerprint' => $profile->recipe()->fingerprint(),
        ]);

        $updated = $this->profiles->syncProfile($user, $profile->fresh());

        $this->assertSame(2, $updated);
        $this->assertSame(8, $linked->fresh()->blockExercises->firstOrFail()->prescribed_reps);
        $this->assertNull($custom->fresh()->blockExercises->firstOrFail()->exercise_profile_id);
        $this->assertSame(6, $custom->fresh()->blockExercises->firstOrFail()->prescribed_reps);
        $this->assertSame(6, $foreign->fresh()->blockExercises->firstOrFail()->prescribed_reps);
    }

    #[Test]
    public function update_custom_auto_pushes_deload_factors_without_touching_target(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create([
            'target_reps' => 6,
            'deload_weight_factor' => 0.5,
            'deload_reps_factor' => 0.5,
        ]);
        $routine = Routine::factory()->withUser($user)->create();
        $block = $this->createAssignedBlock($routine, $profile);
        $exercise = $block->blockExercises->firstOrFail();
        $exercise->forceFill([
            'prescribed_reps' => 6,
            'deload_weight_factor' => 0.5,
            'deload_reps_factor' => 0.5,
        ])->save();

        $this->profiles->updateCustom($user, $profile, SaveExerciseProfileData::from([
            'name' => $profile->name,
            'target_reps' => 10,
            'working_rest_seconds' => $profile->working_rest_seconds,
            'deload_weight_factor' => 0.6,
            'deload_reps_factor' => 1.5,
            'warm_up_steps' => $profile->warmUpStepList(),
        ]));

        $exercise->refresh();
        $this->assertSame(6, $exercise->prescribed_reps);
        $this->assertEqualsWithDelta(0.6, (float) $exercise->deload_weight_factor, 0.0001);
        $this->assertEqualsWithDelta(1.5, (float) $exercise->deload_reps_factor, 0.0001);
        $this->assertEqualsWithDelta(0.6, (float) $profile->fresh()->deload_weight_factor, 0.0001);
    }

    #[Test]
    public function sync_uses_the_exercise_fingerprint_for_superset_assignments(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create([
            'target_reps' => 6,
            'working_rest_seconds' => 120,
            'warm_up_steps' => [['percent' => 50, 'reps' => 5]],
        ]);
        $routine = Routine::factory()->withUser($user)->create();
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
            'is_superset' => true,
            'shared_exercise_profile_id' => $profile->id,
            'shared_profile_fingerprint' => $profile->recipe()->sharedFingerprint(),
        ]);
        $first = Exercise::factory()->create();
        $second = Exercise::factory()->create();
        foreach ([$first, $second] as $index => $exercise) {
            RoutineBlockExercise::create([
                'routine_block_id' => $block->id,
                'exercise_id' => $exercise->id,
                'position' => $index + 1,
                'working_weight_g' => 60000,
                'prescribed_reps' => 6,
                'exercise_profile_id' => $profile->id,
                'exercise_profile_fingerprint' => $profile->recipe()->fingerprint(),
            ]);
        }

        $profile->update([
            'target_reps' => 8,
            'recipe_fingerprint' => $profile->recipe()->fingerprint(),
        ]);

        $this->profiles->syncProfile($user, $profile->fresh());

        $rows = $block->fresh()->blockExercises()->orderBy('position')->get();
        $this->assertSame(8, $rows[0]->prescribed_reps);
        $this->assertSame($profile->fresh()->recipe()->exerciseFingerprint(), $rows[0]->exercise_profile_fingerprint);
        $this->assertSame($profile->fresh()->recipe()->exerciseFingerprint(), $rows[1]->exercise_profile_fingerprint);
    }

    #[Test]
    public function sync_skips_soft_deleted_routines(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create([
            'target_reps' => 6,
            'working_rest_seconds' => 120,
            'warm_up_steps' => [['percent' => 50, 'reps' => 5]],
        ]);
        $routine = Routine::factory()->withUser($user)->create();
        $linked = $this->createAssignedBlock($routine, $profile);

        $routine->delete();

        $profile->update([
            'target_reps' => 8,
            'recipe_fingerprint' => $profile->recipe()->fingerprint(),
        ]);

        $updated = $this->profiles->syncProfile($user, $profile->fresh());

        $this->assertSame(0, $updated);
        $this->assertSame(6, $linked->fresh()->blockExercises->firstOrFail()->prescribed_reps);
    }

    #[Test]
    public function sync_only_loads_routines_that_reference_the_profile(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create([
            'target_reps' => 6,
            'working_rest_seconds' => 120,
            'warm_up_steps' => [['percent' => 50, 'reps' => 5]],
        ]);
        $other = ExerciseProfile::factory()->forUser($user)->create(['name' => 'Other']);
        $linkedRoutine = Routine::factory()->withUser($user)->create(['name' => 'Linked']);
        $unrelatedRoutine = Routine::factory()->withUser($user)->create(['name' => 'Unrelated']);
        $linked = $this->createAssignedBlock($linkedRoutine, $profile);
        $unrelated = $this->createAssignedBlock($unrelatedRoutine, $other);

        $profile->update([
            'target_reps' => 8,
            'recipe_fingerprint' => $profile->recipe()->fingerprint(),
        ]);

        $updated = $this->profiles->syncProfile($user, $profile->fresh());

        $this->assertSame(2, $updated);
        $this->assertSame(8, $linked->fresh()->blockExercises->firstOrFail()->prescribed_reps);
        $this->assertSame(6, $unrelated->fresh()->blockExercises->firstOrFail()->prescribed_reps);
    }

    #[Test]
    public function it_counts_only_the_exercise_assignment_on_mixed_shared_and_exercise_profiles(): void
    {
        $user = User::factory()->create();
        $shared = ExerciseProfile::factory()->forUser($user)->create(['name' => 'Shared Strength']);
        $exerciseProfile = ExerciseProfile::factory()->forUser($user)->create([
            'name' => 'Hypertrophy Lift',
            'target_reps' => 10,
            'working_rest_seconds' => 90,
            'warm_up_steps' => [['percent' => 50, 'reps' => 10]],
        ]);
        $routine = Routine::factory()->withUser($user)->create();
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
            'shared_exercise_profile_id' => $shared->id,
            'shared_profile_fingerprint' => $shared->recipe()->sharedFingerprint(),
        ]);
        $exercise = Exercise::factory()->create();
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => $exercise->id,
            'position' => 1,
            'working_weight_g' => 60000,
            'prescribed_reps' => 10,
            'exercise_profile_id' => $exerciseProfile->id,
            'exercise_profile_fingerprint' => $exerciseProfile->recipe()->exerciseFingerprint(),
        ]);

        $exerciseProfile->update([
            'target_reps' => 12,
            'recipe_fingerprint' => $exerciseProfile->recipe()->fingerprint(),
        ]);

        $page = $this->profiles->pageDataFor($user);
        $sharedMatch = collect($page->profiles->all())->firstWhere('id', $shared->id);
        $exerciseMatch = collect($page->profiles->all())->firstWhere('id', $exerciseProfile->id);

        $this->assertSame(0, $sharedMatch?->staleAssignmentCount);
        $this->assertSame(1, $exerciseMatch?->staleAssignmentCount);
    }

    #[Test]
    public function options_for_routine_editor_includes_archived_profiles_still_referenced_by_the_routine(): void
    {
        $user = User::factory()->create();
        $archived = ExerciseProfile::factory()->forUser($user)->archived()->create(['name' => 'Old Push']);
        $routine = Routine::factory()->withUser($user)->create([
            'default_exercise_profile_id' => ExerciseProfile::query()->where('slug', 'preset-strength')->value('id'),
        ]);
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => 1,
            'shared_exercise_profile_id' => $archived->id,
            'shared_profile_fingerprint' => $archived->recipe()->sharedFingerprint(),
        ]);
        $exercise = Exercise::factory()->create();
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => $exercise->id,
            'position' => 1,
            'working_weight_g' => 60000,
            'prescribed_reps' => 6,
            'exercise_profile_id' => $archived->id,
            'exercise_profile_fingerprint' => $archived->recipe()->fingerprint(),
        ]);

        $options = $this->profiles->optionsForRoutineEditor($user, $routine->fresh(['blocks.blockExercises']));

        $this->assertTrue(
            collect($options)->contains(fn ($option): bool => $option->id === $archived->id && $option->status === ExerciseProfileStatus::Archived->value),
        );
        $this->assertFalse(
            collect($options)->contains(fn ($option): bool => $option->kind === ExerciseProfileKind::Custom->value
                && $option->status === ExerciseProfileStatus::Archived->value
                && $option->id !== $archived->id),
        );
    }

    #[Test]
    public function options_for_routine_editor_ignores_archived_profiles_only_on_shared_assignment(): void
    {
        $user = User::factory()->create();
        $archived = ExerciseProfile::factory()->forUser($user)->archived()->create(['name' => 'Old Shared']);
        $routine = Routine::factory()->withUser($user)->create([
            'default_exercise_profile_id' => ExerciseProfile::query()->where('slug', 'preset-strength')->value('id'),
        ]);
        $this->createSharedOnlyBlock($routine, $archived);

        $options = $this->profiles->optionsForRoutineEditor($user, $routine->fresh(['blocks.blockExercises']));

        $this->assertFalse(
            collect($options)->contains(fn ($option): bool => $option->id === $archived->id),
        );
    }

    #[Test]
    public function admins_can_publish_a_preset_draft_through_the_service(): void
    {
        $this->seedUsers(false);
        $admin = $this->adminUser;
        $draft = $this->profiles->createPreset($admin, SaveExerciseProfileData::from([
            'name' => 'Power',
            'target_reps' => 5,
            'floor_override' => null,
            'working_rest_seconds' => 180,
            'warm_up_steps' => [
                ['percent' => 50, 'reps' => 5],
            ],
        ]));

        $published = $this->profiles->publishPreset($admin, $draft);

        $this->assertSame(ExerciseProfileStatus::Published, $published->status);
        $this->assertSame('preset-power', $published->slug);
        $this->assertNotNull($published->published_at);
    }

    #[Test]
    public function admins_cannot_publish_a_preset_with_a_duplicate_recipe_through_the_service(): void
    {
        $this->seedUsers(false);
        $strength = ExerciseProfile::query()->where('slug', 'preset-strength')->firstOrFail();
        $draft = ExerciseProfile::factory()->preset()->draft()->withRecipe($strength->recipe())->create([
            'name' => 'Heavy Strength',
            'slug' => null,
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('A published preset already uses those Profile Details.');

        $this->profiles->publishPreset($this->adminUser, $draft);
    }

    #[Test]
    public function assigned_routines_counts_distinct_routines_not_assignments(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();
        $routine = Routine::factory()->withUser($user)->create([
            'default_exercise_profile_id' => $profile->id,
        ]);
        $this->createAssignedBlock($routine, $profile);
        $this->createAssignedBlock($routine, $profile);

        $this->assertSame(1, $this->assignedRoutineCountFor($user, $profile));
    }

    #[Test]
    public function assigned_routines_ignores_soft_deleted_routines(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();
        $routine = Routine::factory()->withUser($user)->create([
            'default_exercise_profile_id' => $profile->id,
        ]);
        $this->createAssignedBlock($routine, $profile);

        $routine->delete();

        $this->assertSame(0, $this->assignedRoutineCountFor($user, $profile));
    }

    #[Test]
    public function assigned_routines_ignores_other_users_routines(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        $preset = ExerciseProfile::query()->where('slug', 'preset-strength')->firstOrFail();
        $routine = Routine::factory()->withUser($other)->create([
            'default_exercise_profile_id' => $preset->id,
        ]);
        $this->createAssignedBlock($routine, $preset);

        $this->assertSame(0, $this->assignedRoutineCountFor($user, $preset));
    }

    #[Test]
    public function page_data_lists_assigned_routines_for_the_current_user(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();
        $alpha = Routine::factory()->withUser($user)->create(['name' => 'Alpha Day']);
        $beta = Routine::factory()->withUser($user)->create(['name' => 'Beta Day']);
        $this->createAssignedBlock($alpha, $profile);
        $beta->update(['default_exercise_profile_id' => $profile->id]);

        $page = $this->profiles->pageDataFor($user);
        $match = collect($page->profiles->all())->firstWhere('id', $profile->id);

        $this->assertNotNull($match);
        $this->assertCount(2, $match->assignedRoutines);
        $this->assertSame(
            [
                ['name' => 'Alpha Day', 'slug' => $alpha->slug],
                ['name' => 'Beta Day', 'slug' => $beta->slug],
            ],
            $match->assignedRoutines,
        );
    }

    #[Test]
    public function page_data_ignores_shared_only_profile_assignments(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();
        $routine = Routine::factory()->withUser($user)->create(['name' => 'Full Body B']);
        $this->createSharedOnlyBlock($routine, $profile);

        $page = $this->profiles->pageDataFor($user);
        $match = collect($page->profiles->all())->firstWhere('id', $profile->id);

        $this->assertNotNull($match);
        $this->assertSame([], $match->assignedRoutines);
        $this->assertSame(0, $match->staleAssignmentCount);
    }

    #[Test]
    public function stale_count_ignores_shared_only_fingerprint_mismatch(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();
        $routine = Routine::factory()->withUser($user)->create();
        $this->createSharedOnlyBlock($routine, $profile);

        $profile->update([
            'working_rest_seconds' => 180,
            'recipe_fingerprint' => $profile->recipe()->fingerprint(),
        ]);

        $this->assertSame(0, $this->staleCountFor($user, $profile->fresh()));
    }

    #[Test]
    public function delete_allows_profile_when_only_a_shared_assignment_remains(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();
        $routine = Routine::factory()->withUser($user)->create();
        $this->createSharedOnlyBlock($routine, $profile);

        $this->profiles->delete($user, $profile);

        $this->assertDatabaseMissing('exercise_profiles', ['id' => $profile->id]);
    }

    #[Test]
    public function delete_allows_profile_after_routine_is_soft_deleted(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create();
        $routine = Routine::factory()->withUser($user)->create();
        $this->createAssignedBlock($routine, $profile);

        $routine->delete();

        $this->profiles->delete($user, $profile);

        $this->assertDatabaseMissing('exercise_profiles', ['id' => $profile->id]);
    }

    #[Test]
    public function create_custom_trims_name_and_scopes_the_slug_to_the_user(): void
    {
        $user = User::factory()->create();

        $profile = $this->profiles->createCustom($user, SaveExerciseProfileData::from([
            'name' => '  Pump Day  ',
            'target_reps' => 8,
            'working_rest_seconds' => 90,
        ]));

        $this->assertSame('Pump Day', $profile->name);
        $this->assertSame('pump-day', $profile->slug);
        $this->assertSame('user-'.$user->id, $profile->slug_scope);
    }

    #[Test]
    public function create_custom_suffixes_slug_when_the_base_is_taken(): void
    {
        $user = User::factory()->create();
        ExerciseProfile::factory()->forUser($user)->create([
            'name' => 'Other',
            'slug' => 'pump-day',
        ]);

        $profile = $this->profiles->createCustom($user, SaveExerciseProfileData::from([
            'name' => 'Pump Day',
            'target_reps' => 8,
            'working_rest_seconds' => 90,
        ]));

        $this->assertSame('pump-day-2', $profile->slug);
    }

    #[Test]
    public function create_custom_keeps_suffixing_until_the_slug_is_free(): void
    {
        $user = User::factory()->create();
        ExerciseProfile::factory()->forUser($user)->create([
            'name' => 'Taken',
            'slug' => 'pump-day',
        ]);
        ExerciseProfile::factory()->forUser($user)->create([
            'name' => 'Taken Two',
            'slug' => 'pump-day-2',
        ]);

        $profile = $this->profiles->createCustom($user, SaveExerciseProfileData::from([
            'name' => 'Pump Day',
            'target_reps' => 8,
            'working_rest_seconds' => 90,
        ]));

        $this->assertSame('pump-day-3', $profile->slug);
    }

    #[Test]
    public function create_custom_stores_warm_up_steps_in_storage_shape(): void
    {
        $user = User::factory()->create();

        $profile = $this->profiles->createCustom($user, SaveExerciseProfileData::from([
            'name' => 'Ladder',
            'target_reps' => 5,
            'working_rest_seconds' => 180,
            'warm_up_steps' => [
                ['mode' => 'fixed', 'weight_kg' => 60, 'reps' => 5],
                ['mode' => 'percent', 'percent' => 50, 'reps' => 5],
            ],
        ]));

        $this->assertSame(
            [
                ['mode' => 'fixed', 'weight_kg' => 60, 'reps' => 5],
                ['mode' => 'percent', 'percent' => 50, 'reps' => 5],
            ],
            $profile->warm_up_steps,
        );
    }

    #[Test]
    public function create_custom_rewrites_empty_and_preset_prefixed_slugs(): void
    {
        $user = User::factory()->create();

        $empty = $this->profiles->createCustom($user, SaveExerciseProfileData::from([
            'name' => '!!!',
            'target_reps' => 8,
            'working_rest_seconds' => 90,
        ]));
        $this->assertSame('profile', $empty->slug);

        $presetLike = $this->profiles->createCustom($user, SaveExerciseProfileData::from([
            'name' => 'preset-strength',
            'target_reps' => 8,
            'working_rest_seconds' => 90,
        ]));
        $this->assertSame('profile-2', $presetLike->slug);
    }

    #[Test]
    public function options_for_user_marks_only_the_default_profile(): void
    {
        $user = User::factory()->create();
        $custom = ExerciseProfile::factory()->forUser($user)->create(['name' => 'My Custom']);
        $user->forceFill(['default_exercise_profile_id' => $custom->id])->save();

        $options = $this->profiles->optionsForUser($user->fresh(), $custom->id);

        $this->assertGreaterThan(1, count($options));
        $defaults = array_filter($options, fn ($option): bool => $option->isDefault)
            |> array_values(...);
        $this->assertCount(1, $defaults);
        $this->assertSame($custom->id, $defaults[0]->id);
    }

    #[Test]
    public function options_for_routine_editor_marks_the_user_default_and_lists_presets(): void
    {
        $user = User::factory()->create();
        $custom = ExerciseProfile::factory()->forUser($user)->create(['name' => 'My Custom']);
        $user->forceFill(['default_exercise_profile_id' => $custom->id])->save();
        $preset = ExerciseProfile::query()->where('slug', 'preset-strength')->firstOrFail();
        $routine = Routine::factory()->withUser($user)->create();

        $options = $this->profiles->optionsForRoutineEditor($user->fresh(), $routine);

        $this->assertGreaterThan(1, count($options));
        $defaults = array_filter($options, fn ($option): bool => $option->isDefault)
            |> array_values(...);
        $this->assertCount(1, $defaults);
        $this->assertSame($custom->id, $defaults[0]->id);
        $this->assertTrue(collect($options)->contains(fn ($option): bool => $option->id === $preset->id));
    }

    #[Test]
    public function page_data_reports_zero_stale_assignments_for_presets(): void
    {
        $user = User::factory()->create();
        $preset = ExerciseProfile::query()->where('slug', 'preset-strength')->firstOrFail();

        $page = $this->profiles->pageDataFor($user);
        $match = collect($page->profiles->all())->firstWhere('id', $preset->id);

        $this->assertNotNull($match);
        $this->assertSame(0, $match->staleAssignmentCount);
    }

    #[Test]
    public function page_data_lists_routines_still_referencing_an_archived_profile(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->archived()->create(['name' => 'Old Pump']);
        $routine = Routine::factory()->withUser($user)->create(['name' => 'Push Day']);
        $this->createAssignedBlock($routine, $profile);

        $page = $this->profiles->pageDataFor($user);
        $archived = collect($page->archivedProfiles->all())->firstWhere('id', $profile->id);

        $this->assertNotNull($archived);
        $this->assertSame(
            [['name' => 'Push Day', 'slug' => $routine->slug]],
            $archived->assignedRoutines,
        );
    }

    #[Test]
    public function page_data_marks_archived_profiles_as_non_default_with_zero_stale(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->archived()->create(['name' => 'Old Pump']);

        $page = $this->profiles->pageDataFor($user);
        $archived = collect($page->archivedProfiles->all())->firstWhere('id', $profile->id);

        $this->assertNotNull($archived);
        $this->assertFalse($archived->isDefault);
        $this->assertSame(0, $archived->staleAssignmentCount);
        $this->assertSame([], $archived->assignedRoutines);
    }

    #[Test]
    public function set_default_rejects_another_users_custom_profile(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($owner)->create();

        $this->expectException(ExerciseProfileNotEditableException::class);

        $this->profiles->setDefault($other, $profile);
    }

    #[Test]
    public function set_default_rejects_draft_presets(): void
    {
        $user = User::factory()->create();
        $draft = ExerciseProfile::factory()->preset()->draft()->create();

        $this->expectException(ExerciseProfileNotEditableException::class);

        $this->profiles->setDefault($user, $draft);
    }

    #[Test]
    public function archive_rejects_another_users_profile(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($owner)->create();

        $this->expectException(ExerciseProfileNotEditableException::class);

        $this->profiles->archive($other, $profile);
    }

    #[Test]
    public function restore_rejects_another_users_profile(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($owner)->archived()->create();

        $this->expectException(ExerciseProfileNotEditableException::class);

        $this->profiles->restore($other, $profile);
    }

    #[Test]
    public function restore_rejects_when_a_published_profile_already_uses_the_name(): void
    {
        $user = User::factory()->create();
        ExerciseProfile::factory()->forUser($user)->create(['name' => 'Pump']);
        $archived = ExerciseProfile::factory()->forUser($user)->archived()->create(['name' => 'Pump']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('You already have a profile with that name.');

        $this->profiles->restore($user, $archived);
    }

    #[Test]
    public function delete_rejects_another_users_profile(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($owner)->create();

        $this->expectException(ExerciseProfileNotEditableException::class);

        $this->profiles->delete($other, $profile);
    }

    #[Test]
    public function assert_selectable_rejects_presets_with_a_user_id(): void
    {
        $user = User::factory()->create();
        $tainted = ExerciseProfile::factory()->preset()->create([
            'user_id' => $user->id,
        ]);

        $this->expectException(ExerciseProfileNotEditableException::class);

        $this->profiles->assertSelectable($user, $tainted);
    }

    #[Test]
    public function assert_assignable_rejects_unpublished_profiles(): void
    {
        $user = User::factory()->create();
        $draft = ExerciseProfile::factory()->preset()->draft()->create();

        $this->expectException(ExerciseProfileNotEditableException::class);

        $this->profiles->assertAssignable($user, $draft);
    }

    #[Test]
    public function assert_assignable_allows_an_archived_custom_profile(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->archived()->create();

        $this->profiles->assertAssignable($user, $profile);

        $this->assertSame(ExerciseProfileStatus::Archived, $profile->status);
    }

    #[Test]
    public function update_custom_trims_the_name(): void
    {
        $user = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($user)->create(['name' => 'Pump']);

        $updated = $this->profiles->updateCustom($user, $profile, SaveExerciseProfileData::from([
            'name' => '  Pump Day  ',
            'target_reps' => $profile->target_reps,
            'working_rest_seconds' => $profile->working_rest_seconds,
            'warm_up_steps' => $profile->warmUpStepList(),
        ]));

        $this->assertSame('Pump Day', $updated->name);
    }

    #[Test]
    public function update_custom_rejects_another_users_profile(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $profile = ExerciseProfile::factory()->forUser($owner)->create(['name' => 'Pump']);

        $this->expectException(ExerciseProfileNotEditableException::class);

        $this->profiles->updateCustom($other, $profile, SaveExerciseProfileData::from([
            'name' => 'Hijack',
            'target_reps' => $profile->target_reps,
            'working_rest_seconds' => $profile->working_rest_seconds,
            'warm_up_steps' => $profile->warmUpStepList(),
        ]));
    }

    #[Test]
    public function update_custom_rejects_a_duplicate_name(): void
    {
        $user = User::factory()->create();
        ExerciseProfile::factory()->forUser($user)->create(['name' => 'Pump Day']);
        $profile = ExerciseProfile::factory()->forUser($user)->create(['name' => 'Other']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('You already have a profile with that name.');

        $this->profiles->updateCustom($user, $profile, SaveExerciseProfileData::from([
            'name' => 'Pump Day',
            'target_reps' => $profile->target_reps,
            'working_rest_seconds' => $profile->working_rest_seconds,
            'warm_up_steps' => $profile->warmUpStepList(),
        ]));
    }

    #[Test]
    public function name_availability_rejects_ascii_case_variants(): void
    {
        $user = User::factory()->create();
        ExerciseProfile::factory()->forUser($user)->create(['name' => 'Pump Day']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('You already have a profile with that name.');

        $this->profiles->createCustom($user, SaveExerciseProfileData::from([
            'name' => 'PUMP DAY',
            'target_reps' => 8,
            'working_rest_seconds' => 90,
        ]));
    }

    #[Test]
    public function name_availability_rejects_multibyte_case_variants(): void
    {
        $user = User::factory()->create();
        ExerciseProfile::factory()->forUser($user)->create(['name' => 'äther']);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessageIsOrContains('You already have a profile with that name.');

        $this->profiles->createCustom($user, SaveExerciseProfileData::from([
            'name' => 'ÄTHER',
            'target_reps' => 8,
            'working_rest_seconds' => 90,
        ]));
    }

    private function assignedProfile(User $user): ExerciseProfile
    {
        $profile = ExerciseProfile::factory()->forUser($user)->create([
            'target_reps' => 6,
            'working_rest_seconds' => 120,
            'warm_up_steps' => [['percent' => 50, 'reps' => 5]],
        ]);
        $routine = Routine::factory()->withUser($user)->create();
        $this->createAssignedBlock($routine, $profile);

        return $profile;
    }

    private function staleCountFor(User $user, ExerciseProfile $profile): int
    {
        $page = $this->profiles->pageDataFor($user);
        $match = collect($page->profiles->all())->firstWhere('id', $profile->id);

        $this->assertNotNull($match);

        return $match->staleAssignmentCount;
    }

    private function assignedRoutineCountFor(User $user, ExerciseProfile $profile): int
    {
        $page = $this->profiles->pageDataFor($user);
        $match = collect($page->profiles->all())->firstWhere('id', $profile->id);

        $this->assertNotNull($match);

        return count($match->assignedRoutines);
    }

    private function createSharedOnlyBlock(Routine $routine, ExerciseProfile $profile): RoutineBlock
    {
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => $routine->blocks()->count() + 1,
            'shared_exercise_profile_id' => $profile->id,
            'shared_profile_fingerprint' => $profile->recipe()->sharedFingerprint(),
        ]);
        $exercise = Exercise::factory()->create();
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => $exercise->id,
            'position' => 1,
            'working_weight_g' => 60000,
            'prescribed_reps' => 6,
            'exercise_profile_id' => null,
            'exercise_profile_fingerprint' => null,
        ]);

        return $block;
    }

    private function createAssignedBlock(
        Routine $routine,
        ExerciseProfile $profile,
        bool $customExercise = false,
    ): RoutineBlock {
        $block = RoutineBlock::create([
            'routine_id' => $routine->id,
            'position' => $routine->blocks()->count() + 1,
            'shared_exercise_profile_id' => $customExercise ? null : $profile->id,
            'shared_profile_fingerprint' => $customExercise ? null : $profile->recipe()->sharedFingerprint(),
        ]);
        $exercise = Exercise::factory()->create();
        RoutineBlockExercise::create([
            'routine_block_id' => $block->id,
            'exercise_id' => $exercise->id,
            'position' => 1,
            'working_weight_g' => 60000,
            'prescribed_reps' => 6,
            'exercise_profile_id' => $customExercise ? null : $profile->id,
            'exercise_profile_fingerprint' => $customExercise ? null : $profile->recipe()->fingerprint(),
        ]);

        return $block;
    }
}
