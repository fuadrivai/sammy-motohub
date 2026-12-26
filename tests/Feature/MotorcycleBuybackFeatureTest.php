<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleAcquisition;
use App\Models\MotorcycleModel;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MotorcycleBuybackFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_lookup_finds_a_previously_sold_motorcycle_and_shows_its_history(): void
    {
        $branch = $this->createBranch('LOOKUP');
        $location = $this->createLocation($branch, 'LOOKUP-SHOW');
        $motorcycle = $this->createMotorcycle($this->createMotorcycleModel(), 'LOOKUP', 'sold');
        $this->createAcquisition($motorcycle, $location, 'initial');
        $sale = $this->createSalesOrder($motorcycle, $branch, 'LOOKUP');
        $admin = $this->createBranchAdmin($branch);

        $this->actingAs($admin)
            ->post(route('motorcycle-buybacks.lookup'), [
                'engine_number' => ' ENGINE-LOOKUP ',
                'chassis_number' => 'FRAME-LOOKUP',
            ])
            ->assertRedirect(route('motorcycle-buybacks.create'));

        $this->actingAs($admin)
            ->get(route('motorcycle-buybacks.create'))
            ->assertOk()
            ->assertViewHas('matchStatus', 'sold')
            ->assertSee('BB-LOOKUP')
            ->assertSee($sale->so_number)
            ->assertSee(route('motorcycle-buybacks.store'));
    }

    public function test_buyback_reactivates_the_existing_motorcycle_and_preserves_each_acquisition_and_sale(): void
    {
        $branch = $this->createBranch('REACTIVATE');
        $oldLocation = $this->createLocation($branch, 'REACTIVATE-OLD');
        $newLocation = $this->createLocation($branch, 'REACTIVATE-NEW');
        $motorcycle = $this->createMotorcycle($this->createMotorcycleModel(), 'REACTIVATE', 'sold');
        $this->createAcquisition($motorcycle, $oldLocation, 'initial');
        $sale = $this->createSalesOrder($motorcycle, $branch, 'REACTIVATE');
        $admin = $this->createBranchAdmin($branch);

        $this->actingAs($admin)
            ->post(route('motorcycle-buybacks.store'), $this->buybackPayload($motorcycle, $newLocation))
            ->assertRedirect(route('motorcycles.show', $motorcycle));

        $motorcycle->refresh();
        $this->assertDatabaseCount('motorcycles', 1);
        $this->assertDatabaseHas('motorcycles', [
            'id' => $motorcycle->id,
            'stock_status' => 'available',
            'purchase_cost' => 2500000,
            'condition' => 'used',
            'current_location_id' => $newLocation->id,
            'selling_price' => null,
        ]);
        $this->assertSame('2026-12-20', $motorcycle->arrival_date->toDateString());
        $this->assertDatabaseCount('motorcycle_acquisitions', 2);
        $this->assertDatabaseHas('motorcycle_acquisitions', [
            'motorcycle_id' => $motorcycle->id,
            'acquisition_type' => 'buyback',
            'purchase_cost' => 2500000,
            'location_id' => $newLocation->id,
            'seller_name' => 'Pemilik sebelumnya',
        ]);
        $buyback = MotorcycleAcquisition::where('motorcycle_id', $motorcycle->id)
            ->where('acquisition_type', 'buyback')
            ->firstOrFail();
        $this->assertSame('2026-12-20', $buyback->acquired_at->toDateString());
        $this->assertDatabaseHas('sales_orders', [
            'id' => $sale->id,
            'motorcycle_id' => $motorcycle->id,
            'status' => 'delivered',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'motorcycle_id' => $motorcycle->id,
            'movement_type' => 'buyback',
            'to_location_id' => $newLocation->id,
        ]);
    }

    public function test_lookup_blocks_an_active_motorcycle_and_buyback_post_rechecks_its_status(): void
    {
        $branch = $this->createBranch('ACTIVE');
        $location = $this->createLocation($branch, 'ACTIVE-SHOW');
        $motorcycle = $this->createMotorcycle($this->createMotorcycleModel(), 'ACTIVE', 'available', $location);
        $this->createAcquisition($motorcycle, $location, 'initial');
        $admin = $this->createBranchAdmin($branch);

        $this->actingAs($admin)
            ->post(route('motorcycle-buybacks.lookup'), [
                'engine_number' => $motorcycle->engine_number,
                'chassis_number' => $motorcycle->chassis_number,
            ])
            ->assertRedirect(route('motorcycle-buybacks.create'));

        $this->actingAs($admin)
            ->get(route('motorcycle-buybacks.create'))
            ->assertOk()
            ->assertViewHas('matchStatus', 'active')
            ->assertDontSee('Simpan Motor Masuk Kembali');

        $this->actingAs($admin)
            ->post(route('motorcycle-buybacks.store'), $this->buybackPayload($motorcycle, $location))
            ->assertSessionHasErrors('engine_number');

        $this->actingAs($admin)
            ->get(route('motorcycle-buybacks.create'))
            ->assertOk()
            ->assertViewHas('matchStatus', 'active')
            ->assertSee('Unit ini masih tercatat aktif');

        $this->assertDatabaseCount('motorcycle_acquisitions', 1);
        $this->assertDatabaseHas('motorcycles', [
            'id' => $motorcycle->id,
            'stock_status' => 'available',
        ]);
    }

    public function test_lookup_flags_engine_and_chassis_numbers_that_match_different_motorcycles(): void
    {
        $branch = $this->createBranch('CONFLICT');
        $location = $this->createLocation($branch, 'CONFLICT-SHOW');
        $model = $this->createMotorcycleModel();
        $engineMotorcycle = $this->createMotorcycle($model, 'CONFLICT-A', 'sold');
        $chassisMotorcycle = $this->createMotorcycle($model, 'CONFLICT-B', 'sold');
        $this->createAcquisition($engineMotorcycle, $location, 'initial');
        $this->createAcquisition($chassisMotorcycle, $location, 'initial');
        $admin = $this->createBranchAdmin($branch);

        $this->actingAs($admin)
            ->post(route('motorcycle-buybacks.lookup'), [
                'engine_number' => $engineMotorcycle->engine_number,
                'chassis_number' => $chassisMotorcycle->chassis_number,
            ])
            ->assertRedirect(route('motorcycle-buybacks.create'));

        $this->actingAs($admin)
            ->get(route('motorcycle-buybacks.create'))
            ->assertOk()
            ->assertViewHas('matchStatus', 'conflict')
            ->assertSee('Nomor mesin dan nomor rangka mengarah ke data unit yang berbeda.');
    }

    public function test_lookup_offers_regular_inventory_registration_when_no_previous_unit_is_found(): void
    {
        $branch = $this->createBranch('NEW');
        $admin = $this->createBranchAdmin($branch);

        $this->actingAs($admin)
            ->post(route('motorcycle-buybacks.lookup'), [
                'engine_number' => 'NEW-ENGINE',
                'chassis_number' => 'NEW-FRAME',
            ])
            ->assertRedirect(route('motorcycle-buybacks.create'));

        $this->actingAs($admin)
            ->get(route('motorcycle-buybacks.create'))
            ->assertOk()
            ->assertViewHas('matchStatus', 'not_found')
            ->assertSee(route('motorcycles.create', [
                'engine_number' => 'NEW-ENGINE',
                'chassis_number' => 'NEW-FRAME',
            ]));

        $this->actingAs($admin)
            ->get(route('motorcycles.create', [
                'engine_number' => 'NEW-ENGINE',
                'chassis_number' => 'NEW-FRAME',
            ]))
            ->assertOk()
            ->assertSee('name="engine_number" value="NEW-ENGINE"', false)
            ->assertSee('name="chassis_number" value="NEW-FRAME"', false);
    }

    public function test_branch_admin_cannot_discover_a_sold_motorcycle_from_another_branch(): void
    {
        $ownBranch = $this->createBranch('OWN');
        $otherBranch = $this->createBranch('OTHER');
        $otherLocation = $this->createLocation($otherBranch, 'OTHER-SHOW');
        $motorcycle = $this->createMotorcycle($this->createMotorcycleModel(), 'OTHER', 'sold');
        $this->createAcquisition($motorcycle, $otherLocation, 'initial');
        $this->createSalesOrder($motorcycle, $otherBranch, 'OTHER');
        $admin = $this->createBranchAdmin($ownBranch);

        $this->actingAs($admin)
            ->post(route('motorcycle-buybacks.lookup'), [
                'engine_number' => $motorcycle->engine_number,
                'chassis_number' => $motorcycle->chassis_number,
            ])
            ->assertRedirect(route('motorcycle-buybacks.create'));

        $this->actingAs($admin)
            ->get(route('motorcycle-buybacks.create'))
            ->assertOk()
            ->assertViewHas('matchStatus', 'not_found')
            ->assertDontSee($motorcycle->stock_code);

        $this->actingAs($admin)
            ->post(route('motorcycle-buybacks.store'), $this->buybackPayload(
                $motorcycle,
                $this->createLocation($ownBranch, 'OWN-RECEIVE'),
            ))
            ->assertSessionHasErrors('engine_number');

        $this->assertDatabaseCount('motorcycle_acquisitions', 1);
        $this->assertDatabaseHas('motorcycles', [
            'id' => $motorcycle->id,
            'stock_status' => 'sold',
            'current_location_id' => null,
        ]);
    }

    public function test_branch_admin_cannot_post_a_buyback_to_another_branch_location(): void
    {
        $branch = $this->createBranch('LOCATION-OWN');
        $otherBranch = $this->createBranch('LOCATION-OTHER');
        $oldLocation = $this->createLocation($branch, 'LOCATION-OLD');
        $otherLocation = $this->createLocation($otherBranch, 'LOCATION-NEW');
        $motorcycle = $this->createMotorcycle($this->createMotorcycleModel(), 'LOCATION', 'sold');
        $this->createAcquisition($motorcycle, $oldLocation, 'initial');
        $this->createSalesOrder($motorcycle, $branch, 'LOCATION');
        $admin = $this->createBranchAdmin($branch);

        $this->actingAs($admin)
            ->post(route('motorcycle-buybacks.store'), $this->buybackPayload($motorcycle, $otherLocation))
            ->assertSessionHasErrors('current_location_id');

        $this->assertDatabaseCount('motorcycle_acquisitions', 1);
        $this->assertDatabaseHas('motorcycles', [
            'id' => $motorcycle->id,
            'stock_status' => 'sold',
            'current_location_id' => null,
        ]);
    }

    public function test_sales_users_cannot_access_the_buyback_flow(): void
    {
        $salesUser = User::factory()->create(['role' => User::ROLE_SALES]);

        $this->actingAs($salesUser)
            ->get(route('motorcycle-buybacks.create'))
            ->assertForbidden();
    }

    public function test_unauthenticated_users_are_redirected_to_login_from_the_buyback_flow(): void
    {
        $this->get(route('motorcycle-buybacks.create'))
            ->assertRedirect(route('login'));
    }

    /**
     * @return array<string, mixed>
     */
    private function buybackPayload(Motorcycle $motorcycle, Location $location): array
    {
        return [
            'engine_number' => $motorcycle->engine_number,
            'chassis_number' => $motorcycle->chassis_number,
            'acquired_at' => '2026-12-20',
            'purchase_cost' => 2500000,
            'current_location_id' => $location->id,
            'seller_name' => 'Pemilik sebelumnya',
            'notes' => 'Pembelian kembali untuk dijual sebagai motor bekas.',
        ];
    }

    private function createBranch(string $suffix): Branch
    {
        return Branch::create([
            'code' => 'BB-'.$suffix,
            'name' => 'Cabang '.$suffix,
            'is_active' => true,
        ]);
    }

    private function createBranchAdmin(Branch $branch): User
    {
        return User::factory()->create([
            'role' => User::ROLE_BRANCH_ADMIN,
            'branch_id' => $branch->id,
        ]);
    }

    private function createLocation(Branch $branch, string $suffix): Location
    {
        return Location::create([
            'branch_id' => $branch->id,
            'code' => 'BB-'.$suffix,
            'name' => 'Showroom '.$suffix,
            'type' => 'showroom',
            'is_active' => true,
        ]);
    }

    private function createMotorcycleModel(): MotorcycleModel
    {
        $brand = Brand::create([
            'code' => 'BB-BRAND',
            'name' => 'Honda',
        ]);

        return MotorcycleModel::create([
            'brand_id' => $brand->id,
            'code' => 'BB-MODEL',
            'name' => 'Vario',
        ]);
    }

    private function createMotorcycle(
        MotorcycleModel $model,
        string $suffix,
        string $stockStatus,
        ?Location $location = null,
    ): Motorcycle {
        return Motorcycle::create([
            'stock_code' => 'BB-'.$suffix,
            'motorcycle_model_id' => $model->id,
            'engine_number' => 'ENGINE-'.$suffix,
            'chassis_number' => 'FRAME-'.$suffix,
            'production_year' => 2024,
            'arrival_date' => '2024-01-10',
            'condition' => 'used',
            'current_location_id' => $stockStatus === 'sold' ? null : $location?->id,
            'stock_status' => $stockStatus,
            'purchase_cost' => 5000000,
            'selling_price' => 10000000,
        ]);
    }

    private function createAcquisition(
        Motorcycle $motorcycle,
        Location $location,
        string $acquisitionType,
    ): MotorcycleAcquisition {
        return MotorcycleAcquisition::create([
            'motorcycle_id' => $motorcycle->id,
            'acquisition_type' => $acquisitionType,
            'acquired_at' => $motorcycle->arrival_date,
            'purchase_cost' => $motorcycle->purchase_cost,
            'condition' => $motorcycle->condition,
            'location_id' => $location->id,
        ]);
    }

    private function createSalesOrder(Motorcycle $motorcycle, Branch $branch, string $suffix): SalesOrder
    {
        $customer = Customer::create([
            'code' => 'BB-CUS-'.$suffix,
            'name' => 'Pelanggan '.$suffix,
            'phone' => '08123456789',
            'source' => 'walk_in',
        ]);

        return SalesOrder::create([
            'so_number' => 'BB-SO-'.$suffix,
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'motorcycle_id' => $motorcycle->id,
            'selling_price' => 10000000,
            'total' => 10000000,
            'status' => 'delivered',
            'sale_date' => '2024-02-01',
        ]);
    }
}
