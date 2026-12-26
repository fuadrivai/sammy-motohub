<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BranchCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_update_and_delete_branch(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/branches', [
                'code' => 'BR-01',
                'name' => 'Cabang Utama',
                'address' => 'Jl. Raya Utama',
                'is_active' => true,
            ])
            ->assertRedirect();

        $branch = Branch::where('code', 'BR-01')->firstOrFail();

        $this->actingAs($user)
            ->put('/branches/'.$branch->id, [
                'code' => 'BR-01',
                'name' => 'Cabang Utama Baru',
                'address' => 'Jl. Raya Baru',
                'is_active' => false,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('branches', [
            'id' => $branch->id,
            'name' => 'Cabang Utama Baru',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->delete('/branches/'.$branch->id)
            ->assertRedirect(route('branches.index'));

        $this->assertDatabaseMissing('branches', ['id' => $branch->id]);
    }

    public function test_branch_index_requires_authentication(): void
    {
        $this->get('/branches')->assertRedirect(route('login'));
    }
}
