<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\GoodsReceipt;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleModel;
use App\Models\PurchaseOrder;
use App\Models\SalesLead;
use App\Models\SalesOrder;
use App\Models\SalesOrderDocument;
use App\Models\SalesPayment;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SalesModuleFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_posting_a_purchase_receipt_records_a_purchase_acquisition_for_each_unit(): void
    {
        $fixture = $this->createSalesOrderFixture(branchSuffix: 'ACQUIRE');
        $supplier = Supplier::create([
            'code' => 'SUP-ACQUIRE',
            'name' => 'Supplier Acquisition',
            'is_active' => true,
        ]);

        $this->actingAs($fixture['admin'])
            ->post(route('purchasing.store'), [
                'supplier_id' => $supplier->id,
                'branch_id' => $fixture['branch']->id,
                'order_date' => today()->toDateString(),
                'tax' => 0,
                'items' => [[
                    'motorcycle_model_id' => $fixture['motorcycle']->motorcycle_model_id,
                    'motorcycle_variant_id' => null,
                    'quantity' => 1,
                    'unit_price' => 12000000,
                ]],
            ])
            ->assertRedirect();

        $purchaseOrder = PurchaseOrder::where('branch_id', $fixture['branch']->id)->firstOrFail();
        $purchaseOrderItem = $purchaseOrder->items()->firstOrFail();
        $this->actingAs($fixture['admin'])
            ->post(route('purchasing.receipt.store', $purchaseOrder), [
                'location_id' => $fixture['location']->id,
                'receipt_date' => today()->toDateString(),
                'units' => [[
                    'purchase_order_item_id' => $purchaseOrderItem->id,
                    'stock_code' => 'ACQUIRE-UNIT-01',
                    'engine_number' => 'ACQUIRE-ENGINE-01',
                    'chassis_number' => 'ACQUIRE-CHASSIS-01',
                ]],
            ])
            ->assertRedirect();

        $receipt = GoodsReceipt::where('purchase_order_id', $purchaseOrder->id)->firstOrFail();
        $this->actingAs($fixture['admin'])
            ->post(route('purchasing.receipt.post', $receipt))
            ->assertRedirect();

        $motorcycle = Motorcycle::where('stock_code', 'ACQUIRE-UNIT-01')->firstOrFail();
        $this->assertDatabaseHas('motorcycle_acquisitions', [
            'motorcycle_id' => $motorcycle->id,
            'acquisition_type' => 'purchase',
            'purchase_cost' => 12000000,
            'condition' => 'new',
            'location_id' => $fixture['location']->id,
        ]);
    }

    public function test_superadmin_can_create_branch_sales_account_and_sales_users_cannot_access_inventory_management(): void
    {
        $admin = User::factory()->create();
        $branch = $this->createBranch('TEAM');

        $this->actingAs($admin)
            ->post(route('users.store'), [
                'name' => 'Sales Cabang',
                'email' => 'sales.team@example.test',
                'role' => User::ROLE_SALES,
                'branch_id' => $branch->id,
                'password' => 'secret-pass-123',
                'password_confirmation' => 'secret-pass-123',
            ])
            ->assertRedirect(route('users.index'));

        $salesPerson = User::where('email', 'sales.team@example.test')->firstOrFail();
        $this->assertSame('sales', $salesPerson->role);
        $this->assertSame($branch->id, $salesPerson->branch_id);
        $this->assertTrue(Hash::check('secret-pass-123', $salesPerson->password));

        $this->actingAs($salesPerson)
            ->get(route('branches.index'))
            ->assertForbidden();

        $this->actingAs($salesPerson)
            ->get(route('sales-leads.index'))
            ->assertOk();
    }

    public function test_sales_person_owns_new_lead_and_other_sales_person_cannot_view_it(): void
    {
        $branch = $this->createBranch('LEAD');
        $salesPerson = $this->createSalesPerson($branch);
        $otherSalesPerson = $this->createSalesPerson($branch, 'other');

        $this->actingAs($salesPerson)
            ->post(route('sales-leads.store'), [
                'name' => 'Calon Pembeli',
                'phone' => '08111111111',
                'source' => 'sales_proposal',
                'branch_id' => $branch->id,
                'next_follow_up_at' => now()->addDay()->format('Y-m-d H:i:s'),
                'notes' => 'Tertarik motor matic.',
            ])
            ->assertRedirect();

        $lead = SalesLead::whereHas('customer', fn ($query) => $query->where('phone', '08111111111'))->firstOrFail();
        $this->assertSame($salesPerson->id, $lead->sales_person_id);
        $this->assertSame('new', $lead->status);
        $this->assertDatabaseHas('sales_lead_activities', [
            'sales_lead_id' => $lead->id,
            'activity_type' => 'lead_created',
        ]);

        $this->actingAs($salesPerson)
            ->post(route('sales-leads.activities.store', $lead), [
                'activity_type' => 'call',
                'description' => 'Sudah menghubungi customer.',
                'next_follow_up_at' => now()->addDays(2)->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sales_leads', [
            'id' => $lead->id,
            'status' => 'contacted',
        ]);
        $this->assertDatabaseHas('sales_lead_activities', [
            'sales_lead_id' => $lead->id,
            'activity_type' => 'call',
        ]);

        $this->actingAs($otherSalesPerson)
            ->get(route('sales-leads.show', $lead))
            ->assertForbidden();
    }

    public function test_branch_admin_only_sees_and_opens_sales_records_from_own_branch(): void
    {
        $ownFixture = $this->createSalesOrderFixture(branchSuffix: 'MGR-OWN');
        $otherFixture = $this->createSalesOrderFixture(branchSuffix: 'MGR-OTHER');
        $ownFixture['sale']->update(['status' => 'delivered']);
        $branchAdmin = User::factory()->create([
            'role' => User::ROLE_BRANCH_ADMIN,
            'branch_id' => $ownFixture['branch']->id,
        ]);
        $ownLead = $this->createLeadFor($ownFixture, 'walk_in');
        $otherLead = $this->createLeadFor($otherFixture, 'walk_in');

        $this->actingAs($branchAdmin)
            ->get(route('sales.index'))
            ->assertOk()
            ->assertSee($ownFixture['sale']->so_number)
            ->assertDontSee($otherFixture['sale']->so_number)
            ->assertViewHas('summary', fn ($summary) => (int) $summary->total_orders === 1
                && (int) $summary->in_progress_orders === 0
                && (int) $summary->delivered_orders === 1
                && (float) $summary->delivered_revenue === 10000000.0);

        $this->actingAs($branchAdmin)
            ->get(route('sales.show', $ownFixture['sale']))
            ->assertOk();

        $this->actingAs($branchAdmin)
            ->get(route('sales.show', $otherFixture['sale']))
            ->assertNotFound();

        $this->actingAs($branchAdmin)
            ->get(route('sales-leads.index'))
            ->assertOk()
            ->assertSee($ownLead->customer->name)
            ->assertDontSee($otherLead->customer->name);

        $this->actingAs($branchAdmin)
            ->get(route('sales-leads.show', $otherLead))
            ->assertNotFound();

        $this->actingAs($branchAdmin)
            ->get(route('motorcycles.index'))
            ->assertOk()
            ->assertSee($ownFixture['motorcycle']->stock_code)
            ->assertDontSee($otherFixture['motorcycle']->stock_code);

        $this->actingAs($branchAdmin)
            ->get(route('motorcycles.show', $ownFixture['motorcycle']))
            ->assertOk();

        $this->actingAs($branchAdmin)
            ->get(route('motorcycles.show', $otherFixture['motorcycle']))
            ->assertNotFound();

        $this->actingAs($branchAdmin)
            ->patch(route('motorcycles.update', $otherFixture['motorcycle']), [])
            ->assertNotFound();

        $this->actingAs($branchAdmin)
            ->get(route('motorcycle-stock-summary'))
            ->assertOk()
            ->assertViewHas('summary', fn ($summary) => $summary['total'] === 1)
            ->assertViewHas('aggregatedStock', fn ($rows) => collect($rows)->every(
                fn ($row) => (int) $row['branch_id'] === (int) $ownFixture['branch']->id,
            ));

        $this->actingAs($branchAdmin)
            ->get(route('motorcycle-masters.index'))
            ->assertOk()
            ->assertDontSee('Tambah Brand');

        $this->actingAs($branchAdmin)
            ->get(route('brands.create'))
            ->assertForbidden();
    }

    public function test_branch_admin_can_set_target_but_only_delivery_counts_for_performance_and_commission(): void
    {
        $fixture = $this->createSalesOrderFixture(branchSuffix: 'TARGET');
        $branchAdmin = User::factory()->create([
            'role' => User::ROLE_BRANCH_ADMIN,
            'branch_id' => $fixture['branch']->id,
        ]);
        $period = today()->format('Y-m');

        $this->actingAs($fixture['admin'])
            ->post(route('sales-branch-targets.store'), [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
                'target_units' => 1,
                'target_revenue' => 10000000,
            ])
            ->assertRedirect(route('sales-performance.index', [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
            ]));

        $this->actingAs($branchAdmin)
            ->post(route('sales-targets.store'), [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
                'sales_person_id' => $fixture['salesPerson']->id,
                'target_units' => 1,
                'target_revenue' => 10000000,
                'commission_per_unit' => 250000,
            ])
            ->assertRedirect(route('sales-performance.index', [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
            ]));

        $this->assertDatabaseHas('sales_targets', [
            'sales_person_id' => $fixture['salesPerson']->id,
            'branch_id' => $fixture['branch']->id,
            'year' => (int) today()->format('Y'),
            'month' => (int) today()->format('m'),
            'commission_per_unit' => 250000,
        ]);

        $this->actingAs($branchAdmin)
            ->get(route('sales-performance.index', ['period' => $period]))
            ->assertOk()
            ->assertViewHas('performance', function ($performance): bool {
                $row = $performance->first();
                $this->assertSame(0, $row['deliveredUnits']);
                $this->assertSame(0.0, $row['estimatedCommission']);

                return true;
            });

        $this->actingAs($fixture['salesPerson'])
            ->post(route('sales.payments.store', $fixture['sale']), [
                'amount' => 10000000,
                'payment_date' => today()->toDateString(),
                'reference_number' => 'TARGET-CASH',
            ])
            ->assertRedirect();
        $payment = SalesPayment::where('sales_order_id', $fixture['sale']->id)->firstOrFail();
        $this->actingAs($fixture['admin'])
            ->patch(route('sales.payments.review', [$fixture['sale'], $payment]), ['status' => 'confirmed'])
            ->assertRedirect();
        $this->actingAs($fixture['salesPerson'])
            ->post(route('sales.delivery.store', $fixture['sale']), [
                'method' => 'pickup',
                'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();
        $this->actingAs($fixture['salesPerson'])
            ->post(route('sales.delivery.confirm', $fixture['sale']), [
                'received_by' => 'Customer Target',
                'delivered_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $this->actingAs($branchAdmin)
            ->get(route('sales-performance.index', ['period' => $period]))
            ->assertOk()
            ->assertSee('Cara membaca alokasi')
            ->assertSee('Total target sales (unit)')
            ->assertSee('Total target sales (omzet)')
            ->assertSee('target cabang')
            ->assertSee('Rp 293.300.000')
            ->assertSee('Rp 272.300.000')
            ->assertSee('sisa Rp 21.000.000')
            ->assertSee('Angka ini adalah target yang dibagikan, bukan penjualan yang sudah terjadi.')
            ->assertViewHas('branchSummary', function ($branchSummary): bool {
                $row = $branchSummary->first();

                return $row['target']->target_units === 1
                    && $row['allocatedUnits'] === 1
                    && $row['remainingUnits'] === 0;
            })
            ->assertViewHas('performance', function ($performance): bool {
                $row = $performance->first();
                $this->assertSame(1, $row['deliveredUnits']);
                $this->assertSame(10000000.0, $row['deliveredRevenue']);
                $this->assertSame(250000.0, $row['estimatedCommission']);

                return true;
            });

        $this->actingAs($fixture['salesPerson'])
            ->get(route('sales-performance.index', ['period' => $period]))
            ->assertOk()
            ->assertViewHas('branchSummary', fn ($branchSummary): bool => $branchSummary->isEmpty())
            ->assertViewHas('performance', fn ($performance): bool => $performance->count() === 1)
            ->assertDontSee('Target dan alokasi per cabang');

        $otherFixture = $this->createSalesOrderFixture(branchSuffix: 'TARGET-OTHER');
        $this->actingAs($branchAdmin)
            ->post(route('sales-targets.store'), [
                'period' => $period,
                'branch_id' => $otherFixture['branch']->id,
                'sales_person_id' => $otherFixture['salesPerson']->id,
                'target_units' => 1,
                'target_revenue' => 10000000,
                'commission_per_unit' => 100000,
            ])
            ->assertSessionHasErrors('branch_id');
    }

    public function test_global_manager_sets_branch_target_and_branch_admin_allocates_within_quota(): void
    {
        $fixture = $this->createSalesOrderFixture(branchSuffix: 'BRANCH-TARGET');
        $director = User::factory()->create(['role' => User::ROLE_DIRECTOR]);
        $owner = User::factory()->create(['role' => User::ROLE_OWNER]);
        $branchAdmin = User::factory()->create([
            'role' => User::ROLE_BRANCH_ADMIN,
            'branch_id' => $fixture['branch']->id,
        ]);
        $secondSalesPerson = $this->createSalesPerson($fixture['branch'], 'quota');
        $period = today()->format('Y-m');

        $this->actingAs($branchAdmin)
            ->post(route('sales-targets.store'), [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
                'sales_person_id' => $fixture['salesPerson']->id,
                'target_units' => 1,
                'target_revenue' => 10000000,
                'commission_per_unit' => 250000,
            ])
            ->assertSessionHasErrors('period');

        $this->actingAs($director)
            ->post(route('sales-branch-targets.store'), [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
                'target_units' => 2,
                'target_revenue' => 20000000,
            ])
            ->assertRedirect(route('sales-performance.index', [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
            ]));

        $this->assertDatabaseHas('branch_sales_targets', [
            'branch_id' => $fixture['branch']->id,
            'year' => (int) today()->format('Y'),
            'month' => (int) today()->format('m'),
            'target_units' => 2,
            'target_revenue' => 20000000,
            'created_by' => $director->id,
        ]);

        $this->actingAs($owner)
            ->post(route('sales-branch-targets.store'), [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
                'target_units' => 2,
                'target_revenue' => 20000000,
            ])
            ->assertRedirect(route('sales-performance.index', [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
            ]));

        $this->actingAs($branchAdmin)
            ->post(route('sales-targets.store'), [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
                'sales_person_id' => $fixture['salesPerson']->id,
                'target_units' => 2,
                'target_revenue' => 20000000,
                'commission_per_unit' => 250000,
            ])
            ->assertRedirect(route('sales-performance.index', [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
            ]));

        $this->actingAs($branchAdmin)
            ->from(route('sales-performance.index', ['period' => $period]))
            ->post(route('sales-targets.store'), [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
                'sales_person_id' => $secondSalesPerson->id,
                'target_units' => 1,
                'target_revenue' => 1,
                'commission_per_unit' => 0,
            ])
            ->assertRedirect(route('sales-performance.index', ['period' => $period]))
            ->assertSessionHasErrors(['target_units', 'target_revenue']);

        $this->assertDatabaseMissing('sales_targets', [
            'sales_person_id' => $secondSalesPerson->id,
            'year' => (int) today()->format('Y'),
            'month' => (int) today()->format('m'),
        ]);

        $this->actingAs($fixture['admin'])
            ->post(route('sales-branch-targets.store'), [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
                'target_units' => 1,
                'target_revenue' => 10000000,
            ])
            ->assertRedirect(route('sales-performance.index', [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
            ]));

        $this->assertDatabaseHas('sales_targets', [
            'sales_person_id' => $fixture['salesPerson']->id,
            'branch_id' => $fixture['branch']->id,
            'target_units' => 2,
            'target_revenue' => 20000000,
        ]);

        $this->actingAs($branchAdmin)
            ->get(route('sales-performance.index', ['period' => $period]))
            ->assertOk()
            ->assertViewHas('branchSummary', fn ($branchSummary): bool => $branchSummary->first()['overAllocated']);

        $this->actingAs($branchAdmin)
            ->post(route('sales-targets.store'), [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
                'sales_person_id' => $fixture['salesPerson']->id,
                'target_units' => 1,
                'target_revenue' => 10000000,
                'commission_per_unit' => 250000,
            ])
            ->assertRedirect(route('sales-performance.index', [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
            ]));

        $this->actingAs($fixture['admin'])
            ->post(route('sales-targets.store'), [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
                'sales_person_id' => $fixture['salesPerson']->id,
                'target_units' => 0,
                'target_revenue' => 0,
                'commission_per_unit' => 0,
            ])
            ->assertForbidden();

        $this->actingAs($branchAdmin)
            ->post(route('sales-branch-targets.store'), [
                'period' => $period,
                'branch_id' => $fixture['branch']->id,
                'target_units' => 10,
                'target_revenue' => 100000000,
            ])
            ->assertForbidden();
    }

    public function test_branch_admin_purchase_order_is_forced_to_own_branch_and_other_orders_are_hidden(): void
    {
        $ownFixture = $this->createSalesOrderFixture(branchSuffix: 'PO-OWN');
        $otherFixture = $this->createSalesOrderFixture(branchSuffix: 'PO-OTHER');
        $branchAdmin = User::factory()->create([
            'role' => User::ROLE_BRANCH_ADMIN,
            'branch_id' => $ownFixture['branch']->id,
        ]);
        $supplier = Supplier::create([
            'code' => 'SUP-'.$ownFixture['branch']->id,
            'name' => 'Supplier Test',
            'is_active' => true,
        ]);

        $this->actingAs($branchAdmin)
            ->post(route('purchasing.store'), [
                'supplier_id' => $supplier->id,
                'branch_id' => $otherFixture['branch']->id,
                'order_date' => today()->toDateString(),
                'tax' => 0,
                'items' => [[
                    'motorcycle_model_id' => $ownFixture['motorcycle']->motorcycle_model_id,
                    'motorcycle_variant_id' => null,
                    'quantity' => 1,
                    'unit_price' => 10000000,
                ]],
            ])
            ->assertRedirect();

        $ownPurchaseOrder = PurchaseOrder::where('branch_id', $ownFixture['branch']->id)->firstOrFail();
        $this->assertDatabaseHas('purchase_orders', [
            'id' => $ownPurchaseOrder->id,
            'branch_id' => $ownFixture['branch']->id,
        ]);

        $this->actingAs($ownFixture['admin'])
            ->post(route('purchasing.store'), [
                'supplier_id' => $supplier->id,
                'branch_id' => $otherFixture['branch']->id,
                'order_date' => today()->toDateString(),
                'tax' => 0,
                'items' => [[
                    'motorcycle_model_id' => $otherFixture['motorcycle']->motorcycle_model_id,
                    'motorcycle_variant_id' => null,
                    'quantity' => 1,
                    'unit_price' => 10000000,
                ]],
            ])
            ->assertRedirect();

        $otherPurchaseOrder = PurchaseOrder::where('branch_id', $otherFixture['branch']->id)->firstOrFail();
        $this->actingAs($branchAdmin)
            ->get(route('purchasing.index'))
            ->assertOk()
            ->assertSee($ownPurchaseOrder->po_number)
            ->assertDontSee($otherPurchaseOrder->po_number);

        $this->actingAs($branchAdmin)
            ->get(route('purchasing.show', $otherPurchaseOrder))
            ->assertNotFound();

        $this->actingAs($branchAdmin)
            ->get(route('purchasing.receipt.create', $ownPurchaseOrder))
            ->assertOk()
            ->assertSee($ownFixture['location']->name)
            ->assertDontSee($otherFixture['location']->name);

        $this->actingAs($branchAdmin)
            ->post(route('stock-transfers.store'), [
                'from_location_id' => $ownFixture['location']->id,
                'to_location_id' => $otherFixture['location']->id,
                'motorcycle_ids' => [$ownFixture['motorcycle']->id],
            ])
            ->assertNotFound();

        $this->actingAs($branchAdmin)
            ->get(route('stock-transfers.available-units', ['location_id' => $otherFixture['location']->id]))
            ->assertNotFound();

        $ownFixture['motorcycle']->update(['stock_status' => 'available']);
        $this->actingAs($ownFixture['admin'])
            ->post(route('stock-transfers.store'), [
                'from_location_id' => $ownFixture['location']->id,
                'to_location_id' => $otherFixture['location']->id,
                'motorcycle_ids' => [$ownFixture['motorcycle']->id],
            ])
            ->assertRedirect();
        $crossBranchTransfer = StockTransfer::latest()->firstOrFail();

        $this->actingAs($branchAdmin)
            ->get(route('stock-transfers.show', $crossBranchTransfer))
            ->assertNotFound();

        $this->actingAs($branchAdmin)
            ->post(route('stock-transfers.dispatch', $crossBranchTransfer))
            ->assertNotFound();

        $this->actingAs($branchAdmin)
            ->post(route('purchasing.suppliers'), [
                'code' => 'BRANCH-SUPPLIER',
                'name' => 'Supplier',
            ])
            ->assertForbidden();
    }

    public function test_sales_list_filters_results_and_summary_by_the_submitted_criteria(): void
    {
        $matchingFixture = $this->createSalesOrderFixture(branchSuffix: 'FILTER-MATCH');
        $otherFixture = $this->createSalesOrderFixture(branchSuffix: 'FILTER-OTHER');
        $saleDate = today()->subDay()->toDateString();
        $matchingFixture['sale']->update([
            'sale_date' => $saleDate,
            'status' => 'delivered',
        ]);
        $otherFixture['sale']->update([
            'sale_date' => $saleDate,
            'status' => 'reserved',
        ]);
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('sales.index', [
                'search' => $matchingFixture['sale']->so_number,
                'date_from' => $saleDate,
                'date_to' => $saleDate,
                'status' => 'delivered',
                'source' => 'walk_in',
                'payment_method' => 'cash',
                'branch_id' => $matchingFixture['branch']->id,
                'sales_person_id' => $matchingFixture['salesPerson']->id,
                'per_page' => 5,
            ]))
            ->assertOk()
            ->assertSee('name="per_page" onchange="this.form.submit()"', false)
            ->assertSee($matchingFixture['sale']->so_number)
            ->assertDontSee($otherFixture['sale']->so_number)
            ->assertViewHas('summary', function ($summary): bool {
                $this->assertSame(1, (int) $summary->total_orders);
                $this->assertSame(0, (int) $summary->in_progress_orders);
                $this->assertSame(1, (int) $summary->delivered_orders);
                $this->assertSame(10000000.0, (float) $summary->delivered_revenue);

                return true;
            })
            ->assertViewHas('salesOrders', function ($salesOrders) use ($matchingFixture): bool {
                $this->assertSame(5, $salesOrders->perPage());
                $this->assertSame(1, $salesOrders->total());
                $this->assertSame($matchingFixture['sale']->id, $salesOrders->first()->id);
                $this->assertStringContainsString('per_page=5', $salesOrders->url(2));

                return true;
            });
    }

    public function test_motorcycle_list_uses_selected_page_length_and_preserves_filters(): void
    {
        $fixture = $this->createSalesOrderFixture(branchSuffix: 'MOTOR-PAGE');

        $this->actingAs($fixture['admin'])
            ->get(route('motorcycles.index', [
                'branch' => $fixture['branch']->id,
                'per_page' => 200,
            ]))
            ->assertOk()
            ->assertSee('name="per_page" onchange="this.form.submit()"', false)
            ->assertViewHas('motorcycles', function ($motorcycles) use ($fixture): bool {
                $this->assertSame(200, $motorcycles->perPage());
                $this->assertSame(1, $motorcycles->total());
                $this->assertSame($fixture['motorcycle']->id, $motorcycles->first()->id);
                $this->assertStringContainsString('per_page=200', $motorcycles->url(2));
                $this->assertStringContainsString('branch='.$fixture['branch']->id, $motorcycles->url(2));

                return true;
            });
    }

    public function test_sales_and_motorcycle_lists_reject_unsupported_page_lengths(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)
            ->get(route('sales.index', ['per_page' => 25]))
            ->assertRedirect()
            ->assertSessionHasErrors('per_page');

        $this->actingAs($admin)
            ->get(route('motorcycles.index', ['per_page' => 25]))
            ->assertRedirect()
            ->assertSessionHasErrors('per_page');
    }

    public function test_cash_order_is_ranked_only_after_verified_payment_and_delivery(): void
    {
        $fixture = $this->createSalesOrderFixture();
        $admin = User::factory()->create();
        $salesPerson = $fixture['salesPerson'];
        $sale = $fixture['sale'];

        $this->actingAs($salesPerson)
            ->post(route('sales.payments.store', $sale), [
                'amount' => 10000000,
                'payment_date' => today()->toDateString(),
                'reference_number' => 'CASH-001',
            ])
            ->assertRedirect();

        $payment = SalesPayment::where('sales_order_id', $sale->id)->firstOrFail();
        $this->assertSame('pending', $payment->status);
        $this->assertDatabaseHas('sales_orders', ['id' => $sale->id, 'status' => 'reserved']);

        $this->actingAs($admin)
            ->patch(route('sales.payments.review', [$sale, $payment]), ['status' => 'confirmed'])
            ->assertRedirect();

        $this->assertDatabaseHas('sales_orders', ['id' => $sale->id, 'status' => 'paid']);

        $this->actingAs($salesPerson)
            ->post(route('sales.delivery.store', $sale), [
                'method' => 'pickup',
                'scheduled_at' => now()->addDay()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $this->actingAs($salesPerson)
            ->post(route('sales.delivery.confirm', $sale), [
                'received_by' => 'Customer Test',
                'delivered_at' => now()->format('Y-m-d H:i:s'),
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sales_orders', ['id' => $sale->id, 'status' => 'delivered']);
        $this->assertDatabaseHas('motorcycles', [
            'id' => $fixture['motorcycle']->id,
            'stock_status' => 'sold',
            'current_location_id' => null,
        ]);
        $this->assertDatabaseHas('sales_deliveries', [
            'sales_order_id' => $sale->id,
            'status' => 'delivered',
            'received_by' => 'Customer Test',
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'motorcycle_id' => $fixture['motorcycle']->id,
            'movement_type' => 'sale',
            'from_location_id' => $fixture['location']->id,
        ]);

        $this->actingAs($admin)
            ->get(route('sales-ranking.index', [
                'start_date' => today()->toDateString(),
                'end_date' => today()->toDateString(),
                'branch_id' => $fixture['branch']->id,
            ]))
            ->assertOk()
            ->assertSee($salesPerson->name)
            ->assertSee('10.000.000');
    }

    public function test_leasing_requires_documents_and_passed_survey_before_submission(): void
    {
        $fixture = $this->createSalesOrderFixture('leasing', 2500000);
        $sale = $fixture['sale'];
        $salesPerson = $fixture['salesPerson'];
        $admin = User::factory()->create();

        $this->actingAs($salesPerson)
            ->post(route('sales.credit-applications.store', $sale), [
                'requested_amount' => 7500000,
                'down_payment' => 2500000,
                'tenor' => 24,
                'status' => 'submitted',
            ])
            ->assertSessionHasErrors('status');

        $this->assertDatabaseCount('credit_applications', 0);

        Storage::fake('local');
        foreach ([
            'identity_card' => 'ktp.pdf',
            'family_card' => 'kk.pdf',
            'income_proof' => 'income.pdf',
        ] as $documentType => $filename) {
            $this->actingAs($salesPerson)
                ->post(route('sales.documents.store', $sale), [
                    'document_type' => $documentType,
                    'file' => UploadedFile::fake()->create($filename, 128, 'application/pdf'),
                ])
                ->assertRedirect();
        }

        $documents = SalesOrderDocument::where('sales_order_id', $sale->id)->get();
        $this->assertCount(3, $documents);
        foreach ($documents as $document) {
            Storage::disk('local')->assertExists($document->file_path);
        }

        $this->actingAs($salesPerson)
            ->post(route('sales.surveys.store', $sale), [
                'status' => 'passed',
                'scheduled_date' => today()->toDateString(),
                'address' => 'Alamat customer',
                'result' => 'Survey dinyatakan lolos.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sales_surveys', [
            'sales_order_id' => $sale->id,
            'status' => 'passed',
        ]);

        $this->actingAs($salesPerson)
            ->post(route('sales.credit-applications.store', $sale), [
                'requested_amount' => 7500000,
                'down_payment' => 2500000,
                'tenor' => 24,
                'status' => 'submitted',
            ])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('sales.credit-applications.store', $sale), [
                'requested_amount' => 7500000,
                'down_payment' => 2500000,
                'tenor' => 24,
                'status' => 'approved',
            ])
            ->assertRedirect();

        $this->actingAs($salesPerson)
            ->post(route('sales.payments.store', $sale), [
                'amount' => 2500000,
                'payment_date' => today()->toDateString(),
                'reference_number' => 'DP-001',
            ])
            ->assertRedirect();

        $payment = SalesPayment::where('sales_order_id', $sale->id)->firstOrFail();
        $this->actingAs($admin)
            ->patch(route('sales.payments.review', [$sale, $payment]), ['status' => 'confirmed'])
            ->assertRedirect();

        $this->assertDatabaseHas('sales_orders', ['id' => $sale->id, 'status' => 'dp_paid']);
    }

    public function test_sales_owner_can_preview_private_customer_document_but_other_sales_cannot(): void
    {
        $fixture = $this->createSalesOrderFixture();
        $otherSalesPerson = $this->createSalesPerson($fixture['branch'], 'other-preview');
        Storage::fake('local');
        $filePath = UploadedFile::fake()
            ->create('identity-card.pdf', 128, 'application/pdf')
            ->store('sales-orders/'.$fixture['sale']->id.'/documents', 'local');
        $document = $fixture['sale']->documents()->create([
            'document_type' => 'identity_card',
            'file_path' => $filePath,
            'status' => 'received',
            'created_by_id' => $fixture['salesPerson']->id,
        ]);

        $this->actingAs($fixture['salesPerson'])
            ->get(route('sales.show', $fixture['sale']))
            ->assertOk()
            ->assertSee('id="document-preview-card-'.$document->id.'"', false)
            ->assertSee(route('sales.documents.preview', [$fixture['sale'], $document]))
            ->assertSee(route('sales.documents.destroy', [$fixture['sale'], $document]));

        $this->actingAs($fixture['salesPerson'])
            ->get(route('sales.documents.preview', [$fixture['sale'], $document]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeaderContains('Content-Disposition', 'inline');

        $this->actingAs($otherSalesPerson)
            ->get(route('sales.documents.preview', [$fixture['sale'], $document]))
            ->assertForbidden();
    }

    public function test_sales_owner_can_delete_customer_document_but_other_sales_cannot(): void
    {
        $fixture = $this->createSalesOrderFixture();
        $otherSalesPerson = $this->createSalesPerson($fixture['branch'], 'other-delete');
        Storage::fake('local');
        $filePath = 'sales-orders/'.$fixture['sale']->id.'/documents/customer-id.pdf';
        Storage::disk('local')->put($filePath, 'private document');
        $document = $fixture['sale']->documents()->create([
            'document_type' => 'identity_card',
            'file_path' => $filePath,
            'status' => 'received',
            'created_by_id' => $fixture['salesPerson']->id,
        ]);

        $this->actingAs($otherSalesPerson)
            ->delete(route('sales.documents.destroy', [$fixture['sale'], $document]))
            ->assertForbidden();

        Storage::disk('local')->assertExists($filePath);
        $this->assertDatabaseHas('sales_order_documents', ['id' => $document->id]);

        $this->actingAs($fixture['salesPerson'])
            ->delete(route('sales.documents.destroy', [$fixture['sale'], $document]))
            ->assertRedirect()
            ->assertSessionHas('success', 'Dokumen berhasil dihapus.');

        Storage::disk('local')->assertMissing($filePath);
        $this->assertDatabaseMissing('sales_order_documents', ['id' => $document->id]);
    }

    public function test_customer_documents_cannot_be_deleted_after_a_sales_order_is_finalized(): void
    {
        $fixture = $this->createSalesOrderFixture();
        $fixture['sale']->update(['status' => 'delivered']);
        Storage::fake('local');
        $filePath = 'sales-orders/'.$fixture['sale']->id.'/documents/customer-id.pdf';
        Storage::disk('local')->put($filePath, 'private document');
        $document = $fixture['sale']->documents()->create([
            'document_type' => 'identity_card',
            'file_path' => $filePath,
            'status' => 'received',
            'created_by_id' => $fixture['salesPerson']->id,
        ]);

        $this->actingAs($fixture['salesPerson'])
            ->delete(route('sales.documents.destroy', [$fixture['sale'], $document]))
            ->assertSessionHasErrors('document');

        Storage::disk('local')->assertExists($filePath);
        $this->assertDatabaseHas('sales_order_documents', ['id' => $document->id]);
    }

    public function test_document_preview_returns_404_when_document_belongs_to_another_order(): void
    {
        $fixture = $this->createSalesOrderFixture();
        $otherFixture = $this->createSalesOrderFixture(branchSuffix: 'OTHER');
        Storage::fake('local');
        $filePath = UploadedFile::fake()
            ->create('other-order.pdf', 128, 'application/pdf')
            ->store('sales-orders/'.$otherFixture['sale']->id.'/documents', 'local');
        $document = $otherFixture['sale']->documents()->create([
            'document_type' => 'identity_card',
            'file_path' => $filePath,
            'status' => 'received',
            'created_by_id' => $otherFixture['salesPerson']->id,
        ]);

        $this->actingAs($fixture['salesPerson'])
            ->get(route('sales.documents.preview', [$fixture['sale'], $document]))
            ->assertNotFound();

        $this->actingAs($fixture['salesPerson'])
            ->delete(route('sales.documents.destroy', [$fixture['sale'], $document]))
            ->assertNotFound();

        Storage::disk('local')->assertExists($filePath);
        $this->assertDatabaseHas('sales_order_documents', ['id' => $document->id]);
    }

    public function test_document_preview_returns_415_when_file_mime_type_is_unsupported(): void
    {
        $fixture = $this->createSalesOrderFixture();
        Storage::fake('local');
        $filePath = 'sales-orders/'.$fixture['sale']->id.'/documents/untrusted.html';
        Storage::disk('local')->put($filePath, '<script>alert(1)</script>');
        $document = $fixture['sale']->documents()->create([
            'document_type' => 'other',
            'file_path' => $filePath,
            'status' => 'received',
            'created_by_id' => $fixture['salesPerson']->id,
        ]);

        $this->actingAs($fixture['salesPerson'])
            ->get(route('sales.documents.preview', [$fixture['sale'], $document]))
            ->assertUnsupportedMediaType();
    }

    public function test_cancelling_order_releases_reserved_motorcycle_and_marks_linked_lead_lost(): void
    {
        $fixture = $this->createSalesOrderFixture();
        $lead = SalesLead::create([
            'customer_id' => $fixture['customer']->id,
            'branch_id' => $fixture['branch']->id,
            'sales_person_id' => $fixture['salesPerson']->id,
            'created_by_id' => $fixture['salesPerson']->id,
            'source' => 'walk_in',
            'status' => 'in_progress',
        ]);
        $fixture['sale']->update(['sales_lead_id' => $lead->id]);

        $this->actingAs($fixture['salesPerson'])
            ->post(route('sales.cancel', $fixture['sale']), [
                'reason' => 'Customer membatalkan pembelian.',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sales_orders', ['id' => $fixture['sale']->id, 'status' => 'cancelled']);
        $this->assertDatabaseHas('motorcycles', [
            'id' => $fixture['motorcycle']->id,
            'stock_status' => 'available',
            'current_location_id' => $fixture['location']->id,
        ]);
        $this->assertDatabaseHas('sales_leads', [
            'id' => $lead->id,
            'status' => 'lost',
            'lost_reason' => 'Customer membatalkan pembelian.',
        ]);
    }

    /**
     * @return array{admin: User, branch: Branch, location: Location, salesPerson: User, customer: Customer, motorcycle: Motorcycle, sale: SalesOrder}
     */
    private function createSalesOrderFixture(
        string $paymentMethod = 'cash',
        float $downPayment = 0,
        string $branchSuffix = 'ORDER',
    ): array {
        $admin = User::factory()->create();
        $branch = $this->createBranch($branchSuffix);
        $salesPerson = $this->createSalesPerson($branch, 'order');
        $location = Location::create([
            'branch_id' => $branch->id,
            'code' => 'SHOWROOM-'.$branch->id,
            'name' => 'Showroom '.$branch->name,
            'type' => 'showroom',
            'is_active' => true,
        ]);
        $brand = Brand::create(['code' => 'BRAND-'.$branch->id, 'name' => 'Honda']);
        $motorcycleModel = MotorcycleModel::create([
            'brand_id' => $brand->id,
            'code' => 'MODEL-'.$branch->id,
            'name' => 'Vario',
        ]);
        $motorcycle = Motorcycle::create([
            'stock_code' => 'MTR-'.$branch->id.'-001',
            'motorcycle_model_id' => $motorcycleModel->id,
            'engine_number' => 'ENG-'.$branch->id.'-001',
            'chassis_number' => 'CHS-'.$branch->id.'-001',
            'condition' => 'new',
            'current_location_id' => $location->id,
            'stock_status' => 'reserved',
        ]);
        $customer = Customer::create([
            'code' => 'CUS-'.$branch->id,
            'name' => 'Customer '.$branch->id,
            'phone' => '0812345'.str_pad((string) $branch->id, 4, '0', STR_PAD_LEFT),
            'source' => 'walk_in',
        ]);
        $sale = SalesOrder::create([
            'so_number' => 'SO-TEST-'.$branch->id,
            'customer_id' => $customer->id,
            'branch_id' => $branch->id,
            'motorcycle_id' => $motorcycle->id,
            'sales_person_id' => $salesPerson->id,
            'created_by_id' => $salesPerson->id,
            'source' => 'walk_in',
            'payment_method' => $paymentMethod,
            'selling_price' => 10000000,
            'discount' => 0,
            'down_payment' => $downPayment,
            'total' => 10000000,
            'status' => 'reserved',
            'sale_date' => today()->toDateString(),
        ]);

        return compact('admin', 'branch', 'location', 'salesPerson', 'customer', 'motorcycle', 'sale');
    }

    private function createBranch(string $suffix): Branch
    {
        return Branch::create([
            'code' => 'BR-'.$suffix,
            'name' => 'Cabang '.$suffix,
            'is_active' => true,
        ]);
    }

    private function createSalesPerson(Branch $branch, string $suffix = 'sales'): User
    {
        return User::factory()->create([
            'name' => 'Sales '.$suffix,
            'role' => 'sales',
            'branch_id' => $branch->id,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array{branch: Branch, salesPerson: User, customer: Customer}  $fixture
     */
    private function createLeadFor(array $fixture, string $source): SalesLead
    {
        return SalesLead::create([
            'customer_id' => $fixture['customer']->id,
            'branch_id' => $fixture['branch']->id,
            'sales_person_id' => $fixture['salesPerson']->id,
            'created_by_id' => $fixture['salesPerson']->id,
            'source' => $source,
            'status' => 'new',
        ]);
    }
}
