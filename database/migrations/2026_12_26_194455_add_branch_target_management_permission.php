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
        $permissionId = DB::table('permissions')->insertGetId([
            'name' => 'Kelola target cabang',
            'slug' => 'sales.branch-targets.manage',
            'module' => 'Target & Komisi',
            'minimum_scope' => 'global',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $globalRoleIds = DB::table('roles')
            ->whereIn('slug', ['superadmin', 'director', 'owner'])
            ->pluck('id');
        $assignments = $globalRoleIds->map(fn ($roleId): array => [
            'permission_id' => $permissionId,
            'role_id' => $roleId,
        ])->all();

        DB::table('permission_role')->insert($assignments);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionId = DB::table('permissions')
            ->where('slug', 'sales.branch-targets.manage')
            ->value('id');

        if ($permissionId !== null) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
