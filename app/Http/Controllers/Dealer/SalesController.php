<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Motorcycle;
use App\Models\Role;
use App\Models\SalesLead;
use App\Models\SalesOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesController extends Controller
{
    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [5, 10, 15, 20, 100, 200];

    /**
     * @var array<string, string>
     */
    private const STATUS_OPTIONS = [
        'reserved' => 'Reservasi',
        'survey_scheduled' => 'Survei dijadwalkan',
        'survey_passed' => 'Survei lolos',
        'survey_failed' => 'Survei gagal',
        'leasing_draft' => 'Draft leasing',
        'leasing_submitted' => 'Diajukan ke leasing',
        'leasing_approved' => 'Leasing disetujui',
        'leasing_rejected' => 'Leasing ditolak',
        'payment_pending' => 'Menunggu pembayaran',
        'dp_paid' => 'DP dibayar',
        'paid' => 'Lunas',
        'delivery_scheduled' => 'Serah-terima dijadwalkan',
        'delivered' => 'Diserahterimakan',
        'cancelled' => 'Dibatalkan',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUS_OPTIONS))],
            'source' => ['nullable', Rule::in(['walk_in', 'sales_proposal'])],
            'payment_method' => ['nullable', Rule::in(['cash', 'leasing'])],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'sales_person_id' => ['nullable', 'integer', 'exists:users,id'],
            'per_page' => ['nullable', Rule::in(self::PER_PAGE_OPTIONS)],
        ]);
        $perPage = (int) ($filters['per_page'] ?? 20);

        $visibleSalesOrders = SalesOrder::query()
            ->when(
                $user->isSales(),
                fn (Builder $query) => $query->where('sales_person_id', $user->id),
            )
            ->when(
                $user->isBranchAdmin(),
                fn (Builder $query) => $query->where('branch_id', $user->branch_id),
            )
            ->when(
                $user->hasGlobalRoleScope() ? ($filters['branch_id'] ?? null) : null,
                fn (Builder $query, int $branchId) => $query->where('branch_id', $branchId),
            )
            ->when(
                $user->isSalesManager() ? ($filters['sales_person_id'] ?? null) : null,
                fn (Builder $query, int $salesPersonId) => $query->where('sales_person_id', $salesPersonId),
            )
            ->when(
                $filters['date_from'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('sale_date', '>=', $date),
            )
            ->when(
                $filters['date_to'] ?? null,
                fn (Builder $query, string $date) => $query->whereDate('sale_date', '<=', $date),
            )
            ->when(
                $filters['status'] ?? null,
                fn (Builder $query, string $status) => $query->where('status', $status),
            )
            ->when(
                $filters['source'] ?? null,
                fn (Builder $query, string $source) => $query->where('source', $source),
            )
            ->when(
                $filters['payment_method'] ?? null,
                fn (Builder $query, string $paymentMethod) => $query->where('payment_method', $paymentMethod),
            )
            ->when(
                $filters['search'] ?? null,
                function (Builder $query, string $search): void {
                    $query->where(function (Builder $query) use ($search): void {
                        $query->where('so_number', 'like', '%'.$search.'%')
                            ->orWhereHas('customer', fn (Builder $customerQuery) => $customerQuery
                                ->where('name', 'like', '%'.$search.'%')
                                ->orWhere('phone', 'like', '%'.$search.'%'))
                            ->orWhereHas('motorcycle', fn (Builder $motorcycleQuery) => $motorcycleQuery
                                ->where('stock_code', 'like', '%'.$search.'%'));
                    });
                },
            );

        $summary = (clone $visibleSalesOrders)
            ->selectRaw('COUNT(*) as total_orders')
            ->selectRaw("COUNT(CASE WHEN status NOT IN ('delivered', 'cancelled') THEN 1 END) as in_progress_orders")
            ->selectRaw("COUNT(CASE WHEN status = 'delivered' THEN 1 END) as delivered_orders")
            ->selectRaw("COALESCE(SUM(CASE WHEN status = 'delivered' THEN total ELSE 0 END), 0) as delivered_revenue")
            ->first();

        $salesOrders = (clone $visibleSalesOrders)
            ->with(['customer', 'branch', 'motorcycle', 'salesPerson', 'salesLead'])
            ->latest()
            ->paginate($perPage)
            ->withQueryString();

        return view('dealer.sales.index', [
            'salesOrders' => $salesOrders,
            'summary' => $summary,
            'filters' => $filters,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'statusOptions' => self::STATUS_OPTIONS,
            'branches' => $user->hasGlobalRoleScope() ? Branch::orderBy('name')->get() : collect(),
            'salesPeople' => $user->isSalesManager()
                ? User::whereHas('roleDefinition', fn (Builder $query) => $query->where('scope', Role::SCOPE_OWN))
                    ->when($user->isBranchAdmin(), fn (Builder $query) => $query->where('branch_id', $user->branch_id))
                    ->when(
                        $user->hasGlobalRoleScope() ? ($filters['branch_id'] ?? null) : null,
                        fn (Builder $query, int $branchId) => $query->where('branch_id', $branchId),
                    )
                    ->orderBy('name')
                    ->get()
                : collect(),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $lead = null;

        if ($request->filled('lead_id')) {
            $leadQuery = SalesLead::with(['customer', 'salesPerson'])
                ->whereKey($request->integer('lead_id'))
                ->whereNotIn('status', ['won', 'lost'])
                ->whereDoesntHave('salesOrder');

            if ($user->isSales()) {
                $leadQuery->where('sales_person_id', $user->id);
            }
            if ($user->isBranchAdmin()) {
                $leadQuery->where('branch_id', $user->branch_id);
            }

            $lead = $leadQuery->firstOrFail();
        }

        $motorcyclesQuery = Motorcycle::with(['motorcycleModel.brand', 'motorcycleVariant', 'location.branch', 'images'])
            ->where('stock_status', 'available');

        if ($user->isSales() || $user->isBranchAdmin()) {
            $motorcyclesQuery->whereHas('location', fn (Builder $query) => $query->where('branch_id', $user->branch_id));
        }

        return view('dealer.sales.create', [
            'customers' => Customer::orderBy('name')->get(),
            'branches' => (! $user->hasGlobalRoleScope()
                ? Branch::whereKey($user->branch_id)->where('is_active', true)
                : Branch::where('is_active', true))
                ->orderBy('name')
                ->get(),
            'salesPeople' => User::whereHas('roleDefinition', fn (Builder $query) => $query->where('scope', Role::SCOPE_OWN))
                ->where('is_active', true)
                ->when($user->isBranchAdmin(), fn (Builder $query) => $query->where('branch_id', $user->branch_id))
                ->when($lead, fn (Builder $query) => $query->whereKey($lead->sales_person_id))
                ->orderBy('name')
                ->get(),
            'leads' => SalesLead::with(['customer', 'salesPerson', 'branch'])
                ->whereNotIn('status', ['won', 'lost'])
                ->whereDoesntHave('salesOrder')
                ->when($user->isSales(), fn (Builder $query) => $query->where('sales_person_id', $user->id))
                ->when($user->isBranchAdmin(), fn (Builder $query) => $query->where('branch_id', $user->branch_id))
                ->orderByDesc('updated_at')
                ->get(),
            'lead' => $lead,
            'motorcycles' => $motorcyclesQuery
                ->orderBy('stock_code')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'customer_id' => ['required', 'exists:customers,id'],
            'branch_id' => ['required', 'exists:branches,id,is_active,1'],
            'motorcycle_id' => ['required', 'exists:motorcycles,id'],
            'sales_lead_id' => ['nullable', 'exists:sales_leads,id'],
            'sales_person_id' => ['nullable', 'exists:users,id'],
            'source' => ['required', 'in:walk_in,sales_proposal'],
            'payment_method' => ['required', 'in:cash,leasing'],
            'sale_date' => ['required', 'date'],
            'selling_price' => ['required', 'numeric', 'min:0'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'down_payment' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        if (
            ($request->user()->isSales() || $request->user()->isBranchAdmin())
            && (int) $validated['branch_id'] !== (int) $request->user()->branch_id
        ) {
            throw ValidationException::withMessages(['branch_id' => 'Pengguna hanya dapat membuat transaksi untuk cabangnya.']);
        }

        if ((float) ($validated['discount'] ?? 0) > (float) $validated['selling_price']) {
            throw ValidationException::withMessages(['discount' => 'Diskon tidak boleh melebihi harga jual.']);
        }

        $discount = (float) ($validated['discount'] ?? 0);
        $total = (float) $validated['selling_price'] - $discount;

        try {
            $salesOrder = DB::transaction(function () use ($request, $validated, $total) {
                $user = $request->user();
                $lead = null;
                $salesPersonId = $user->isSales()
                    ? $user->id
                    : ($validated['sales_person_id'] ?? null);

                if ($validated['sales_lead_id'] ?? null) {
                    $lead = SalesLead::whereKey($validated['sales_lead_id'])->lockForUpdate()->first();
                    if (! $lead || $lead->salesOrder()->exists() || in_array($lead->status, ['won', 'lost'], true)) {
                        throw ValidationException::withMessages(['sales_lead_id' => 'Lead tidak lagi tersedia untuk Sales Order.']);
                    }
                    if ($user->isSales() && $lead->sales_person_id !== $user->id) {
                        abort(403);
                    }
                    if ($user->isBranchAdmin() && (int) $lead->branch_id !== (int) $user->branch_id) {
                        abort(404);
                    }
                    if (
                        (int) $validated['customer_id'] !== (int) $lead->customer_id
                        || (int) $validated['branch_id'] !== (int) $lead->branch_id
                        || $validated['source'] !== $lead->source
                    ) {
                        throw ValidationException::withMessages(['sales_lead_id' => 'Customer, cabang, dan sumber harus sesuai dengan lead.']);
                    }
                    $salesPersonId = $lead->sales_person_id;
                }

                $salesPerson = $salesPersonId
                    ? User::whereKey($salesPersonId)
                        ->whereHas('roleDefinition', fn (Builder $query) => $query->where('scope', Role::SCOPE_OWN))
                        ->where('is_active', true)
                        ->where('branch_id', $validated['branch_id'])
                        ->first()
                    : null;

                if (! $salesPerson) {
                    throw ValidationException::withMessages(['sales_person_id' => 'Pilih sales aktif yang bertugas di cabang transaksi.']);
                }

                $motorcycle = Motorcycle::with('location')
                    ->whereKey($validated['motorcycle_id'])
                    ->lockForUpdate()
                    ->first();

                if (! $motorcycle || $motorcycle->stock_status !== 'available') {
                    throw new \RuntimeException('Unit tidak tersedia untuk reservasi.');
                }

                if ((int) $motorcycle->location?->branch_id !== (int) $validated['branch_id']) {
                    throw ValidationException::withMessages(['motorcycle_id' => 'Cabang unit harus sama dengan cabang Sales Order.']);
                }

                $salesOrder = SalesOrder::create([
                    ...$validated,
                    'so_number' => 'SO-'.now()->format('Ymd-His').'-'.random_int(100, 999),
                    'sales_person_id' => $salesPerson->id,
                    'sales_lead_id' => $lead?->id,
                    'created_by_id' => $user->id,
                    'discount' => $validated['discount'] ?? 0,
                    'down_payment' => $validated['down_payment'] ?? 0,
                    'total' => $total,
                    'status' => 'reserved',
                ]);

                $motorcycle->update(['stock_status' => 'reserved']);

                if ($lead) {
                    $lead->update([
                        'status' => 'in_progress',
                        'converted_at' => now(),
                    ]);
                    $lead->activities()->create([
                        'user_id' => $user->id,
                        'activity_type' => 'sales_order_created',
                        'description' => 'Sales Order '.$salesOrder->so_number.' dibuat dan unit direservasi.',
                        'happened_at' => now(),
                    ]);
                }

                return $salesOrder;
            });

            return redirect()->route('sales.show', $salesOrder)->with('success', 'Sales Order dibuat dan unit direservasi.');
        } catch (\RuntimeException $exception) {
            return back()->withInput()->withErrors(['motorcycle_id' => $exception->getMessage()]);
        }
    }

    public function show(Request $request, SalesOrder $sale): View
    {
        $this->authorizeSalesOrder($request, $sale);
        $sale->load([
            'customer',
            'branch',
            'motorcycle.motorcycleModel.brand',
            'motorcycle.location',
            'salesPerson',
            'createdBy',
            'salesLead.customer',
            'salesLead.activities.user',
            'documents.createdBy',
            'surveys.createdBy',
            'creditApplications.createdBy',
            'creditApplication',
            'payments.createdBy',
            'deliveries.createdBy',
            'deliveries.confirmedBy',
            'delivery',
        ]);
        $confirmedPayments = $sale->payments->where('status', 'confirmed')->sum(fn ($payment) => (float) $payment->amount);
        $approvedCredit = $sale->creditApplication?->status === 'approved';
        $requiredPayment = (float) ($sale->payment_method === 'leasing' ? $sale->down_payment : $sale->total);

        return view('dealer.sales.show', [
            'salesOrder' => $sale,
            'confirmedPayments' => $confirmedPayments,
            'canDeliver' => ($sale->payment_method !== 'leasing' || $approvedCredit) && $confirmedPayments >= $requiredPayment,
            'isAdmin' => $request->user()->isSalesManager(),
        ]);
    }

    public function customerStore(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'identity_number' => ['nullable', 'string', 'max:50'],
            'source' => ['required', 'in:walk_in,sales_proposal'],
        ]);

        $customer = Customer::create([
            ...$validated,
            'code' => 'CUS-'.now()->format('Ymd').'-'.random_int(1000, 9999),
        ]);

        return redirect()->route('sales.create', ['customer_id' => $customer->id])
            ->with('success', 'Customer berhasil ditambahkan.');
    }

    private function authorizeSalesOrder(Request $request, SalesOrder $sale): void
    {
        $user = $request->user();
        if ($user->hasGlobalRoleScope()) {
            return;
        }

        if ($user->isBranchAdmin()) {
            abort_unless((int) $sale->branch_id === (int) $user->branch_id, 404);

            return;
        }

        abort_unless($user->isSales() && (int) $sale->sales_person_id === (int) $user->id, 403);
    }
}
