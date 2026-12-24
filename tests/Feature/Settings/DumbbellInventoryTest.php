<?php

namespace Tests\Feature\Settings;

use App\Users\Models\DumbbellInventory;
use App\Users\Models\DumbbellInventoryWeight;
use App\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\Test;
use Tests\Helpers\UserHelper;
use Tests\TestCase;

class DumbbellInventoryTest extends TestCase
{
    use RefreshDatabase;
    use UserHelper;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedUsers(false);
    }

    #[Test]
    public function training_page_exposes_an_empty_dumbbell_rack_by_default(): void
    {
        $this->actingAs($this->user)
            ->get(route('training.edit'))
            ->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('settings/Training')
                ->where('dumbbell_inventory.weights_g', []));

        $this->assertSame(0, DumbbellInventory::query()->count());
    }

    #[Test]
    public function it_saves_the_rack_in_ascending_order(): void
    {
        $this->actingAs($this->user)
            ->put(route('training.dumbbells.update'), [
                'weights' => [
                    ['weight_g' => 5000],
                    ['weight_g' => 500],
                    ['weight_g' => 1000],
                ],
            ])
            ->assertRedirect(route('training.edit'))
            ->assertSessionHas('success');

        $this->assertSame(
            [500, 1000, 5000],
            DumbbellInventoryWeight::query()->orderBy('position')->pluck('weight_g')->all(),
        );

        $this->actingAs($this->user)
            ->get(route('training.edit'))
            ->assertInertia(fn ($page) => $page
                ->where('dumbbell_inventory.weights_g', [500, 1000, 5000]));
    }

    #[Test]
    public function it_replaces_the_previous_rack_on_save(): void
    {
        $this->actingAs($this->user)->put(route('training.dumbbells.update'), [
            'weights' => [['weight_g' => 1000], ['weight_g' => 2000]],
        ]);

        $this->actingAs($this->user)->put(route('training.dumbbells.update'), [
            'weights' => [['weight_g' => 30000]],
        ]);

        $this->assertSame([30000], DumbbellInventoryWeight::query()->pluck('weight_g')->all());
    }

    #[Test]
    public function it_rejects_duplicate_weights(): void
    {
        $this->actingAs($this->user)
            ->from(route('training.edit'))
            ->put(route('training.dumbbells.update'), [
                'weights' => [
                    ['weight_g' => 1000],
                    ['weight_g' => 1000],
                ],
            ])
            ->assertRedirect(route('training.edit'))
            ->assertSessionHasErrors('weights');

        $this->assertSame(0, DumbbellInventory::query()->count());
    }

    #[Test]
    public function it_clears_the_rack_when_weights_are_omitted(): void
    {
        $this->actingAs($this->user)->put(route('training.dumbbells.update'), [
            'weights' => [['weight_g' => 2500]],
        ]);

        $this->actingAs($this->user)
            ->put(route('training.dumbbells.update'))
            ->assertRedirect(route('training.edit'));

        $this->assertSame(0, DumbbellInventoryWeight::query()->count());

        $this->actingAs($this->user)
            ->get(route('training.edit'))
            ->assertInertia(fn ($page) => $page->where('dumbbell_inventory.weights_g', []));
    }

    #[Test]
    public function it_only_touches_the_acting_users_rack(): void
    {
        $this->actingAs($this->secondUser)->put(route('training.dumbbells.update'), [
            'weights' => [['weight_g' => 7500]],
        ]);

        $this->actingAs($this->user)->put(route('training.dumbbells.update'), [
            'weights' => [['weight_g' => 20000]],
        ]);

        $other = $this->secondUser->dumbbellInventory()->firstOrFail();

        $this->assertSame([7500], $other->weights()->pluck('weight_g')->all());
        $this->assertSame(2, DumbbellInventory::query()->count());
    }

    #[Test]
    public function it_rejects_an_out_of_range_weight(): void
    {
        $this->actingAs($this->user)
            ->from(route('training.edit'))
            ->put(route('training.dumbbells.update'), [
                'weights' => [['weight_g' => 0]],
            ])
            ->assertSessionHasErrors('weights.0.weight_g');

        $this->assertSame(0, DumbbellInventory::query()->count());
    }

    #[Test]
    public function guests_are_redirected_from_the_rack_update(): void
    {
        $this->put(route('training.dumbbells.update'), [
            'weights' => [['weight_g' => 1000]],
        ])->assertRedirect(route('login'));
    }

    #[Test]
    public function deleting_the_account_removes_the_rack(): void
    {
        $user = User::factory()->create([
            'email' => 'rack-owner@example.com',
            'password' => 'password',
        ]);

        $inventory = DumbbellInventory::create([
            'user_id' => $user->id,
            'name' => DumbbellInventory::DEFAULT_NAME,
        ]);
        DumbbellInventoryWeight::create([
            'dumbbell_inventory_id' => $inventory->id,
            'weight_g' => 2500,
            'position' => 0,
        ]);

        $this->actingAs($user)
            ->delete('/settings/profile', ['password' => 'password'])
            ->assertRedirect('/');

        $this->assertDatabaseMissing('dumbbell_inventories', ['id' => $inventory->id]);
        $this->assertDatabaseMissing('dumbbell_inventory_weights', ['dumbbell_inventory_id' => $inventory->id]);
    }
}
