<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchSalesTarget;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleAcquisition;
use App\Models\MotorcycleColor;
use App\Models\MotorcycleVariant;
use App\Models\Role;
use App\Models\SalesTarget;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdditionalSimulationDataSeeder extends Seeder
{
    /**
     * @var array<string, string>
     */
    private const BRANCH_CODES = [
        'SM-BI' => 'bumi-indah',
        'SM-RAJ' => 'rajeg',
        'SM-DUMPIT' => 'dumpit',
    ];

    public function run(): void
    {
        if (! in_array(app()->environment(), ['local', 'testing'], true)) {
            throw new RuntimeException('Additional simulation seeding is allowed only in local or testing environments.');
        }

        if (getenv('DEMO_ADDITIONAL_CONFIRM') !== 'I_UNDERSTAND') {
            throw new RuntimeException('Set DEMO_ADDITIONAL_CONFIRM=I_UNDERSTAND to confirm adding simulation data.');
        }

        $branchAdminPassword = getenv('SIMULATION_BRANCH_ADMIN_PASSWORD');
        if (! is_string($branchAdminPassword) || strlen($branchAdminPassword) < 16) {
            throw new RuntimeException('Set SIMULATION_BRANCH_ADMIN_PASSWORD to at least 16 characters. No data was changed.');
        }

        $branches = Branch::query()
            ->whereIn('code', array_keys(self::BRANCH_CODES))
            ->get()
            ->keyBy('code');

        if ($branches->count() !== count(self::BRANCH_CODES)) {
            throw new RuntimeException('The three simulation branches must exist before adding demo data. No data was changed.');
        }

        if (! Role::query()->where('slug', User::ROLE_BRANCH_ADMIN)->exists()) {
            throw new RuntimeException('The branch administrator role is missing. No data was changed.');
        }

        $period = now();
        $salesPeople = User::query()
            ->where('role', User::ROLE_SALES)
            ->whereIn('branch_id', $branches->modelKeys())
            ->orderBy('branch_id')
            ->orderBy('id')
            ->get();
        $salesTargets = SalesTarget::query()
            ->where('year', $period->year)
            ->where('month', $period->month)
            ->whereIn('sales_person_id', $salesPeople->modelKeys())
            ->get()
            ->keyBy('sales_person_id');
        $branchTargets = BranchSalesTarget::query()
            ->where('year', $period->year)
            ->where('month', $period->month)
            ->whereIn('branch_id', $branches->modelKeys())
            ->get()
            ->keyBy('branch_id');

        if ($salesPeople->count() !== 10 || $salesTargets->count() !== 10 || $branchTargets->count() !== 3) {
            throw new RuntimeException('Expected 10 active sales targets and 3 branch targets for this month. No data was changed.');
        }

        if ($salesPeople->contains(fn (User $salesPerson): bool => $salesTargets->get($salesPerson->id) === null)) {
            throw new RuntimeException('Every simulation sales user must have a target for this month. No data was changed.');
        }

        $adminEmails = collect(self::BRANCH_CODES)
            ->map(fn (string $slug): string => 'admin.'.$slug.'@simulasi.sammy-motohub.test');
        if (User::query()->whereIn('email', $adminEmails)->exists()) {
            throw new RuntimeException('Simulation branch admin accounts already exist. No data was changed.');
        }

        if (Motorcycle::query()->where('stock_code', 'like', 'SIM-ADD-%')->exists()) {
            throw new RuntimeException('Additional simulation motorcycles already exist. No data was changed.');
        }

        $locations = Location::query()
            ->whereIn('branch_id', $branches->modelKeys())
            ->where('is_active', true)
            ->get()
            ->groupBy('branch_id');
        if ($branches->contains(fn (Branch $branch): bool => ! $locations->has($branch->id))) {
            throw new RuntimeException('Each simulation branch needs an active location before adding motorcycles. No data was changed.');
        }

        $variants = MotorcycleVariant::query()
            ->with('motorcycleModel')
            ->where('is_active', true)
            ->get();
        $colors = MotorcycleColor::query()->where('is_active', true)->get();
        if ($variants->isEmpty() || $colors->isEmpty()) {
            throw new RuntimeException('Active motorcycle variants and colors are required. No data was changed.');
        }

        $assignments = array_merge(
            array_fill(0, 16, 'SM-BI'),
            array_fill(0, 17, 'SM-RAJ'),
            array_fill(0, 17, 'SM-DUMPIT'),
        );
        shuffle($assignments);
        $branchUnitsAdded = array_fill_keys(array_keys(self::BRANCH_CODES), 0);
        $salesUnitsAdded = [];
        $salesRevenueAdded = [];

        DB::transaction(function () use (
            $assignments,
            &$branchUnitsAdded,
            $branchTargets,
            $branchAdminPassword,
            $branches,
            $colors,
            $locations,
            $salesPeople,
            $salesRevenueAdded,
            $salesTargets,
            $salesUnitsAdded,
            $variants,
        ): void {
            foreach ($assignments as $index => $branchCode) {
                $branch = $branches->get($branchCode);
                $branchLocations = $locations->get($branch->id);
                $location = $branchLocations->random();
                $variant = $variants->random();
                $color = $colors->random();
                $stockCode = sprintf('SIM-ADD-%03d', $index + 1);
                $arrivalDate = today()->subDays(random_int(1, 540))->toDateString();
                $condition = random_int(0, 1) === 0 ? 'new' : 'used';
                $purchaseCost = random_int(120, 420) * 100000;
                $sellingPrice = $purchaseCost + (random_int(10, 70) * 100000);
                $motorcycle = Motorcycle::create([
                    'stock_code' => $stockCode,
                    'motorcycle_model_id' => $variant->motorcycle_model_id,
                    'motorcycle_variant_id' => $variant->id,
                    'motorcycle_color_id' => $color->id,
                    'engine_number' => 'ENG-'.$stockCode,
                    'chassis_number' => 'CHS-'.$stockCode,
                    'production_year' => random_int(2021, (int) now()->format('Y')),
                    'arrival_date' => $arrivalDate,
                    'condition' => $condition,
                    'color' => $color->name,
                    'current_location_id' => $location->id,
                    'stock_status' => 'available',
                    'purchase_cost' => $purchaseCost,
                    'selling_price' => $sellingPrice,
                    'notes' => 'Unit tambahan untuk simulasi owner.',
                    'description' => 'Data dummy tambahan '.$stockCode,
                ]);
                MotorcycleAcquisition::create([
                    'motorcycle_id' => $motorcycle->id,
                    'acquisition_type' => 'initial',
                    'acquired_at' => $arrivalDate,
                    'purchase_cost' => $purchaseCost,
                    'condition' => $condition,
                    'location_id' => $location->id,
                    'seller_name' => $condition === 'used'
                        ? 'Pemilik sebelumnya (simulasi)'
                        : 'Distributor simulasi',
                    'notes' => 'Akuisisi unit tambahan simulasi.',
                ]);
                StockMovement::create([
                    'motorcycle_id' => $motorcycle->id,
                    'movement_type' => 'registration',
                    'to_location_id' => $location->id,
                    'movement_date' => $arrivalDate.' 09:00:00',
                    'notes' => 'Registrasi stok tambahan simulasi.',
                ]);

                $branchUnitsAdded[$branchCode]++;
            }

            foreach ($salesPeople as $salesPerson) {
                $target = $salesTargets->get($salesPerson->id);
                $unitsAdded = random_int(2, 4);
                $revenueAdded = random_int(15, 35) * 1000000;

                $target->update([
                    'target_units' => $target->target_units + $unitsAdded,
                    'target_revenue' => (float) $target->target_revenue + $revenueAdded,
                ]);

                $salesUnitsAdded[$salesPerson->branch_id] = ($salesUnitsAdded[$salesPerson->branch_id] ?? 0)
                    + $unitsAdded;
                $salesRevenueAdded[$salesPerson->branch_id] = ($salesRevenueAdded[$salesPerson->branch_id] ?? 0)
                    + $revenueAdded;
            }

            foreach ($branches as $branch) {
                $target = $branchTargets->get($branch->id);
                $branchCode = $branch->code;
                $target->update([
                    'target_units' => $target->target_units
                        + $salesUnitsAdded[$branch->id]
                        + random_int(1, 3),
                    'target_revenue' => (float) $target->target_revenue
                        + $salesRevenueAdded[$branch->id]
                        + (random_int(5, 15) * 1000000),
                ]);

                $adminSlug = self::BRANCH_CODES[$branchCode];
                User::create([
                    'name' => 'Admin Cabang '.$branch->name,
                    'email' => 'admin.'.$adminSlug.'@simulasi.sammy-motohub.test',
                    'password' => Hash::make($branchAdminPassword),
                    'role' => User::ROLE_BRANCH_ADMIN,
                    'branch_id' => $branch->id,
                    'is_active' => true,
                ]);
            }
        });

        $this->command?->info('Added 50 motorcycles, 3 branch admin accounts, and updated monthly branch/sales targets.');
        foreach (self::BRANCH_CODES as $branchCode => $slug) {
            $this->command?->line(sprintf(
                '%s: %d additional motorcycles; admin email admin.%s@simulasi.sammy-motohub.test',
                $branches->get($branchCode)->name,
                $branchUnitsAdded[$branchCode],
                $slug,
            ));
        }
        $this->command?->line('Temporary branch admin password is the value of SIMULATION_BRANCH_ADMIN_PASSWORD.');
    }
}
