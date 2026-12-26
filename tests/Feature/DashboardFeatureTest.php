<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\BranchSalesTarget;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleModel;
use App\Models\SalesDelivery;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_monthly_sales_branch_targets_and_only_the_five_oldest_units(): void
    {
        $this->travelTo('2026-12-15 12:00:00');
        $branchA = $this->createBranch('DASH-A');
        $branchB = $this->createBranch('DASH-B');
        $locationA = $this->createLocation($branchA, 'DASH-A-SHOW');
        $locationB = $this->createLocation($branchB, 'DASH-B-SHOW');
        $modelA = $this->createMotorcycleModel('DASH-A');
        $modelB = $this->createMotorcycleModel('DASH-B');

        $this->createStockMotorcycle($modelA, $locationA, 'A-FIFO-1', '2024-01-01');
        $this->createStockMotorcycle($modelA, $locationA, 'A-FIFO-2', '2024-02-01', 'reserved');
        $this->createStockMotorcycle($modelA, $locationA, 'A-FIFO-3', '2024-03-01');
        $this->createStockMotorcycle($modelA, $locationA, 'A-FIFO-4', '2024-04-01');
        $this->createStockMotorcycle($modelA, $locationA, 'A-FIFO-5', '2024-05-01');
        $this->createStockMotorcycle($modelA, $locationA, 'A-FIFO-6', '2024-06-01');
        $this->createStockMotorcycle($modelB, $locationB, 'B-FIFO-OLDEST', '2023-12-01');
        $this->createStockMotorcycle($modelA, $locationA, 'A-TRANSIT', '2023-01-01', 'transit');

        $this->createDeliveredSale($branchA, $modelA, 'A-SALE-1', '2026-12-02 10:00:00', 12000000);
        $this->createDeliveredSale($branchA, $modelA, 'A-SALE-2', '2026-12-10 10:00:00', 15000000);
        $this->createDeliveredSale($branchB, $modelB, 'B-SALE-1', '2026-12-08 10:00:00', 28000000);
        $this->createDeliveredSale($branchB, $modelB, 'B-SALE-OLD', '2026-11-30 10:00:00', 99000000);
        $this->createBranchTarget($branchA, 10, 100000000);
        $this->createBranchTarget($branchB, 5, 50000000);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('salesUnits', 3)
            ->assertViewHas('salesRevenue', 55000000.0)
            ->assertViewHas('targetUnits', 15)
            ->assertViewHas('targetRevenue', 150000000.0)
            ->assertViewHas('targetUnitsProgress', 20.0)
            ->assertViewHas('targetRevenueProgress', 36.7)
            ->assertViewHas('inventorySummary', [
                'total' => 8,
                'available' => 6,
                'reserved' => 1,
                'transit' => 1,
            ])
            ->assertSeeInOrder([
                'B-FIFO-OLDEST',
                'A-FIFO-1',
                'A-FIFO-2',
                'A-FIFO-3',
                'A-FIFO-4',
            ])
            ->assertDontSee('A-FIFO-5')
            ->assertDontSee('A-FIFO-6')
            ->assertDontSee('A-TRANSIT')
            ->assertSee('Rp 55.000.000');

        $this->actingAs($admin)
            ->get(route('dashboard', ['branch_id' => $branchA->id]))
            ->assertOk()
            ->assertViewHas('branchId', $branchA->id)
            ->assertViewHas('salesUnits', 2)
            ->assertViewHas('salesRevenue', 27000000.0)
            ->assertViewHas('targetUnits', 10)
            ->assertViewHas('targetRevenue', 100000000.0)
            ->assertViewHas('inventorySummary', [
                'total' => 7,
                'available' => 5,
                'reserved' => 1,
                'transit' => 1,
            ])
            ->assertSeeInOrder([
                'A-FIFO-1',
                'A-FIFO-2',
                'A-FIFO-3',
                'A-FIFO-4',
                'A-FIFO-5',
            ])
            ->assertDontSee('A-FIFO-6')
            ->assertDontSee('B-FIFO-OLDEST');
    }

    public function test_global_dashboard_rejects_an_inactive_branch_filter(): void
    {
        $inactiveBranch = $this->createBranch('DASH-INACTIVE', false);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('dashboard', ['branch_id' => $inactiveBranch->id]))
            ->assertInvalid(['branch_id']);
    }

    private function createBranch(string $code, bool $isActive = true): Branch
    {
        return Branch::create([
            'code' => $code,
            'name' => $code,
            'is_active' => $isActive,
        ]);
    }

    private function createLocation(Branch $branch, string $code): Location
    {
        return Location::create([
            'branch_id' => $branch->id,
            'code' => $code,
            'name' => $code,
            'type' => 'showroom',
            'is_active' => true,
        ]);
    }

    private function createMotorcycleModel(string $code): MotorcycleModel
    {
        $brand = Brand::create([
            'code' => 'BRAND-'.$code,
            'name' => 'Brand '.$code,
        ]);

        return MotorcycleModel::create([
            'brand_id' => $brand->id,
            'code' => 'MODEL-'.$code,
            'name' => 'Model '.$code,
        ]);
    }

    private function createStockMotorcycle(
        MotorcycleModel $model,
        Location $location,
        string $stockCode,
        string $arrivalDate,
        string $stockStatus = 'available',
    ): Motorcycle {
        return Motorcycle::create([
            'stock_code' => $stockCode,
            'motorcycle_model_id' => $model->id,
            'engine_number' => 'ENG-'.$stockCode,
            'chassis_number' => 'CHS-'.$stockCode,
            'production_year' => 2024,
            'arrival_date' => $arrivalDate,
            'condition' => 'used',
            'current_location_id' => $location->id,
            'stock_status' => $stockStatus,
        ]);
    }

    private function createDeliveredSale(
        Branch $branch,
        MotorcycleModel $model,
        string $suffix,
        string $deliveredAt,
        int $total,
    ): SalesOrder {
        $motorcycle = Motorcycle::create([
            'stock_code' => 'DASH-SOLD-'.$suffix,
            'motorcycle_model_id' => $model->id,
            'engine_number' => 'ENG-DASH-SOLD-'.$suffix,
            'chassis_number' => 'CHS-DASH-SOLD-'.$suffix,
            'production_year' => 2024,
            'arrival_date' => '2024-01-01',
            'condition' => 'used',
            'current_location_id' => null,
            'stock_status' => 'sold',
        ]);
        $customer = Customer::create([
            'code' => 'DASH-CUSTOMER-'.$suffix,
            'name' => 'Customer '.$suffix,
            'phone' => '08123456789',
            'source' => 'walk_in',
        ]);
        $sale = SalesOrder::create([
            'so_number' => 'DASH-SO-'.$suffix,
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'motorcycle_id' => $motorcycle->id,
            'selling_price' => $total,
            'total' => $total,
            'status' => 'delivered',
            'sale_date' => substr($deliveredAt, 0, 10),
        ]);
        SalesDelivery::create([
            'sales_order_id' => $sale->id,
            'method' => 'pickup',
            'status' => 'delivered',
            'delivered_at' => $deliveredAt,
        ]);

        return $sale;
    }

    private function createBranchTarget(Branch $branch, int $units, int $revenue): BranchSalesTarget
    {
        return BranchSalesTarget::create([
            'branch_id' => $branch->id,
            'year' => now()->year,
            'month' => now()->month,
            'target_units' => $units,
            'target_revenue' => $revenue,
        ]);
    }
}
