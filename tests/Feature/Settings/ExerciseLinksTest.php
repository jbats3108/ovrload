<?php

namespace Tests\Feature\Settings;

use App\Exercises\Models\Exercise;
use App\Exercises\Models\ExerciseAlias;
use App\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Helpers\UserHelper;
use Tests\TestCase;

class ExerciseLinksTest extends TestCase
{
    use RefreshDatabase;
    use UserHelper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedUsers(false);
    }

    #[Test]
    public function training_page_exposes_an_empty_link_list_by_default(): void
    {
        $this->actingAs($this->user)
            ->get(route('training.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('settings/Training')
                ->where('exercise_links', []));

        $this->assertSame(0, ExerciseAlias::query()->count());
    }

    #[Test]
    public function it_creates_a_link_and_exposes_it_on_the_training_page(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');

        $this->actingAs($this->user)
            ->post(route('exercise-links.store'), [
                'source_exercise_id' => $squat->id,
                'target_exercise_id' => $backSquat->id,
            ])
            ->assertRedirect(route('training.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('exercise_aliases', [
            'user_id' => $this->user->id,
            'source_exercise_id' => $squat->id,
            'target_exercise_id' => $backSquat->id,
        ]);

        $this->actingAs($this->user)
            ->get(route('training.edit'))
            ->assertInertia(fn ($page) => $page
                ->where('exercise_links.0.source_exercise_name', 'Barbell Squat')
                ->where('exercise_links.0.target_exercise_name', 'Back Squat'));
    }

    #[Test]
    public function it_rejects_linking_an_exercise_to_itself(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->actingAs($this->user)
            ->from(route('training.edit'))
            ->post(route('exercise-links.store'), [
                'source_exercise_id' => $squat->id,
                'target_exercise_id' => $squat->id,
            ])
            ->assertRedirect(route('training.edit'))
            ->assertSessionHasErrors('target_exercise_id');

        $this->assertSame(0, ExerciseAlias::query()->count());
    }

    #[Test]
    public function it_rejects_a_second_target_for_the_same_source(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');
        $hackSquat = $this->sharedExercise('Hack Squat', 'hack-squat');

        $this->link($squat, $backSquat);

        $this->actingAs($this->user)
            ->from(route('training.edit'))
            ->post(route('exercise-links.store'), [
                'source_exercise_id' => $squat->id,
                'target_exercise_id' => $hackSquat->id,
            ])
            ->assertSessionHasErrors('source_exercise_id');

        $this->assertSame(1, ExerciseAlias::query()->count());
    }

    #[Test]
    public function it_rejects_a_link_that_would_cycle(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');

        $this->link($squat, $backSquat);

        $this->actingAs($this->user)
            ->from(route('training.edit'))
            ->post(route('exercise-links.store'), [
                'source_exercise_id' => $backSquat->id,
                'target_exercise_id' => $squat->id,
            ])
            ->assertSessionHasErrors('source_exercise_id');

        $this->assertSame(1, ExerciseAlias::query()->count());
    }

    #[Test]
    public function it_removes_a_link(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');
        $alias = $this->link($squat, $backSquat);

        $this->actingAs($this->user)
            ->delete(route('exercise-links.delete', $alias))
            ->assertRedirect(route('training.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('exercise_aliases', ['id' => $alias->id]);
    }

    #[Test]
    public function it_does_not_remove_another_users_link(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');
        $alias = $this->link($squat, $backSquat, $this->secondUser);

        $this->actingAs($this->user)
            ->delete(route('exercise-links.delete', $alias))
            ->assertForbidden();

        $this->assertDatabaseHas('exercise_aliases', ['id' => $alias->id]);
    }

    #[Test]
    public function it_rejects_an_exercise_owned_by_another_user(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $theirs = Exercise::factory()->custom($this->secondUser)->create([
            'name' => 'Their Squat',
            'slug' => 'their-squat',
        ]);

        $this->actingAs($this->user)
            ->from(route('training.edit'))
            ->post(route('exercise-links.store'), [
                'source_exercise_id' => $squat->id,
                'target_exercise_id' => $theirs->id,
            ])
            ->assertSessionHasErrors('source_exercise_id');

        $this->assertSame(0, ExerciseAlias::query()->count());
    }

    #[Test]
    public function guests_are_redirected_from_the_link_routes(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');
        $backSquat = $this->sharedExercise('Back Squat', 'back-squat');

        $this->post(route('exercise-links.store'), [
            'source_exercise_id' => $squat->id,
            'target_exercise_id' => $backSquat->id,
        ])->assertRedirect(route('login'));
    }

    #[Test]
    public function training_page_loads_the_exercise_catalog_for_the_link_picker(): void
    {
        $squat = $this->sharedExercise('Barbell Squat', 'barbell-squat');

        $this->actingAs($this->user)
            ->get(route('training.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('settings/Training')
                ->loadDeferredProps(fn ($page) => $page->where(
                    'exercises',
                    function (mixed $exercises) use ($squat): bool {
                        $rows = collect(is_iterable($exercises) ? $exercises : []);

                        return $rows->contains(fn (mixed $row): bool => is_array($row)
                            && ($row['id'] ?? null) === $squat->id
                            && ($row['name'] ?? null) === 'Barbell Squat');
                    },
                )));
    }

    private function sharedExercise(string $name, string $slug): Exercise
    {
        return Exercise::factory()->shared()->create([
            'name' => $name,
            'slug' => $slug,
        ]);
    }

    private function link(Exercise $source, Exercise $target, ?User $user = null): ExerciseAlias
    {
        $owner = $user ?? $this->user;

        return ExerciseAlias::create([
            'user_id' => $owner->id,
            'source_exercise_id' => $source->id,
            'target_exercise_id' => $target->id,
        ]);
    }
}
