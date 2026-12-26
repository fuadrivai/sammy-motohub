<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        return view('dealer.roles.index', [
            'roles' => Role::with('permissions')
                ->withCount('users')
                ->orderByDesc('is_system')
                ->orderBy('name')
                ->get(),
            'scopes' => Role::scopes(),
        ]);
    }

    public function create(): View
    {
        return view('dealer.roles.create', [
            'role' => null,
            'scopes' => Role::scopes(),
            'permissionGroups' => Permission::orderBy('module')->orderBy('name')->get()->groupBy('module'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:roles,name'],
            'scope' => ['required', Rule::in(array_keys(Role::scopes()))],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'integer', 'distinct', Rule::exists('permissions', 'id')],
        ]);
        $slug = Str::slug($validated['name']);
        if ($slug === '' || strlen($slug) > 100 || Role::where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'name' => 'Nama role menghasilkan slug kosong atau sudah digunakan.',
            ]);
        }

        $permissionIds = array_map('intval', $validated['permissions']);
        $this->validatePermissionScope($validated['scope'], $permissionIds);

        DB::transaction(function () use ($validated, $slug, $permissionIds): void {
            $role = Role::create([
                'name' => $validated['name'],
                'slug' => $slug,
                'scope' => $validated['scope'],
                'is_system' => false,
            ]);
            $role->permissions()->sync($permissionIds);
        });

        return redirect()->route('roles.index')->with('success', 'Role berhasil dibuat.');
    }

    public function edit(Role $role): View
    {
        abort_if($role->slug === 'superadmin', 404);
        $role->load('permissions');

        return view('dealer.roles.edit', [
            'role' => $role,
            'scopes' => Role::scopes(),
            'permissionGroups' => Permission::orderBy('module')->orderBy('name')->get()->groupBy('module'),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        abort_if($role->slug === 'superadmin', 404);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role)],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['required', 'integer', 'distinct', Rule::exists('permissions', 'id')],
        ]);
        $permissionIds = array_map('intval', $validated['permissions']);
        $this->validatePermissionScope($role->scope, $permissionIds);

        DB::transaction(function () use ($role, $validated, $permissionIds): void {
            $lockedRole = Role::whereKey($role->id)->lockForUpdate()->firstOrFail();
            $lockedRole->update(['name' => $validated['name']]);
            $lockedRole->permissions()->sync($permissionIds);
        });

        return redirect()->route('roles.index')->with('success', 'Permission role berhasil diperbarui.');
    }

    public function destroy(Role $role): RedirectResponse
    {
        abort_unless(! $role->is_system, 403);

        DB::transaction(function () use ($role): void {
            $lockedRole = Role::whereKey($role->id)->lockForUpdate()->firstOrFail();
            if ($lockedRole->users()->exists()) {
                throw ValidationException::withMessages([
                    'role' => 'Role masih digunakan akun. Pindahkan akun tersebut sebelum menghapus role.',
                ]);
            }

            $lockedRole->delete();
        });

        return redirect()->route('roles.index')->with('success', 'Role berhasil dihapus.');
    }

    /**
     * @param  list<int>  $permissionIds
     */
    private function validatePermissionScope(string $scope, array $permissionIds): void
    {
        $scopeRole = new Role(['scope' => $scope]);
        $permissions = Permission::whereIn('id', $permissionIds)->get();

        if (
            $permissions->count() !== count(array_unique($permissionIds))
            || $permissions->contains(fn (Permission $permission): bool => ! $scopeRole->canUsePermission($permission))
        ) {
            throw ValidationException::withMessages([
                'permissions' => 'Permission yang dipilih melebihi cakupan akses role ini.',
            ]);
        }

        $permissionSlugs = $permissions->pluck('slug')->all();
        $requiredViewPermissions = [
            'sales.leads.manage' => 'sales.leads.view',
            'sales.manage' => 'sales.orders.view',
            'sales.orders.create' => 'sales.orders.view',
            'sales.workflow.manage' => 'sales.orders.view',
            'sales.targets.manage' => 'sales.performance.view',
            'sales.branch-targets.manage' => 'sales.performance.view',
            'motorcycle-masters.manage' => 'motorcycle-masters.view',
        ];

        foreach ($requiredViewPermissions as $permissionSlug => $requiredViewPermission) {
            if (
                in_array($permissionSlug, $permissionSlugs, true)
                && ! in_array($requiredViewPermission, $permissionSlugs, true)
            ) {
                throw ValidationException::withMessages([
                    'permissions' => 'Permission untuk mengelola fitur harus disertai permission untuk melihat halaman terkait.',
                ]);
            }
        }

        if (
            $scope !== Role::SCOPE_OWN
            && array_intersect(['sales.leads.manage', 'sales.orders.create'], $permissionSlugs) !== []
            && ! in_array('sales.manage', $permissionSlugs, true)
        ) {
            throw ValidationException::withMessages([
                'permissions' => 'Role selain Sales memerlukan permission kelola sales untuk menetapkan transaksi kepada sales.',
            ]);
        }
    }
}
