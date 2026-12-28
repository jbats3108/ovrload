<?php

namespace Tests\Feature\Exercises;

use App\Exercises\Data\StoreExerciseAliasData;
use App\Exercises\Exceptions\ExerciseAliasException;
use App\Exercises\Models\Exercise;
use App\Exercises\Models\ExerciseAlias;
use App\Exercises\Services\ExerciseAliasService;
use App\Exercises\Support\ExerciseAliasMap;
use App\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ExerciseAliasServiceTest extends TestCase
{
    use RefreshDatabase;

    private ExerciseAliasService $service;

    private User $user;

    private User $otherUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->service = app(ExerciseAliasService::class);
        $this->user = User::factory()->create();
        $this->otherUser = User::factory()->create();
    }

    #[Test]
    public function it_links_two_exercises_for_the_user(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');

        $alias = $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: $backSquat->id,
        ));

        $this->assertDatabaseHas('exercise_aliases', [
            'id' => $alias->id,
            'user_id' => $this->user->id,
            'source_exercise_id' => $squat->id,
            'target_exercise_id' => $backSquat->id,
        ]);
        $this->assertSame([$squat->id => $backSquat->id], $this->service->edgesFor($this->user));
    }

    #[Test]
    public function it_rejects_linking_an_exercise_to_itself(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->expectException(ExerciseAliasException::class);
        $this->expectExceptionMessageIsOrContains(ExerciseAliasService::SAME_EXERCISE_ERROR);

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: $squat->id,
        ));
    }

    #[Test]
    public function it_rejects_a_second_target_for_the_same_source(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');
        $hackSquat = $this->sharedExercise('Hack Squat', 'hack-squat');

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: $backSquat->id,
        ));

        $this->expectException(ExerciseAliasException::class);
        $this->expectExceptionMessageIsOrContains(ExerciseAliasService::DUPLICATE_SOURCE_ERROR);

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: $hackSquat->id,
        ));
    }

    #[Test]
    public function it_rejects_a_direct_cycle(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: $backSquat->id,
        ));

        $this->expectException(ExerciseAliasException::class);
        $this->expectExceptionMessageIsOrContains(ExerciseAliasService::CYCLE_ERROR);

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $backSquat->id,
            targetExerciseId: $squat->id,
        ));
    }

    #[Test]
    public function it_rejects_a_cycle_through_a_chain(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');
        $hackSquat = $this->sharedExercise('Hack Squat', 'hack-squat');

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: $backSquat->id,
        ));
        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $backSquat->id,
            targetExerciseId: $hackSquat->id,
        ));

        $this->expectException(ExerciseAliasException::class);
        $this->expectExceptionMessageIsOrContains(ExerciseAliasService::CYCLE_ERROR);

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $hackSquat->id,
            targetExerciseId: $squat->id,
        ));
    }

    #[Test]
    public function it_accepts_a_chain_that_does_not_cycle(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');
        $hackSquat = $this->sharedExercise('Hack Squat', 'hack-squat');

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: $backSquat->id,
        ));
        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $backSquat->id,
            targetExerciseId: $hackSquat->id,
        ));

        $this->assertSame(
            [$squat->id => $backSquat->id, $backSquat->id => $hackSquat->id],
            $this->service->edgesFor($this->user),
        );
    }

    #[Test]
    public function it_rejects_an_exercise_owned_by_another_user(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $theirCustom = Exercise::factory()->custom($this->otherUser)->create([
            'name' => 'Their Squat Machine',
            'slug' => 'their-squat-machine',
        ]);

        $this->expectException(ExerciseAliasException::class);
        $this->expectExceptionMessageIsOrContains(ExerciseAliasService::UNKNOWN_EXERCISE_ERROR);

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: $theirCustom->id,
        ));
    }

    #[Test]
    public function it_accepts_the_users_own_custom_exercise(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $custom = Exercise::factory()->custom($this->user)->create([
            'name' => 'My Squat',
            'slug' => 'my-squat',
        ]);

        $alias = $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: $custom->id,
        ));

        $this->assertSame($custom->id, $alias->target_exercise_id);
    }

    #[Test]
    public function it_rejects_an_unknown_exercise(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->expectException(ExerciseAliasException::class);
        $this->expectExceptionMessageIsOrContains(ExerciseAliasService::UNKNOWN_EXERCISE_ERROR);

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: 987654,
        ));
    }

    #[Test]
    public function it_only_deletes_its_own_alias(): void
    {
        $theirAlias = $this->aliasFor($this->otherUser, 'their-squat', 'their-back-squat');

        $this->expectException(ExerciseAliasException::class);
        $this->expectExceptionMessageIsOrContains(ExerciseAliasService::UNKNOWN_EXERCISE_ERROR);

        try {
            $this->service->delete($this->user, $theirAlias);
        } finally {
            $this->assertDatabaseHas('exercise_aliases', ['id' => $theirAlias->id]);
        }
    }

    #[Test]
    public function it_deletes_an_alias_without_touching_the_exercises(): void
    {
        $alias = $this->aliasFor($this->user, 'barbell-squat', 'back-squat');

        $this->service->delete($this->user, $alias);

        $this->assertDatabaseMissing('exercise_aliases', ['id' => $alias->id]);
        $this->assertDatabaseHas('exercises', ['slug' => 'barbell-squat']);
        $this->assertDatabaseHas('exercises', ['slug' => 'back-squat']);
    }

    #[Test]
    public function it_walks_contributing_sources_transitively(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');
        $hackSquat = $this->sharedExercise('Hack Squat', 'hack-squat');

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: $backSquat->id,
        ));
        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $backSquat->id,
            targetExerciseId: $hackSquat->id,
        ));

        $map = $this->service->mapFor($this->user);

        $this->assertEqualsCanonicalizing([$backSquat->id, $squat->id], $map->contributingSourcesFor($hackSquat->id));
        $this->assertSame([$squat->id], $map->contributingSourcesFor($backSquat->id));
        $this->assertSame([], $map->contributingSourcesFor($squat->id));
    }

    #[Test]
    public function it_is_cycle_safe_when_rows_already_contain_a_cycle(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');

        ExerciseAlias::create([
            'user_id' => $this->user->id,
            'source_exercise_id' => $squat->id,
            'target_exercise_id' => $backSquat->id,
        ]);
        ExerciseAlias::create([
            'user_id' => $this->user->id,
            'source_exercise_id' => $backSquat->id,
            'target_exercise_id' => $squat->id,
        ]);

        $map = $this->service->mapFor($this->user);

        $this->assertSame([$backSquat->id], $map->contributingSourcesFor($squat->id));
        $this->assertSame([$squat->id], $map->contributingSourcesFor($backSquat->id));
    }

    #[Test]
    public function it_lists_aliases_with_exercise_names(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');

        $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $squat->id,
            targetExerciseId: $backSquat->id,
        ));

        $payload = $this->service->payloadFor($this->user);

        $this->assertCount(1, $payload);
        $this->assertSame('Barbell Squat', $payload[0]->sourceExerciseName);
        $this->assertSame('Back Squat', $payload[0]->targetExerciseName);
    }

    #[Test]
    public function it_scopes_aliases_to_the_owner(): void
    {
        $this->aliasFor($this->user, 'barbell-squat', 'back-squat');
        $this->aliasFor($this->otherUser, 'their-squat', 'their-back-squat');

        $this->assertCount(1, $this->service->payloadFor($this->user));
        $this->assertCount(1, $this->service->payloadFor($this->otherUser));
    }

    #[Test]
    public function deleting_the_account_removes_aliases_before_its_custom_exercises(): void
    {
        $custom = Exercise::factory()->custom($this->user)->create([
            'name' => 'My Squat',
            'slug' => 'my-squat',
        ]);
        $shared = $this->sharedExercise('Back Squat', 'back-squat');

        $alias = $this->service->create($this->user, new StoreExerciseAliasData(
            sourceExerciseId: $custom->id,
            targetExerciseId: $shared->id,
        ));

        $this->user->delete();

        $this->assertDatabaseMissing('exercise_aliases', ['id' => $alias->id]);
        $this->assertDatabaseMissing('exercises', ['id' => $custom->id]);
        $this->assertDatabaseHas('exercises', ['id' => $shared->id]);
    }

    #[Test]
    public function the_alias_map_is_empty_by_default(): void
    {
        $map = ExerciseAliasMap::fromEdges([]);

        $this->assertSame([], $map->contributingSourcesFor(1));
        $this->assertSame([], $map->edges());
    }

    private function sharedExercise(string $name, string $slug): Exercise
    {
        return Exercise::factory()->shared()->create([
            'name' => $name,
            'slug' => $slug,
        ]);
    }

    private function aliasFor(User $user, string $sourceSlug, string $targetSlug): ExerciseAlias
    {
        $source = $this->sharedExercise($sourceSlug, $sourceSlug);
        $target = $this->sharedExercise($targetSlug, $targetSlug);

        return $this->service->create($user, new StoreExerciseAliasData(
            sourceExerciseId: $source->id,
            targetExerciseId: $target->id,
        ));
    }
}
