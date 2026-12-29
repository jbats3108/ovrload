<?php

namespace Tests\Feature\Routines\Http\Controllers;

use App\Exercises\Enums\ExerciseEquipment;
use App\Exercises\Models\Exercise;
use App\Routines\Models\Routine;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\Attributes\Test;
use Tests\Helpers\CreatesFinishedWorkoutHistory;
use Tests\Helpers\UserHelper;
use Tests\TestCase;

class EditRoutineControllerTest extends TestCase
{
    use CreatesFinishedWorkoutHistory;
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

    #[Test]
    public function editor_page_sends_the_last_achieved_set_per_exercise_option(): void
    {
        $routine = Routine::factory()->withUser($this->user)->create();
        $squat = Exercise::factory()->shared()->create([
            'name' => 'Back Squat',
            'slug' => 'back-squat',
        ]);
        $untouched = Exercise::factory()->shared()->create([
            'name' => 'Bench Press',
            'slug' => 'barbell-bench-press',
        ]);

        $this->recordFinishedWorkout(
            $this->user,
            $squat,
            [['weight_g' => 140000, 'reps' => 5]],
            Carbon::parse('2026-01-12 18:00:00'),
            routineName: 'Barbell Strength',
        );

        $this->actingAs($this->user)
            ->get(route('routines.edit', $routine))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('routines/Edit')
                ->loadDeferredProps(fn ($page) => $page->where(
                    'exercises',
                    function (mixed $exercises) use ($squat, $untouched): bool {
                        $rows = collect(is_iterable($exercises) ? $exercises : []);
                        $squatRow = $rows->first(fn (mixed $row): bool => is_array($row) && ($row['id'] ?? null) === $squat->id);
                        $untouchedRow = $rows->first(fn (mixed $row): bool => is_array($row) && ($row['id'] ?? null) === $untouched->id);

                        return is_array($squatRow)
                            && (float) ($squatRow['last_weight_kg'] ?? 0) === 140.0
                            && ($squatRow['last_reps'] ?? null) === 5
                            && ($squatRow['last_routine_name'] ?? null) === 'Barbell Strength'
                            && ($squatRow['via_exercise_name'] ?? null) === null
                            && is_array($untouchedRow)
                            && ($untouchedRow['last_weight_kg'] ?? null) === null;
                    },
                )));
    }
}
