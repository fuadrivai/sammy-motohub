<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleModel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryFifoFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_fifo_report_lists_unsold_units_oldest_first_and_missing_dates_last(): void
    {
        $this->travelTo('2025-01-10 12:00:00');

        $admin = User::factory()->create();
        $branch = $this->createBranch('FIFO-LIST');
        $location = $this->createLocation($branch, 'FIFO-SHOW');
        $model = $this->createMotorcycleModel('FIFO-LIST');

        $oldestMotorcycle = $this->createMotorcycle($model, $location, 'FIFO-OLDEST', '2024-01-10');
        $oldestMotorcycle->update(['production_year' => 2019]);
        $this->createMotorcycle($model, $location, 'FIFO-RECENT', '2024-11-15', 'reserved');
        $this->createMotorcycle($model, $location, 'FIFO-NODATE', null);
        $this->createMotorcycle($model, $location, 'FIFO-SOLD', '2023-01-01', 'sold');

        $this->actingAs($admin)
            ->get(route('motorcycle-fifo'))
            ->assertOk()
            ->assertSeeInOrder(['FIFO-OLDEST', 'FIFO-RECENT', 'FIFO-NODATE'])
            ->assertSee('2019')
            ->assertSee('366 hari')
            ->assertSee('56 hari')
            ->assertDontSee('FIFO-SOLD');
    }

    public function test_branch_admin_only_sees_fifo_units_from_their_branch(): void
    {
        $ownBranch = $this->createBranch('FIFO-OWN');
        $otherBranch = $this->createBranch('FIFO-OTHER');
        $ownLocation = $this->createLocation($ownBranch, 'FIFO-OWN-SHOW');
        $otherLocation = $this->createLocation($otherBranch, 'FIFO-OTHER-SHOW');
        $model = $this->createMotorcycleModel('FIFO-SCOPE');
        $this->createMotorcycle($model, $ownLocation, 'FIFO-OWN-UNIT', '2024-01-10');
        $this->createMotorcycle($model, $otherLocation, 'FIFO-OTHER-UNIT', '2023-01-10');
        $branchAdmin = User::factory()->create([
            'role' => User::ROLE_BRANCH_ADMIN,
            'branch_id' => $ownBranch->id,
        ]);

        $this->actingAs($branchAdmin)
            ->get(route('motorcycle-fifo'))
            ->assertOk()
            ->assertSee('FIFO-OWN-UNIT')
            ->assertDontSee('FIFO-OTHER-UNIT');
    }

    public function test_fifo_report_requires_inventory_permission_and_valid_page_size(): void
    {
        $this->get(route('motorcycle-fifo'))
            ->assertRedirect(route('login'));

        $salesUser = User::factory()->create(['role' => User::ROLE_SALES]);
        $this->actingAs($salesUser)
            ->get(route('motorcycle-fifo'))
            ->assertForbidden();

        $admin = User::factory()->create();
        $this->actingAs($admin)
            ->get(route('motorcycle-fifo', ['per_page' => 3]))
            ->assertInvalid(['per_page']);
    }

    private function createBranch(string $code): Branch
    {
        return Branch::create([
            'code' => $code,
            'name' => $code,
            'address' => 'Jakarta',
            'is_active' => true,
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
            'code' => $code,
            'name' => $code,
        ]);

        return MotorcycleModel::create([
            'brand_id' => $brand->id,
            'code' => $code,
            'name' => $code,
        ]);
    }

    private function createMotorcycle(
        MotorcycleModel $model,
        Location $location,
        string $stockCode,
        ?string $arrivalDate,
        string $stockStatus = 'available',
    ): Motorcycle {
        return Motorcycle::create([
            'stock_code' => $stockCode,
            'motorcycle_model_id' => $model->id,
            'engine_number' => 'ENG-'.$stockCode,
            'chassis_number' => 'CHS-'.$stockCode,
            'production_year' => 2024,
            'arrival_date' => $arrivalDate,
            'condition' => 'new',
            'current_location_id' => $location->id,
            'stock_status' => $stockStatus,
        ]);
    }
}
