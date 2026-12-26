<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleModel;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesCustomerModalTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_customer_is_selected_when_returning_to_sales_order_form(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('sales.customers.store'), [
            'name' => 'Budi Santoso',
            'phone' => '08123456789',
            'source' => 'walk_in',
        ]);

        $customer = Customer::where('phone', '08123456789')->firstOrFail();

        $response->assertRedirect(route('sales.create', ['customer_id' => $customer->id]));

        $this->actingAs($user)
            ->get(route('sales.create', ['customer_id' => $customer->id]))
            ->assertOk()
            ->assertSee('value="'.$customer->id.'" selected', false);
    }

    public function test_sales_order_requires_a_motorcycle_to_reserve(): void
    {
        $user = User::factory()->create();
        $customer = Customer::create([
            'code' => 'CUS-TEST-001',
            'name' => 'Budi Santoso',
            'phone' => '08123456789',
            'source' => 'walk_in',
        ]);
        $branch = Branch::create([
            'code' => 'BR-TEST',
            'name' => 'Cabang Test',
            'is_active' => true,
        ]);
        $this->actingAs($user)
            ->post(route('sales.store'), [
                'customer_id' => $customer->id,
                'branch_id' => $branch->id,
                'source' => 'walk_in',
                'payment_method' => 'cash',
                'sale_date' => '2026-12-27',
                'selling_price' => 10000000,
            ])
            ->assertSessionHasErrors('motorcycle_id');

        $this->assertDatabaseCount('sales_orders', 0);
    }

    public function test_sales_order_saves_the_sale_date_and_reserves_the_selected_motorcycle(): void
    {
        $user = User::factory()->create();
        $customer = Customer::create([
            'code' => 'CUS-TEST-002',
            'name' => 'Siti Aminah',
            'phone' => '08123456780',
            'source' => 'walk_in',
        ]);
        $branch = Branch::create([
            'code' => 'BR-TEST',
            'name' => 'Cabang Test',
            'is_active' => true,
        ]);
        $salesPerson = User::factory()->create([
            'role' => 'sales',
            'branch_id' => $branch->id,
        ]);
        $location = Location::create([
            'branch_id' => $branch->id,
            'code' => 'LOC-TEST',
            'name' => 'Showroom Test',
            'type' => 'showroom',
            'is_active' => true,
        ]);
        $brand = Brand::create(['code' => 'BRAND-TEST', 'name' => 'Honda']);
        $motorcycleModel = MotorcycleModel::create([
            'brand_id' => $brand->id,
            'code' => 'MODEL-TEST',
            'name' => 'Vario',
        ]);
        $motorcycle = Motorcycle::create([
            'stock_code' => 'MTR-TEST-001',
            'motorcycle_model_id' => $motorcycleModel->id,
            'engine_number' => 'ENG-TEST-001',
            'chassis_number' => 'CHS-TEST-001',
            'condition' => 'new',
            'current_location_id' => $location->id,
            'stock_status' => 'available',
        ]);

        $this->actingAs($user)
            ->get(route('sales.create'))
            ->assertOk()
            ->assertSee('id="unit-search"', false)
            ->assertSee('id="unit-filter-branch"', false)
            ->assertSee('id="unit-filter-brand"', false)
            ->assertSee('id="unit-filter-variant"', false)
            ->assertSee('id="unit-filter-model"', false)
            ->assertSee('data-unit-brand="Honda"', false)
            ->assertSee('id="selected-unit-card"', false)
            ->assertSee('id="remove-selected-unit"', false);

        $this->actingAs($user)
            ->post(route('sales.store'), [
                'customer_id' => $customer->id,
                'branch_id' => $branch->id,
                'motorcycle_id' => $motorcycle->id,
                'sales_person_id' => $salesPerson->id,
                'source' => 'walk_in',
                'payment_method' => 'cash',
                'sale_date' => '2026-12-27',
                'selling_price' => 25000000,
                'discount' => 500000,
                'down_payment' => 0,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sales_orders', [
            'customer_id' => $customer->id,
            'motorcycle_id' => $motorcycle->id,
            'total' => 24500000,
        ]);
        $salesOrder = SalesOrder::where('motorcycle_id', $motorcycle->id)->firstOrFail();
        $this->assertSame('2026-12-27', $salesOrder->sale_date->toDateString());
        $this->assertDatabaseHas('motorcycles', [
            'id' => $motorcycle->id,
            'stock_status' => 'reserved',
        ]);
    }
}
