<?php

namespace Tests\Feature\Routines\Http\Controllers;

use App\Exercises\Enums\ExerciseEquipment;
use App\Exercises\Models\Exercise;
use App\Routines\Models\Routine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Helpers\UserHelper;
use Tests\TestCase;

class EditRoutineControllerTest extends TestCase
{
    use RefreshDatabase;
    use UserHelper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedUsers(false);
    }

    #[Test]
    public function editor_page_exposes_the_users_dumbbell_rack(): void
    {
        $this->actingAs($this->user)->put(route('training.dumbbells.update'), [
            'weights' => [
                ['weight_g' => 5000],
                ['weight_g' => 2500],
            ],
        ]);

        $routine = Routine::factory()->withUser($this->user)->create();

        $this->actingAs($this->user)
            ->get(route('routines.edit', $routine))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('routines/Edit')
                ->where('dumbbell_inventory.weights_g', [2500, 5000]));
    }

    #[Test]
    public function editor_page_sends_equipment_with_each_exercise_option(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create();
        $dumbbell = Exercise::factory()->custom($this->user)->dumbbell()->create([
            'name' => 'Rack Curl',
            'slug' => 'rack-curl',
        ]);
        $machine = Exercise::factory()->custom($this->user)->create([
            'name' => 'Rack Pull',
            'slug' => 'rack-pull',
            'equipment' => ExerciseEquipment::Machine,
        ]);

        $this->actingAs($this->user)
            ->get(route('routines.edit', $routine))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('routines/Edit')
                ->loadDeferredProps(fn ($page) => $page
                    ->where(
                        'exercises',
                        function (mixed $exercises) use ($dumbbell, $machine): bool {
                            $rows = collect(is_iterable($exercises) ? $exercises : []);

                            return $rows->contains(fn (mixed $row): bool => is_array($row)
                                    && ($row['id'] ?? null) === $dumbbell->id
                                    && ($row['equipment'] ?? null) === 'dumbbell')
                                && $rows->contains(fn (mixed $row): bool => is_array($row)
                                    && ($row['id'] ?? null) === $machine->id
                                    && ($row['equipment'] ?? null) === 'machine');
                        },
                    )));
    }
}
