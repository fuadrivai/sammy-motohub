<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Location;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocationCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_update_and_delete_location(): void
    {
        $user = User::factory()->create();
        $branch = Branch::create([
            'code' => 'BR-01',
            'name' => 'Cabang Utama',
            'address' => 'Jakarta',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->post('/locations', [
                'branch_id' => $branch->id,
                'code' => 'WH-01',
                'name' => 'Central Warehouse',
                'type' => 'warehouse',
                'is_active' => true,
            ])
            ->assertRedirect();

        $location = Location::where('code', 'WH-01')->firstOrFail();

        $this->actingAs($user)
            ->put('/locations/'.$location->id, [
                'branch_id' => $branch->id,
                'code' => 'WH-01',
                'name' => 'Gudang Pusat',
                'type' => 'warehouse',
                'is_active' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('locations', [
            'id' => $location->id,
            'name' => 'Gudang Pusat',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->delete('/locations/'.$location->id)
            ->assertRedirect(route('locations.index'));

        $this->assertDatabaseMissing('locations', ['id' => $location->id]);
    }

    public function test_location_index_requires_authentication(): void
    {
        $this->get('/locations')->assertRedirect(route('login'));
    }
}
