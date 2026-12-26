<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_create_users_with_each_available_role(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $branch = $this->createBranch('CREATE');
        $roleAssignments = [
            [User::ROLE_SUPERADMIN, null],
            [User::ROLE_BRANCH_ADMIN, $branch->id],
            [User::ROLE_SALES, $branch->id],
            [User::ROLE_DIRECTOR, null],
            [User::ROLE_OWNER, null],
        ];

        foreach ($roleAssignments as $index => [$role, $branchId]) {
            $this->actingAs($superadmin)
                ->post(route('users.store'), [
                    'name' => 'User '.$role,
                    'email' => $role.'-'.$index.'@example.test',
                    'role' => $role,
                    'branch_id' => $branchId,
                    'password' => 'strong-password-123',
                    'password_confirmation' => 'strong-password-123',
                ])
                ->assertRedirectToRoute('users.index');
        }

        $this->assertDatabaseCount('users', 6);
        $this->assertDatabaseHas('users', [
            'email' => 'branch_admin-1@example.test',
            'role' => User::ROLE_BRANCH_ADMIN,
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'director-3@example.test',
            'role' => User::ROLE_DIRECTOR,
            'branch_id' => null,
        ]);
        $this->assertDatabaseHas('users', [
            'email' => 'owner-4@example.test',
            'role' => User::ROLE_OWNER,
            'branch_id' => null,
        ]);
    }

    public function test_branch_admin_only_sees_and_creates_sales_users_in_own_branch(): void
    {
        $branch = $this->createBranch('OWN');
        $otherBranch = $this->createBranch('OTHER');
        $branchAdmin = User::factory()->create([
            'role' => User::ROLE_BRANCH_ADMIN,
            'branch_id' => $branch->id,
        ]);
        $ownSales = User::factory()->create([
            'name' => 'Sales Cabang Sendiri',
            'email' => 'own.sales@example.test',
            'role' => User::ROLE_SALES,
            'branch_id' => $branch->id,
        ]);
        User::factory()->create([
            'name' => 'Sales Cabang Lain',
            'email' => 'other.sales@example.test',
            'role' => User::ROLE_SALES,
            'branch_id' => $otherBranch->id,
        ]);

        $this->actingAs($branchAdmin)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee($ownSales->email)
            ->assertSee('User & Role', false)
            ->assertSee('Manajemen User')
            ->assertDontSee('Role & Permission')
            ->assertDontSee('other.sales@example.test');

        $this->actingAs($branchAdmin)
            ->post(route('users.store'), [
                'name' => 'Sales Baru',
                'email' => 'new.sales@example.test',
                'role' => User::ROLE_SALES,
                'branch_id' => $branch->id,
                'password' => 'strong-password-123',
                'password_confirmation' => 'strong-password-123',
            ])
            ->assertRedirectToRoute('users.index');

        $this->assertDatabaseHas('users', [
            'email' => 'new.sales@example.test',
            'role' => User::ROLE_SALES,
            'branch_id' => $branch->id,
        ]);

        $this->actingAs($branchAdmin)
            ->post(route('users.store'), [
                'name' => 'Sales Cabang Lain',
                'email' => 'forged.branch@example.test',
                'role' => User::ROLE_SALES,
                'branch_id' => $otherBranch->id,
                'password' => 'strong-password-123',
                'password_confirmation' => 'strong-password-123',
            ])
            ->assertSessionHasErrors('branch_id');

        $this->actingAs($branchAdmin)
            ->post(route('users.store'), [
                'name' => 'Admin Palsu',
                'email' => 'forged.admin@example.test',
                'role' => User::ROLE_SUPERADMIN,
                'password' => 'strong-password-123',
                'password_confirmation' => 'strong-password-123',
            ])
            ->assertSessionHasErrors('role');

        $this->actingAs($branchAdmin)
            ->get(route('users.edit', User::where('email', 'other.sales@example.test')->firstOrFail()))
            ->assertNotFound();
    }

    public function test_sales_users_cannot_access_user_management_and_directors_are_read_only(): void
    {
        $branch = $this->createBranch('ACCESS');
        $sales = User::factory()->create([
            'role' => User::ROLE_SALES,
            'branch_id' => $branch->id,
        ]);
        $director = User::factory()->create(['role' => User::ROLE_DIRECTOR]);
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);

        $this->actingAs($sales)
            ->get(route('users.index'))
            ->assertForbidden();

        foreach ([$director, $owner] as $executive) {
            $this->actingAs($executive)
                ->get(route('dashboard'))
                ->assertOk();

            $this->actingAs($executive)
                ->get(route('sales-ranking.index'))
                ->assertOk();

            $this->actingAs($executive)
                ->get(route('users.index'))
                ->assertForbidden();

            $this->actingAs($executive)
                ->get(route('sales-leads.index'))
                ->assertForbidden();
        }
    }

    public function test_users_cannot_deactivate_their_own_account(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);

        $this->actingAs($superadmin)
            ->patch(route('users.toggle', $superadmin))
            ->assertForbidden();

        $this->assertDatabaseHas('users', [
            'id' => $superadmin->id,
            'is_active' => true,
        ]);
    }

    public function test_superadmin_can_change_a_users_role_and_clear_branch_assignment(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $branch = $this->createBranch('PROMOTE');
        $sales = User::factory()->create([
            'role' => User::ROLE_SALES,
            'branch_id' => $branch->id,
        ]);

        $this->actingAs($superadmin)
            ->put(route('users.update', $sales), [
                'name' => $sales->name,
                'email' => $sales->email,
                'role' => User::ROLE_DIRECTOR,
                'branch_id' => '',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirectToRoute('users.index');

        $this->assertDatabaseHas('users', [
            'id' => $sales->id,
            'role' => User::ROLE_DIRECTOR,
            'branch_id' => null,
        ]);
    }

    public function test_admin_can_deactivate_and_reactivate_an_account_and_inactive_user_cannot_login(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $sales = User::factory()->create([
            'email' => 'deactivate.sales@example.test',
            'role' => User::ROLE_SALES,
            'password' => Hash::make('sales-password-123'),
        ]);

        $this->actingAs($superadmin)
            ->patch(route('users.toggle', $sales))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $sales->id,
            'is_active' => false,
        ]);

        $this->post(route('logout'))->assertRedirectToRoute('login');
        $this->post('/login', [
            'email' => $sales->email,
            'password' => 'sales-password-123',
        ])->assertSessionHasErrors('email');

        $this->actingAs($superadmin)
            ->patch(route('users.toggle', $sales))
            ->assertRedirect();

        $this->assertDatabaseHas('users', [
            'id' => $sales->id,
            'is_active' => true,
        ]);
    }

    private function createBranch(string $suffix): Branch
    {
        return Branch::create([
            'code' => 'BR-'.$suffix,
            'name' => 'Cabang '.$suffix,
            'is_active' => true,
        ]);
    }
}
