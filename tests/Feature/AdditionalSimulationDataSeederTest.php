<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchSalesTarget;
use App\Models\Brand;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleColor;
use App\Models\MotorcycleModel;
use App\Models\MotorcycleVariant;
use App\Models\SalesTarget;
use App\Models\User;
use Database\Seeders\AdditionalSimulationDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class AdditionalSimulationDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_adds_motorcycles_branch_admins_and_adjusts_sales_and_branch_targets(): void
    {
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $branches = collect([
            $this->createBranch('SM-BI'),
            $this->createBranch('SM-RAJ'),
            $this->createBranch('SM-DUMPIT'),
        ]);
        $variant = $this->createVariant();
        $color = MotorcycleColor::create([
            'code' => 'SIM-COLOR',
            'name' => 'Hitam',
            'is_active' => true,
        ]);
        $salesCounts = [4, 3, 3];

        foreach ($branches as $branchIndex => $branch) {
            $this->createLocation($branch);
            $salesTargetUnits = 0;
            $salesTargetRevenue = 0;

            for ($salesIndex = 0; $salesIndex < $salesCounts[$branchIndex]; $salesIndex++) {
                $salesPerson = User::factory()->create([
                    'role' => User::ROLE_SALES,
                    'branch_id' => $branch->id,
                ]);
                SalesTarget::create([
                    'sales_person_id' => $salesPerson->id,
                    'branch_id' => $branch->id,
                    'year' => now()->year,
                    'month' => now()->month,
                    'target_units' => 5,
                    'target_revenue' => 50000000,
                    'commission_per_unit' => 250000,
                    'created_by' => $owner->id,
                ]);
                $salesTargetUnits += 5;
                $salesTargetRevenue += 50000000;
            }

            BranchSalesTarget::create([
                'branch_id' => $branch->id,
                'year' => now()->year,
                'month' => now()->month,
                'target_units' => $salesTargetUnits + 5,
                'target_revenue' => $salesTargetRevenue + 50000000,
                'created_by' => $owner->id,
            ]);
        }

        $this->runAdditionalSeeder();

        $motorcyclesByBranch = DB::table('motorcycles')
            ->join('locations', 'locations.id', '=', 'motorcycles.current_location_id')
            ->select('locations.branch_id')
            ->selectRaw('COUNT(motorcycles.id) as unit_count')
            ->groupBy('locations.branch_id')
            ->orderBy('unit_count')
            ->pluck('unit_count')
            ->map(fn (int|string $count): int => (int) $count)
            ->all();

        $this->assertSame(50, Motorcycle::query()->count());
        $this->assertSame([16, 17, 17], $motorcyclesByBranch);
        $this->assertSame(3, User::query()->where('role', User::ROLE_BRANCH_ADMIN)->count());
        $this->assertSame(10, User::query()->where('role', User::ROLE_SALES)->count());
        $this->assertSame(50, DB::table('motorcycle_acquisitions')->count());
        $this->assertSame(50, DB::table('stock_movements')->count());
        $this->assertSame(10, SalesTarget::query()->count());
        $this->assertSame(3, BranchSalesTarget::query()->count());

        foreach ($branches as $branch) {
            $admin = User::query()
                ->where('role', User::ROLE_BRANCH_ADMIN)
                ->where('branch_id', $branch->id)
                ->first();
            $this->assertNotNull($admin);
            $this->assertSame('admin.'.$this->branchSlug($branch->code).'@simulasi.sammy-motohub.test', $admin->email);

            $branchTarget = BranchSalesTarget::query()->where('branch_id', $branch->id)->firstOrFail();
            $salesTargets = SalesTarget::query()->where('branch_id', $branch->id)->get();
            $this->assertGreaterThan(15, $salesTargets->sum('target_units'));
            $this->assertGreaterThan(150000000, (float) $salesTargets->sum('target_revenue'));
            $this->assertGreaterThanOrEqual($salesTargets->sum('target_units'), $branchTarget->target_units);
            $this->assertGreaterThanOrEqual((float) $salesTargets->sum('target_revenue'), (float) $branchTarget->target_revenue);
        }

        $this->assertSame(
            50,
            Motorcycle::query()->where('stock_code', 'like', 'SIM-ADD-%')->count(),
        );
        $this->assertSame(1, MotorcycleVariant::query()->count());
        $this->assertSame(1, MotorcycleColor::query()->count());
        $this->assertModelExists($owner);

        try {
            $this->runAdditionalSeeder();
            $this->fail('A repeated run should not duplicate the additional simulation data.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Simulation branch admin accounts already exist. No data was changed.',
                $exception->getMessage(),
            );
        }

        $this->assertSame(50, Motorcycle::query()->count());
        $this->assertSame(3, User::query()->where('role', User::ROLE_BRANCH_ADMIN)->count());
    }

    public function test_seeder_refuses_to_change_data_without_explicit_confirmation(): void
    {
        putenv('DEMO_ADDITIONAL_CONFIRM');
        $this->createBranch('SM-BI');
        $this->createBranch('SM-RAJ');
        $this->createBranch('SM-DUMPIT');

        try {
            $this->seed(AdditionalSimulationDataSeeder::class);
            $this->fail('The seeder should require explicit confirmation.');
        } catch (RuntimeException $exception) {
            $this->assertSame(
                'Set DEMO_ADDITIONAL_CONFIRM=I_UNDERSTAND to confirm adding simulation data.',
                $exception->getMessage(),
            );
        }

        $this->assertSame(3, Branch::query()->count());
        $this->assertSame(0, Motorcycle::query()->count());
    }

    private function runAdditionalSeeder(): void
    {
        $previousConfirmation = getenv('DEMO_ADDITIONAL_CONFIRM');
        $previousPassword = getenv('SIMULATION_BRANCH_ADMIN_PASSWORD');
        putenv('DEMO_ADDITIONAL_CONFIRM=I_UNDERSTAND');
        putenv('SIMULATION_BRANCH_ADMIN_PASSWORD=simulation-admin-password-123');

        try {
            $this->seed(AdditionalSimulationDataSeeder::class);
        } finally {
            $this->restoreEnvironmentValue('DEMO_ADDITIONAL_CONFIRM', $previousConfirmation);
            $this->restoreEnvironmentValue('SIMULATION_BRANCH_ADMIN_PASSWORD', $previousPassword);
        }
    }

    private function restoreEnvironmentValue(string $name, string|false $value): void
    {
        putenv($value === false ? $name : $name.'='.$value);
    }

    private function createBranch(string $code): Branch
    {
        return Branch::create([
            'code' => $code,
            'name' => $code,
            'is_active' => true,
        ]);
    }

    private function createLocation(Branch $branch): Location
    {
        return Location::create([
            'branch_id' => $branch->id,
            'code' => $branch->code.'-SHOW',
            'name' => 'Showroom '.$branch->name,
            'type' => 'showroom',
            'is_active' => true,
        ]);
    }

    private function createVariant(): MotorcycleVariant
    {
        $brand = Brand::create(['code' => 'SIM-BRAND', 'name' => 'Demo brand']);
        $model = MotorcycleModel::create([
            'brand_id' => $brand->id,
            'code' => 'SIM-MODEL',
            'name' => 'Demo model',
        ]);

        return MotorcycleVariant::create([
            'motorcycle_model_id' => $model->id,
            'code' => 'SIM-VARIANT',
            'name' => 'Demo variant',
            'engine_capacity' => 150,
            'is_active' => true,
        ]);
    }

    private function branchSlug(string $code): string
    {
        return match ($code) {
            'SM-BI' => 'bumi-indah',
            'SM-RAJ' => 'rajeg',
            'SM-DUMPIT' => 'dumpit',
        };
    }
}
