<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchSalesTarget;
use App\Models\Role;
use App\Models\SalesTarget;
use App\Models\User;
use Database\Seeders\DemoSimulationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class DemoSimulationSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_replaces_operational_data_with_owner_demo_dataset(): void
    {
        $superadmin = User::factory()->create([
            'email' => 'simulation-keeper@example.test',
            'role' => User::ROLE_SUPERADMIN,
        ]);
        $oldBranch = Branch::create([
            'code' => 'OLD-BR',
            'name' => 'Old branch',
            'is_active' => true,
        ]);
        $oldBranchAdmin = User::factory()->create([
            'role' => User::ROLE_BRANCH_ADMIN,
            'branch_id' => $oldBranch->id,
        ]);

        $this->runDemoSeeder();

        $branches = Branch::query()->orderBy('name')->get();
        $branchMotorcycleCounts = DB::table('motorcycles')
            ->join('locations', 'locations.id', '=', 'motorcycles.current_location_id')
            ->select('locations.branch_id')
            ->selectRaw('COUNT(motorcycles.id) as unit_count')
            ->groupBy('locations.branch_id')
            ->orderBy('unit_count')
            ->pluck('unit_count')
            ->map(fn (int|string $count): int => (int) $count)
            ->all();
        $branchSalesCounts = User::query()
            ->where('role', User::ROLE_SALES)
            ->select('branch_id')
            ->selectRaw('COUNT(id) as sales_count')
            ->groupBy('branch_id')
            ->orderBy('sales_count')
            ->pluck('sales_count')
            ->map(fn (int|string $count): int => (int) $count)
            ->all();

        $this->assertSame([
            'Sammy motor Bumi Indah',
            'Sammy motor Dumpit',
            'Sammy motor Rajeg',
        ], $branches->pluck('name')->all());
        $this->assertSame(50, DB::table('motorcycles')->count());
        $this->assertSame([16, 17, 17], $branchMotorcycleCounts);
        $this->assertSame(10, User::query()->where('role', User::ROLE_SALES)->count());
        $this->assertSame([3, 3, 4], $branchSalesCounts);
        $this->assertSame(3, BranchSalesTarget::query()->count());
        $this->assertSame(10, SalesTarget::query()->count());
        $this->assertModelExists($superadmin);
        $this->assertModelMissing($oldBranchAdmin);
        $this->assertModelMissing($oldBranch);
        $this->assertDatabaseHas('users', [
            'email' => 'owner@sammy-motohub.test',
            'role' => User::ROLE_OWNER,
            'branch_id' => null,
        ]);
        $this->assertSame(5, Role::query()->count());

        foreach (BranchSalesTarget::query()->get() as $branchTarget) {
            $salesTargets = SalesTarget::query()->where('branch_id', $branchTarget->branch_id)->get();
            $this->assertLessThanOrEqual(
                $branchTarget->target_units,
                $salesTargets->sum('target_units'),
            );
            $this->assertLessThanOrEqual(
                (float) $branchTarget->target_revenue,
                (float) $salesTargets->sum('target_revenue'),
            );
        }
    }

    public function test_seeder_refuses_to_delete_data_without_explicit_confirmation(): void
    {
        putenv('DEMO_SIMULATION_CONFIRM');
        $existingBranch = Branch::create([
            'code' => 'KEEP-BR',
            'name' => 'Branch that must remain',
            'is_active' => true,
        ]);

        try {
            $this->seed(DemoSimulationSeeder::class);
            $this->fail('The seeder should require explicit destructive-operation confirmation.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Set DEMO_SIMULATION_CONFIRM=I_UNDERSTAND to confirm the operational data reset.',
                $exception->getMessage(),
            );
        }

        $this->assertModelExists($existingBranch);
        $this->assertSame(1, Branch::query()->count());
    }

    private function runDemoSeeder(): void
    {
        $previousConfirmation = getenv('DEMO_SIMULATION_CONFIRM');
        $previousOwnerPassword = getenv('SIMULATION_OWNER_PASSWORD');
        putenv('DEMO_SIMULATION_CONFIRM=I_UNDERSTAND');
        putenv('SIMULATION_OWNER_PASSWORD=simulation-owner-password-123');

        try {
            $this->seed(DemoSimulationSeeder::class);
        } finally {
            $this->restoreEnvironmentValue('DEMO_SIMULATION_CONFIRM', $previousConfirmation);
            $this->restoreEnvironmentValue('SIMULATION_OWNER_PASSWORD', $previousOwnerPassword);
        }
    }

    private function restoreEnvironmentValue(string $name, string|false $value): void
    {
        putenv($value === false ? $name : $name.'='.$value);
    }
}
