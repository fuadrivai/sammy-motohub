<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $now = now();
        $permissions = [
            ['name' => 'Lihat target dan komisi', 'slug' => 'sales.performance.view', 'module' => 'Target & Komisi', 'minimum_scope' => 'own', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Kelola target sales', 'slug' => 'sales.targets.manage', 'module' => 'Target & Komisi', 'minimum_scope' => 'branch', 'created_at' => $now, 'updated_at' => $now],
            ['name' => 'Lihat master kendaraan', 'slug' => 'motorcycle-masters.view', 'module' => 'Master Kendaraan', 'minimum_scope' => 'branch', 'created_at' => $now, 'updated_at' => $now],
        ];
        DB::table('permissions')->insert($permissions);

        DB::table('permissions')
            ->whereIn('slug', ['inventory.manage', 'purchasing.manage', 'stock-transfers.manage'])
            ->update(['minimum_scope' => 'branch', 'updated_at' => $now]);

        $permissionIds = DB::table('permissions')->pluck('id', 'slug');
        $roleIds = DB::table('roles')->pluck('id', 'slug');
        $assignments = [];
        $rolePermissions = [
            'superadmin' => ['sales.performance.view', 'sales.targets.manage', 'motorcycle-masters.view'],
            'branch_admin' => [
                'inventory.manage', 'purchasing.manage', 'stock-transfers.manage',
                'sales.performance.view', 'sales.targets.manage', 'motorcycle-masters.view',
            ],
            'sales' => ['sales.performance.view'],
            'director' => ['sales.performance.view'],
            'owner' => ['sales.performance.view'],
        ];

        foreach ($rolePermissions as $roleSlug => $permissionSlugs) {
            foreach ($permissionSlugs as $permissionSlug) {
                $assignments[] = [
                    'permission_id' => $permissionIds[$permissionSlug],
                    'role_id' => $roleIds[$roleSlug],
                ];
            }
        }

        DB::table('permission_role')->insert($assignments);
        $masterManagerRoleIds = DB::table('permission_role')
            ->where('permission_id', $permissionIds['motorcycle-masters.manage'])
            ->pluck('role_id')
            ->map(fn ($roleId) => [
                'permission_id' => $permissionIds['motorcycle-masters.view'],
                'role_id' => $roleId,
            ])
            ->all();
        DB::table('permission_role')->insertOrIgnore($masterManagerRoleIds);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $branchAdminId = DB::table('roles')->where('slug', 'branch_admin')->value('id');
        $branchPermissionIds = DB::table('permissions')
            ->whereIn('slug', ['inventory.manage', 'purchasing.manage', 'stock-transfers.manage'])
            ->pluck('id');
        $newPermissionIds = DB::table('permissions')
            ->whereIn('slug', ['sales.performance.view', 'sales.targets.manage', 'motorcycle-masters.view'])
            ->pluck('id');

        DB::table('permission_role')
            ->where('role_id', $branchAdminId)
            ->whereIn('permission_id', $branchPermissionIds)
            ->delete();
        DB::table('permission_role')->whereIn('permission_id', $newPermissionIds)->delete();

        DB::table('permissions')
            ->whereIn('slug', ['inventory.manage', 'purchasing.manage', 'stock-transfers.manage'])
            ->update(['minimum_scope' => 'global', 'updated_at' => now()]);

        DB::table('permissions')->whereIn('id', $newPermissionIds)->delete();
    }
};
