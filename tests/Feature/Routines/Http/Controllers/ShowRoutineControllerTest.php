<?php

namespace Tests\Feature\Routines\Http\Controllers;

use App\Exercises\Enums\ExerciseEquipment;
use App\Exercises\Models\Exercise;
use App\Routines\Data\Editor\SyncRoutineData;
use App\Routines\Models\Routine;
use App\Routines\Services\RoutineEditorService;
use App\Users\Services\PlateProfileService;
use Database\Seeders\ExerciseProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\Test;
use Tests\Helpers\RoutineEditorPayload;
use Tests\Helpers\UserHelper;
use Tests\TestCase;

class ShowRoutineControllerTest extends TestCase
{
    use RefreshDatabase;
    use UserHelper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedUsers(false);
        $this->seed(ExerciseProfileSeeder::class);
    }

    #[Test]
    public function it_renders_the_summary_for_the_owner(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create(['name' => 'Summary Routine']);
        $exercise = Exercise::factory()->create([
            'name' => 'Bench Press',
            'equipment' => ExerciseEquipment::Barbell,
        ]);

        $this->syncBlock($routine, $exercise->id, ['working_weight_kg' => 100]);

        $response = $this->actingAs($this->user)->get(route('routines.show', $routine->fresh()));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page): Assert => $page
            ->component('routines/Show')
            ->where('routine.name', 'Summary Routine')
            ->has('routine.blocks', 1)
            ->where('routine.blocks.0.exercises.0.name', 'Bench Press')
            ->where('routine.blocks.0.exercises.0.is_timed', false)
            ->where('routine.blocks.0.exercises.0.prescribed_reps', 6)
            ->where('routine.blocks.0.working.set_count', 3)
            ->where('routine.blocks.0.warm_up', null));
    }

    #[Test]
    public function it_computes_warm_up_loads_from_the_working_weight_and_plate_profile(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create(['name' => 'Warm-Up Routine']);
        $exercise = Exercise::factory()->create([
            'name' => 'Squat',
            'equipment' => ExerciseEquipment::Barbell,
        ]);

        $this->syncBlock($routine, $exercise->id, [
            'working_weight_kg' => 100,
            'warm_up' => [
                'set_count' => 2,
                'rest_seconds' => 60,
                'steps' => [
                    ['mode' => 'bar', 'reps' => 10],
                    ['mode' => 'percent', 'percent' => 50, 'reps' => 5],
                ],
            ],
        ]);

        $barKg = app(PlateProfileService::class)->defaultBarWeightG($this->user) / 1000;

        $response = $this->actingAs($this->user)->get(route('routines.show', $routine->fresh()));

        $response->assertOk();
        $response->assertInertia(function (Assert $page) use ($barKg): void {
            $page->component('routines/Show');

            $steps = $page->toArray()['props']['routine']['blocks'][0]['warm_up']['steps'];

            $this->assertCount(2, $steps);
            $this->assertSame('bar', $steps[0]['mode']);
            $this->assertEqualsWithDelta($barKg, $steps[0]['load_kg'], 0.001);
            $this->assertSame('percent', $steps[1]['mode']);
            $this->assertSame(50, $steps[1]['percent']);
            $this->assertEqualsWithDelta(50.0, $steps[1]['load_kg'], 0.001);
        });
    }

    #[Test]
    public function it_allows_an_admin_to_open_the_summary(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create();

        $response = $this->actingAs($this->adminUser)->get(route('routines.show', $routine));

        $response->assertOk();
        $response->assertInertia(fn (Assert $page): Assert => $page->component('routines/Show'));
    }

    #[Test]
    public function it_does_not_allow_users_to_view_another_users_routine(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create();

        $response = $this->actingAs($this->secondUser)->get(route('routines.show', $routine));

        $response
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error', 'Routine not found. Check the URL and try again.');
    }

    #[Test]
    public function guests_are_redirected_to_login(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create();

        $this->get(route('routines.show', $routine))->assertRedirect(route('login'));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function syncBlock(Routine $routine, int $exerciseId, array $overrides = []): void
    {
        app(RoutineEditorService::class)->sync($routine, SyncRoutineData::from([
            'name' => $routine->getName(),
            'blocks' => [
                RoutineEditorPayload::block($exerciseId, $overrides),
            ],
        ]));
    }
}
