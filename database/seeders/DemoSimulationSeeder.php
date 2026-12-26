<?php

namespace Database\Seeders;

use App\Models\Branch;
use App\Models\BranchSalesTarget;
use App\Models\Brand;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleAcquisition;
use App\Models\MotorcycleColor;
use App\Models\MotorcycleModel;
use App\Models\MotorcycleVariant;
use App\Models\Role;
use App\Models\SalesTarget;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

class DemoSimulationSeeder extends Seeder
{
    /**
     * @var array<int, array{code: string, name: string, address: string}>
     */
    private const BRANCHES = [
        ['code' => 'SM-BI', 'name' => 'Sammy motor Bumi Indah', 'address' => 'Bumi Indah'],
        ['code' => 'SM-RAJ', 'name' => 'Sammy motor Rajeg', 'address' => 'Rajeg'],
        ['code' => 'SM-DUMPIT', 'name' => 'Sammy motor Dumpit', 'address' => 'Dumpit'],
    ];

    /**
     * @var array<int, string>
     */
    private const OPERATIONAL_TABLES_BEFORE_USERS = [
        'credit_applications',
        'sales_deliveries',
        'sales_order_documents',
        'sales_payments',
        'sales_surveys',
        'sales_lead_activities',
        'sales_orders',
        'sales_leads',
        'sales_targets',
        'branch_sales_targets',
        'goods_receipt_items',
        'goods_receipts',
        'purchase_order_items',
        'purchase_orders',
        'stock_transfer_items',
        'stock_transfers',
        'stock_movements',
        'motorcycle_acquisitions',
        'motorcycle_images',
        'motorcycles',
        'customers',
        'suppliers',
    ];

    public function run(): void
    {
        if (! in_array(app()->environment(), ['local', 'testing'], true)) {
            throw new RuntimeException('Demo simulation seeding is allowed only in local or testing environments.');
        }

        if (getenv('DEMO_SIMULATION_CONFIRM') !== 'I_UNDERSTAND') {
            throw new RuntimeException('Set DEMO_SIMULATION_CONFIRM=I_UNDERSTAND to confirm the operational data reset.');
        }

        $globalRoleSlugs = Role::query()
            ->where('scope', Role::SCOPE_GLOBAL)
            ->pluck('slug')
            ->all();

        if (! in_array(User::ROLE_OWNER, $globalRoleSlugs, true)) {
            throw new RuntimeException('The global owner role is missing. No data was changed.');
        }

        $owner = User::query()
            ->where('role', User::ROLE_OWNER)
            ->orderBy('id')
            ->first();
        $ownerEmail = getenv('SIMULATION_OWNER_EMAIL') ?: 'owner@sammy-motohub.test';
        $ownerPassword = getenv('SIMULATION_OWNER_PASSWORD');

        if (! $owner && (! is_string($ownerPassword) || strlen($ownerPassword) < 16)) {
            throw new RuntimeException('Set SIMULATION_OWNER_PASSWORD to at least 16 characters to create the demo owner. No data was changed.');
        }

        if (! $owner && User::query()->where('email', $ownerEmail)->exists()) {
            throw new RuntimeException('The configured demo owner email is already in use by another account. No data was changed.');
        }

        DB::transaction(function () use ($globalRoleSlugs, $ownerEmail, $ownerPassword): void {
            $this->clearOperationalData();

            DB::table('users')
                ->whereNotIn('role', $globalRoleSlugs)
                ->delete();
            DB::table('users')->update(['branch_id' => null]);

            DB::table('sessions')->delete();
            DB::table('personal_access_tokens')->delete();
            DB::table('password_reset_tokens')->delete();

            DB::table('locations')->delete();
            DB::table('branches')->delete();
            DB::table('motorcycle_variants')->delete();
            DB::table('motorcycle_models')->delete();
            DB::table('brands')->delete();
            DB::table('motorcycle_colors')->delete();

            $owner = User::query()
                ->where('role', User::ROLE_OWNER)
                ->orderBy('id')
                ->first();

            if (! $owner) {
                $owner = User::create([
                    'name' => 'Demo Owner',
                    'email' => $ownerEmail,
                    'password' => Hash::make($ownerPassword),
                    'role' => User::ROLE_OWNER,
                    'is_active' => true,
                ]);
            }

            $branches = collect(self::BRANCHES)
                ->mapWithKeys(fn (array $branch): array => [
                    $branch['code'] => Branch::create([
                        ...$branch,
                        'is_active' => true,
                    ]),
                ]);
            $locations = $branches->mapWithKeys(fn (Branch $branch, string $code): array => [
                $code => Location::create([
                    'branch_id' => $branch->id,
                    'code' => $code.'-SHOW',
                    'name' => $branch->name.' Showroom',
                    'type' => 'showroom',
                    'is_active' => true,
                ]),
            ]);

            $vehicleOptions = $this->createVehicleCatalog();
            $this->createMotorcycles($owner, $branches->values()->all(), $locations->all(), $vehicleOptions);
            $salesPeople = $this->createSalesPeople($branches->values()->all());
            $this->createTargets($owner, $branches->values()->all(), $salesPeople);
        });

        $this->command?->info('Demo dataset created: 3 branches, 50 motorcycles, 10 sales accounts, and monthly targets.');
    }

    private function clearOperationalData(): void
    {
        foreach (self::OPERATIONAL_TABLES_BEFORE_USERS as $table) {
            DB::table($table)->delete();
        }
    }

    /**
     * @return array<int, array{model: MotorcycleModel, variant: MotorcycleVariant}>
     */
    private function createVehicleCatalog(): array
    {
        $brandNames = [
            'HONDA' => 'Honda',
            'YAMAHA' => 'Yamaha',
            'SUZUKI' => 'Suzuki',
        ];
        $brands = [];
        foreach ($brandNames as $code => $name) {
            $brands[$code] = Brand::create(['code' => $code, 'name' => $name]);
        }

        $modelDefinitions = [
            ['code' => 'VARIO', 'name' => 'Vario', 'brand' => 'HONDA'],
            ['code' => 'BEAT', 'name' => 'Beat', 'brand' => 'HONDA'],
            ['code' => 'PCX', 'name' => 'PCX', 'brand' => 'HONDA'],
            ['code' => 'NMAX', 'name' => 'NMAX', 'brand' => 'YAMAHA'],
            ['code' => 'AEROX', 'name' => 'Aerox', 'brand' => 'YAMAHA'],
            ['code' => 'NEX', 'name' => 'Nex II', 'brand' => 'SUZUKI'],
        ];
        $models = [];
        foreach ($modelDefinitions as $definition) {
            $models[$definition['code']] = MotorcycleModel::create([
                'brand_id' => $brands[$definition['brand']]->id,
                'code' => $definition['code'],
                'name' => $definition['name'],
            ]);
        }

        $variantDefinitions = [
            ['code' => 'VARIO-160', 'name' => 'Vario 160', 'model' => 'VARIO', 'capacity' => 160],
            ['code' => 'BEAT-110', 'name' => 'Beat 110', 'model' => 'BEAT', 'capacity' => 110],
            ['code' => 'PCX-160', 'name' => 'PCX 160', 'model' => 'PCX', 'capacity' => 160],
            ['code' => 'NMAX-155', 'name' => 'NMAX 155', 'model' => 'NMAX', 'capacity' => 155],
            ['code' => 'AEROX-155', 'name' => 'Aerox 155', 'model' => 'AEROX', 'capacity' => 155],
            ['code' => 'NEX-115', 'name' => 'Nex II 115', 'model' => 'NEX', 'capacity' => 115],
        ];
        $variants = [];
        foreach ($variantDefinitions as $definition) {
            $variants[] = MotorcycleVariant::create([
                'motorcycle_model_id' => $models[$definition['model']]->id,
                'code' => $definition['code'],
                'name' => $definition['name'],
                'engine_capacity' => $definition['capacity'],
                'is_active' => true,
            ]);
        }

        $colors = collect([
            ['code' => 'BLACK', 'name' => 'Hitam'],
            ['code' => 'RED', 'name' => 'Merah'],
            ['code' => 'WHITE', 'name' => 'Putih'],
            ['code' => 'BLUE', 'name' => 'Biru'],
            ['code' => 'GREY', 'name' => 'Abu-abu'],
        ])->map(fn (array $color): MotorcycleColor => MotorcycleColor::create([
            ...$color,
            'is_active' => true,
        ]))->all();

        return collect($variants)->map(fn (MotorcycleVariant $variant): array => [
            'model' => $variant->motorcycleModel,
            'variant' => $variant,
        ])->all() + ['colors' => $colors];
    }

    /**
     * @param  array<int, Branch>  $branches
     * @param  array<string, Location>  $locations
     * @param  array<int|string, array<string, mixed>>  $vehicleOptions
     */
    private function createMotorcycles(User $owner, array $branches, array $locations, array $vehicleOptions): void
    {
        $branchAssignments = array_merge(
            array_fill(0, 16, 0),
            array_fill(0, 17, 1),
            array_fill(0, 17, 2),
        );
        shuffle($branchAssignments);
        $colors = $vehicleOptions['colors'];
        unset($vehicleOptions['colors']);
        $vehicles = array_values($vehicleOptions);

        foreach ($branchAssignments as $index => $branchIndex) {
            $vehicle = $vehicles[array_rand($vehicles)];
            $color = $colors[array_rand($colors)];
            $arrivalDate = today()->subDays(random_int(1, 365))->toDateString();
            $condition = random_int(0, 1) === 0 ? 'new' : 'used';
            $purchaseCost = random_int(120, 420) * 100000;
            $sellingPrice = $purchaseCost + (random_int(10, 70) * 100000);
            $stockCode = sprintf('SIM-%03d', $index + 1);
            $motorcycle = Motorcycle::create([
                'stock_code' => $stockCode,
                'motorcycle_model_id' => $vehicle['model']->id,
                'motorcycle_variant_id' => $vehicle['variant']->id,
                'motorcycle_color_id' => $color->id,
                'engine_number' => 'ENG-'.$stockCode,
                'chassis_number' => 'CHS-'.$stockCode,
                'production_year' => random_int(2021, (int) now()->format('Y')),
                'arrival_date' => $arrivalDate,
                'condition' => $condition,
                'color' => $color->name,
                'current_location_id' => $locations[$branches[$branchIndex]->code]->id,
                'stock_status' => 'available',
                'purchase_cost' => $purchaseCost,
                'selling_price' => $sellingPrice,
                'notes' => 'Unit untuk simulasi owner.',
                'description' => 'Data dummy simulasi '.$stockCode,
            ]);
            MotorcycleAcquisition::create([
                'motorcycle_id' => $motorcycle->id,
                'acquisition_type' => 'initial',
                'acquired_at' => $arrivalDate,
                'purchase_cost' => $purchaseCost,
                'condition' => $condition,
                'location_id' => $motorcycle->current_location_id,
                'seller_name' => $condition === 'used' ? 'Pemilik sebelumnya (simulasi)' : 'Distributor simulasi',
                'notes' => 'Akuisisi awal data simulasi.',
                'created_by' => $owner->id,
            ]);
            StockMovement::create([
                'motorcycle_id' => $motorcycle->id,
                'movement_type' => 'registration',
                'to_location_id' => $motorcycle->current_location_id,
                'movement_date' => $arrivalDate.' 09:00:00',
                'notes' => 'Registrasi stok simulasi.',
                'created_by' => $owner->id,
            ]);
        }
    }

    /**
     * @param  array<int, Branch>  $branches
     * @return array<int, array{user: User, branch: Branch}>
     */
    private function createSalesPeople(array $branches): array
    {
        $salesCounts = [3, 3, 4];
        shuffle($salesCounts);
        $salesPeople = [];
        $salesIndex = 1;

        foreach ($branches as $branchIndex => $branch) {
            for ($branchSalesIndex = 0; $branchSalesIndex < $salesCounts[$branchIndex]; $branchSalesIndex++) {
                $user = User::create([
                    'name' => sprintf('Sales %02d - %s', $salesIndex, $branch->name),
                    'email' => sprintf('sales%02d@simulasi.sammy-motohub.test', $salesIndex),
                    'password' => Hash::make(Str::password(48)),
                    'role' => User::ROLE_SALES,
                    'branch_id' => $branch->id,
                    'is_active' => true,
                ]);
                $salesPeople[] = ['user' => $user, 'branch' => $branch];
                $salesIndex++;
            }
        }

        return $salesPeople;
    }

    /**
     * @param  array<int, Branch>  $branches
     * @param  array<int, array{user: User, branch: Branch}>  $salesPeople
     */
    private function createTargets(User $owner, array $branches, array $salesPeople): void
    {
        $year = (int) now()->format('Y');
        $month = (int) now()->format('n');
        $allocations = [];

        foreach ($salesPeople as $salesPerson) {
            $targetUnits = random_int(2, 7);
            $targetRevenue = random_int(250, 750) * 100000;
            $branchId = $salesPerson['branch']->id;
            $allocations[$branchId]['units'] = ($allocations[$branchId]['units'] ?? 0) + $targetUnits;
            $allocations[$branchId]['revenue'] = ($allocations[$branchId]['revenue'] ?? 0) + $targetRevenue;

            SalesTarget::create([
                'sales_person_id' => $salesPerson['user']->id,
                'branch_id' => $branchId,
                'year' => $year,
                'month' => $month,
                'target_units' => $targetUnits,
                'target_revenue' => $targetRevenue,
                'commission_per_unit' => random_int(100, 300) * 1000,
                'created_by' => $owner->id,
            ]);
        }

        foreach ($branches as $branch) {
            $allocation = $allocations[$branch->id];

            BranchSalesTarget::create([
                'branch_id' => $branch->id,
                'year' => $year,
                'month' => $month,
                'target_units' => $allocation['units'] + random_int(1, 4),
                'target_revenue' => $allocation['revenue'] + (random_int(10, 30) * 1000000),
                'created_by' => $owner->id,
            ]);
        }
    }
}
