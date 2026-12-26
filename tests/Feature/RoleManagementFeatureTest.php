<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Customer;
use App\Models\Permission;
use App\Models\Role;
use App\Models\SalesLead;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_can_create_a_role_and_assign_permissions(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $permission = Permission::where('slug', 'sales.leads.view')->firstOrFail();

        $this->actingAs($superadmin)
            ->get(route('roles.create'))
            ->assertOk()
            ->assertSee('Tambah Role')
            ->assertSee('Permission');

        $this->actingAs($superadmin)
            ->post(route('roles.store'), [
                'name' => 'Lead Viewer',
                'scope' => Role::SCOPE_OWN,
                'permissions' => [$permission->id],
            ])
            ->assertRedirectToRoute('roles.index');

        $role = Role::where('slug', 'lead-viewer')->firstOrFail();
        $this->assertDatabaseHas('permission_role', [
            'role_id' => $role->id,
            'permission_id' => $permission->id,
        ]);

        $this->actingAs($superadmin)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertSee('Lead Viewer')
            ->assertSee('Lihat leads')
            ->assertSee('User & Role', false)
            ->assertSee('Manajemen User')
            ->assertSee('Role & Permission');
    }

    public function test_role_cannot_receive_a_permission_above_its_scope(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $globalPermission = Permission::where('slug', 'motorcycle-masters.manage')->firstOrFail();

        $this->actingAs($superadmin)
            ->from(route('roles.create'))
            ->post(route('roles.store'), [
                'name' => 'Branch Inventory',
                'scope' => Role::SCOPE_BRANCH,
                'permissions' => [$globalPermission->id],
            ])
            ->assertRedirectToRoute('roles.create')
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('roles', ['slug' => 'branch-inventory']);
    }

    public function test_manage_permissions_require_the_matching_view_permission(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $targetManager = Permission::where('slug', 'sales.targets.manage')->firstOrFail();
        $branchTargetManager = Permission::where('slug', 'sales.branch-targets.manage')->firstOrFail();
        $masterManager = Permission::where('slug', 'motorcycle-masters.manage')->firstOrFail();

        $this->actingAs($superadmin)
            ->from(route('roles.create'))
            ->post(route('roles.store'), [
                'name' => 'Target Manager',
                'scope' => Role::SCOPE_BRANCH,
                'permissions' => [$targetManager->id],
            ])
            ->assertRedirectToRoute('roles.create')
            ->assertSessionHasErrors('permissions');

        $this->actingAs($superadmin)
            ->from(route('roles.create'))
            ->post(route('roles.store'), [
                'name' => 'Branch Target Manager',
                'scope' => Role::SCOPE_GLOBAL,
                'permissions' => [$branchTargetManager->id],
            ])
            ->assertRedirectToRoute('roles.create')
            ->assertSessionHasErrors('permissions');

        $this->actingAs($superadmin)
            ->from(route('roles.create'))
            ->post(route('roles.store'), [
                'name' => 'Master Manager',
                'scope' => Role::SCOPE_GLOBAL,
                'permissions' => [$masterManager->id],
            ])
            ->assertRedirectToRoute('roles.create')
            ->assertSessionHasErrors('permissions');
    }

    public function test_management_permission_requires_its_matching_view_permission(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $manageLeads = Permission::where('slug', 'sales.leads.manage')->firstOrFail();

        $this->actingAs($superadmin)
            ->from(route('roles.create'))
            ->post(route('roles.store'), [
                'name' => 'Lead Manager',
                'scope' => Role::SCOPE_OWN,
                'permissions' => [$manageLeads->id],
            ])
            ->assertRedirectToRoute('roles.create')
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('roles', ['slug' => 'lead-manager']);
    }

    public function test_non_sales_role_needs_sales_management_to_assign_leads_or_orders(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $leadView = Permission::where('slug', 'sales.leads.view')->value('id');
        $leadManage = Permission::where('slug', 'sales.leads.manage')->value('id');

        $this->actingAs($superadmin)
            ->from(route('roles.create'))
            ->post(route('roles.store'), [
                'name' => 'Branch Lead Manager',
                'scope' => Role::SCOPE_BRANCH,
                'permissions' => [$leadView, $leadManage],
            ])
            ->assertRedirectToRoute('roles.create')
            ->assertSessionHasErrors('permissions');

        $this->assertDatabaseMissing('roles', ['slug' => 'branch-lead-manager']);
    }

    public function test_custom_role_permissions_control_user_access_and_can_be_assigned(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $branch = $this->createBranch('CUSTOM');
        $permission = Permission::where('slug', 'sales.leads.view')->firstOrFail();
        $role = Role::create([
            'name' => 'Lead Viewer',
            'slug' => 'lead-viewer',
            'scope' => Role::SCOPE_OWN,
            'is_system' => false,
        ]);
        $role->permissions()->attach($permission);

        $this->actingAs($superadmin)
            ->post(route('users.store'), [
                'name' => 'Custom Role User',
                'email' => 'custom-role@example.test',
                'role' => $role->slug,
                'branch_id' => $branch->id,
                'password' => 'strong-password-123',
                'password_confirmation' => 'strong-password-123',
            ])
            ->assertRedirectToRoute('users.index');

        $user = User::where('email', 'custom-role@example.test')->firstOrFail();
        $this->assertSame($role->slug, $user->role);

        $this->actingAs($user)
            ->get(route('sales-leads.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('sales.index'))
            ->assertForbidden();
    }

    public function test_global_user_manager_cannot_assign_or_manage_elevated_roles(): void
    {
        $superadmin = User::factory()->create([
            'name' => 'Protected Superadmin',
            'email' => 'protected-superadmin@example.test',
            'role' => User::ROLE_SUPERADMIN,
        ]);
        $branch = $this->createBranch('SAFE');
        $salesUser = User::factory()->create([
            'name' => 'Managed Sales',
            'email' => 'managed-sales@example.test',
            'role' => User::ROLE_SALES,
            'branch_id' => $branch->id,
        ]);
        $managerRole = Role::create([
            'name' => 'Global User Manager',
            'slug' => 'global-user-manager',
            'scope' => Role::SCOPE_GLOBAL,
            'is_system' => false,
        ]);
        $managerRole->permissions()->attach(Permission::where('slug', 'users.manage')->value('id'));
        $manager = User::factory()->create(['role' => $managerRole->slug]);

        $this->actingAs($manager)
            ->get(route('users.index'))
            ->assertOk()
            ->assertSee($salesUser->email)
            ->assertDontSee($superadmin->email);

        $this->actingAs($manager)
            ->post(route('users.store'), [
                'name' => 'Escalated User',
                'email' => 'escalated@example.test',
                'role' => User::ROLE_SUPERADMIN,
                'password' => 'strong-password-123',
                'password_confirmation' => 'strong-password-123',
            ])
            ->assertSessionHasErrors('role');

        $this->actingAs($manager)
            ->get(route('users.edit', $superadmin))
            ->assertNotFound();
    }

    public function test_lead_viewer_can_read_a_lead_without_mutation_controls(): void
    {
        $branch = $this->createBranch('READ');
        $role = Role::create([
            'name' => 'Lead Reader',
            'slug' => 'lead-reader',
            'scope' => Role::SCOPE_OWN,
            'is_system' => false,
        ]);
        $role->permissions()->attach(Permission::where('slug', 'sales.leads.view')->value('id'));
        $user = User::factory()->create([
            'role' => $role->slug,
            'branch_id' => $branch->id,
        ]);
        $customer = Customer::create([
            'code' => 'CUS-READ',
            'name' => 'Read Only Customer',
            'phone' => '08123456789',
            'source' => 'walk_in',
        ]);
        $lead = SalesLead::create([
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'sales_person_id' => $user->id,
            'created_by_id' => $user->id,
            'source' => 'walk_in',
            'status' => 'new',
        ]);

        $this->actingAs($user)
            ->get(route('sales-leads.show', $lead))
            ->assertOk()
            ->assertSee($customer->name)
            ->assertDontSee('Perbarui Lead')
            ->assertDontSee('Catat Follow-up');

        $this->actingAs($user)
            ->patch(route('sales-leads.update', $lead), [
                'status' => 'contacted',
            ])
            ->assertForbidden();
    }

    public function test_team_view_permission_does_not_require_sales_management(): void
    {
        $branch = $this->createBranch('TEAMVIEW');
        $sales = User::factory()->create([
            'email' => 'team-view@example.test',
            'role' => User::ROLE_SALES,
            'branch_id' => $branch->id,
        ]);
        $role = Role::create([
            'name' => 'Team Reader',
            'slug' => 'team-reader',
            'scope' => Role::SCOPE_BRANCH,
            'is_system' => false,
        ]);
        $role->permissions()->attach(Permission::where('slug', 'sales.team.view')->value('id'));
        $viewer = User::factory()->create([
            'role' => $role->slug,
            'branch_id' => $branch->id,
        ]);

        $this->actingAs($viewer)
            ->get(route('sales-team.index'))
            ->assertOk()
            ->assertSee($sales->email)
            ->assertDontSee('Kelola akun Sales')
            ->assertDontSee('Lihat Peringkat');
    }

    public function test_removing_a_permission_revokes_the_users_access(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $branch = $this->createBranch('REVOKE');
        $leadPermission = Permission::where('slug', 'sales.leads.view')->firstOrFail();
        $orderPermission = Permission::where('slug', 'sales.orders.view')->firstOrFail();
        $role = Role::create([
            'name' => 'Sales Viewer',
            'slug' => 'sales-viewer',
            'scope' => Role::SCOPE_OWN,
            'is_system' => false,
        ]);
        $role->permissions()->attach([$leadPermission->id, $orderPermission->id]);
        $user = User::factory()->create([
            'role' => $role->slug,
            'branch_id' => $branch->id,
        ]);

        $this->actingAs($superadmin)
            ->get(route('roles.edit', $role))
            ->assertOk()
            ->assertSee('Sales Viewer')
            ->assertSee('Cakupan akses');

        $this->actingAs($superadmin)
            ->put(route('roles.update', $role), [
                'name' => $role->name,
                'scope' => Role::SCOPE_GLOBAL,
                'permissions' => [$orderPermission->id],
            ])
            ->assertRedirectToRoute('roles.index');

        $this->assertSame(Role::SCOPE_OWN, $role->fresh()->scope);

        $this->actingAs($user->fresh())
            ->get(route('sales-leads.index'))
            ->assertForbidden();

        $this->actingAs($user->fresh())
            ->get(route('sales.index'))
            ->assertOk();
    }

    public function test_role_in_use_cannot_be_deleted_and_roles_are_superadmin_only(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $branch = $this->createBranch('DELETE');
        $role = Role::create([
            'name' => 'Assigned Role',
            'slug' => 'assigned-role',
            'scope' => Role::SCOPE_OWN,
            'is_system' => false,
        ]);
        $role->permissions()->attach(Permission::where('slug', 'sales.leads.view')->value('id'));
        $user = User::factory()->create([
            'role' => $role->slug,
            'branch_id' => $branch->id,
        ]);

        $this->actingAs($user)
            ->get(route('roles.index'))
            ->assertForbidden();

        $this->actingAs($superadmin)
            ->delete(route('roles.destroy', $role))
            ->assertRedirectToRoute('roles.index')
            ->assertSessionHasErrors('role');

        $this->assertModelExists($role);
    }

    public function test_unused_custom_role_can_be_deleted(): void
    {
        $superadmin = User::factory()->create(['role' => User::ROLE_SUPERADMIN]);
        $role = Role::create([
            'name' => 'Unused Role',
            'slug' => 'unused-role',
            'scope' => Role::SCOPE_OWN,
            'is_system' => false,
        ]);
        $role->permissions()->attach(Permission::where('slug', 'sales.leads.view')->value('id'));

        $this->actingAs($superadmin)
            ->delete(route('roles.destroy', $role))
            ->assertRedirectToRoute('roles.index');

        $this->assertDatabaseMissing('roles', ['id' => $role->id]);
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
