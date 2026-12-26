<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug', 100)->unique();
            $table->string('scope', 20);
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('permissions', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug', 100)->unique();
            $table->string('module', 50);
            $table->string('minimum_scope', 20);
            $table->timestamps();
        });

        Schema::create('permission_role', function (Blueprint $table): void {
            $table->foreignId('permission_id')->constrained()->cascadeOnDelete();
            $table->foreignId('role_id')->constrained()->cascadeOnDelete();
            $table->primary(['permission_id', 'role_id']);
        });

        $now = now();
        $roles = [
            ['name' => 'Superadmin', 'slug' => 'superadmin', 'scope' => 'global', 'is_system' => true],
            ['name' => 'Admin Cabang', 'slug' => 'branch_admin', 'scope' => 'branch', 'is_system' => true],
            ['name' => 'Sales', 'slug' => 'sales', 'scope' => 'own', 'is_system' => true],
            ['name' => 'Director', 'slug' => 'director', 'scope' => 'global', 'is_system' => true],
            ['name' => 'Owner', 'slug' => 'owner', 'scope' => 'global', 'is_system' => true],
        ];
        foreach ($roles as &$role) {
            $role['created_at'] = $now;
            $role['updated_at'] = $now;
        }
        unset($role);
        DB::table('roles')->insert($roles);

        $permissions = [
            ['name' => 'Lihat dashboard', 'slug' => 'dashboard.view', 'module' => 'Dashboard', 'minimum_scope' => 'global'],
            ['name' => 'Kelola cabang', 'slug' => 'branches.manage', 'module' => 'Cabang & Lokasi', 'minimum_scope' => 'global'],
            ['name' => 'Kelola lokasi', 'slug' => 'locations.manage', 'module' => 'Cabang & Lokasi', 'minimum_scope' => 'global'],
            ['name' => 'Kelola master kendaraan', 'slug' => 'motorcycle-masters.manage', 'module' => 'Master Kendaraan', 'minimum_scope' => 'global'],
            ['name' => 'Kelola inventori', 'slug' => 'inventory.manage', 'module' => 'Inventori Motor', 'minimum_scope' => 'global'],
            ['name' => 'Kelola purchasing', 'slug' => 'purchasing.manage', 'module' => 'Purchasing', 'minimum_scope' => 'global'],
            ['name' => 'Kelola transfer stok', 'slug' => 'stock-transfers.manage', 'module' => 'Manajemen Stok', 'minimum_scope' => 'global'],
            ['name' => 'Kelola pengguna', 'slug' => 'users.manage', 'module' => 'User', 'minimum_scope' => 'branch'],
            ['name' => 'Kelola tim sales', 'slug' => 'sales.manage', 'module' => 'Manajemen Sales', 'minimum_scope' => 'branch'],
            ['name' => 'Lihat tim sales', 'slug' => 'sales.team.view', 'module' => 'Manajemen Sales', 'minimum_scope' => 'branch'],
            ['name' => 'Lihat peringkat sales', 'slug' => 'sales.ranking.view', 'module' => 'Manajemen Sales', 'minimum_scope' => 'branch'],
            ['name' => 'Lihat leads', 'slug' => 'sales.leads.view', 'module' => 'Leads', 'minimum_scope' => 'own'],
            ['name' => 'Kelola leads', 'slug' => 'sales.leads.manage', 'module' => 'Leads', 'minimum_scope' => 'own'],
            ['name' => 'Lihat Sales Order', 'slug' => 'sales.orders.view', 'module' => 'Penjualan', 'minimum_scope' => 'own'],
            ['name' => 'Buat Sales Order', 'slug' => 'sales.orders.create', 'module' => 'Penjualan', 'minimum_scope' => 'own'],
            ['name' => 'Kelola proses penjualan', 'slug' => 'sales.workflow.manage', 'module' => 'Penjualan', 'minimum_scope' => 'own'],
        ];
        foreach ($permissions as &$permission) {
            $permission['created_at'] = $now;
            $permission['updated_at'] = $now;
        }
        unset($permission);
        DB::table('permissions')->insert($permissions);

        $rolePermissions = [
            'superadmin' => array_column($permissions, 'slug'),
            'branch_admin' => [
                'users.manage', 'sales.manage', 'sales.team.view', 'sales.ranking.view',
                'sales.leads.view', 'sales.leads.manage', 'sales.orders.view', 'sales.orders.create', 'sales.workflow.manage',
            ],
            'sales' => [
                'sales.leads.view', 'sales.leads.manage', 'sales.orders.view', 'sales.orders.create', 'sales.workflow.manage',
            ],
            'director' => ['dashboard.view', 'sales.ranking.view'],
            'owner' => ['dashboard.view', 'sales.ranking.view'],
        ];
        $permissionIds = DB::table('permissions')->pluck('id', 'slug');
        $roleIds = DB::table('roles')->pluck('id', 'slug');
        $assignments = [];
        foreach ($rolePermissions as $roleSlug => $permissionSlugs) {
            foreach ($permissionSlugs as $permissionSlug) {
                $assignments[] = [
                    'permission_id' => $permissionIds[$permissionSlug],
                    'role_id' => $roleIds[$roleSlug],
                ];
            }
        }
        DB::table('permission_role')->insert($assignments);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 100)->change();
            $table->foreign('role', 'users_role_foreign')
                ->references('slug')
                ->on('roles')
                ->restrictOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (DB::table('users')->whereNotIn('role', ['superadmin', 'branch_admin', 'sales', 'director', 'owner'])->exists()) {
            throw new RuntimeException('Cannot roll back roles while users are assigned to custom roles.');
        }

        Schema::table('users', function (Blueprint $table): void {
            $table->dropForeign('users_role_foreign');
            $table->string('role', 20)->change();
        });

        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
