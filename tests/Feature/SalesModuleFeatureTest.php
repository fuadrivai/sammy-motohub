<?php

namespace Tests\Feature;

use App\Models\Branch;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleModel;
use App\Models\SalesLead;
use App\Models\SalesOrder;
use App\Models\SalesOrderDocument;
use App\Models\SalesPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SalesModuleFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_branch_sales_account_and_sales_users_cannot_access_inventory_management(): void
    {
        $admin = User::factory()->create();
        $branch = $this->createBranch('TEAM');

        $this->actingAs($admin)
            ->post(route('sales-team.store'), [
                'name' => 'Sales Cabang',
                'email' => 'sales.team@example.test',
                'branch_id' => $branch->id,
                'password' => 'secret-pass-123',
                'password_confirmation' => 'secret-pass-123',
            ])
            ->assertRedirect(route('sales-team.index'));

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
            ->assertSee(route('sales.documents.preview', [$fixture['sale'], $document]));

        $this->actingAs($fixture['salesPerson'])
            ->get(route('sales.documents.preview', [$fixture['sale'], $document]))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeaderContains('Content-Disposition', 'inline');

        $this->actingAs($otherSalesPerson)
            ->get(route('sales.documents.preview', [$fixture['sale'], $document]))
            ->assertForbidden();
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
}
