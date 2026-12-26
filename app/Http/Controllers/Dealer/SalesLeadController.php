<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Customer;
use App\Models\Role;
use App\Models\SalesLead;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesLeadController extends Controller
{
    private const STATUSES = ['new', 'contacted', 'qualified', 'in_progress', 'won', 'lost'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(self::STATUSES)],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        $leads = SalesLead::with(['customer', 'branch', 'salesPerson'])
            ->when($request->user()->isSales(), fn (Builder $query) => $query->where('sales_person_id', $request->user()->id))
            ->when($request->user()->isBranchAdmin(), fn (Builder $query) => $query->where('branch_id', $request->user()->branch_id))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($request->user()->hasGlobalRoleScope() && ($filters['branch_id'] ?? null), fn (Builder $query) => $query->where('branch_id', $filters['branch_id']))
            ->when($filters['search'] ?? null, function (Builder $query, string $search): void {
                $query->whereHas('customer', function (Builder $customerQuery) use ($search): void {
                    $customerQuery->where('name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%');
                });
            })
            ->latest('updated_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('dealer.sales.leads.index', [
            'leads' => $leads,
            'statuses' => self::STATUSES,
            'branches' => $request->user()->hasGlobalRoleScope()
                ? Branch::orderBy('name')->get()
                : ($request->user()->isBranchAdmin()
                    ? Branch::whereKey($request->user()->branch_id)->get()
                    : collect()),
        ]);
    }

    public function create(Request $request): View
    {
        $user = $request->user();
        $salesPeople = $user->isSalesManager()
            ? User::whereHas('roleDefinition', fn (Builder $query) => $query->where('scope', Role::SCOPE_OWN))
                ->where('is_active', true)
                ->when($user->isBranchAdmin(), fn (Builder $query) => $query->where('branch_id', $user->branch_id))
                ->orderBy('name')
                ->get()
            : collect([$user]);

        return view('dealer.sales.leads.create', [
            'branches' => $user->hasGlobalRoleScope()
                ? Branch::where('is_active', true)->orderBy('name')->get()
                : Branch::whereKey($user->branch_id)->where('is_active', true)->get(),
            'salesPeople' => $salesPeople,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        if (
            ($user->isSales() || $user->isBranchAdmin())
            && $request->filled('branch_id')
            && (int) $request->input('branch_id') !== (int) $user->branch_id
        ) {
            throw ValidationException::withMessages([
                'branch_id' => 'Pengguna hanya dapat membuat lead untuk cabangnya sendiri.',
            ]);
        }

        $branchId = $user->isSales() || $user->isBranchAdmin()
            ? $user->branch_id
            : $request->input('branch_id');

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'identity_number' => ['nullable', 'string', 'max:50'],
            'branch_id' => $user->hasGlobalRoleScope()
                ? ['required', 'exists:branches,id,is_active,1']
                : ['nullable'],
            'source' => ['required', Rule::in(['walk_in', 'sales_proposal'])],
            'sales_person_id' => $user->isSalesManager()
                ? [
                    'required',
                    Rule::exists('users', 'id')
                        ->whereIn('role', Role::where('scope', Role::SCOPE_OWN)->pluck('slug')->all())
                        ->where('is_active', true)
                        ->where('branch_id', $branchId),
                ]
                : ['nullable'],
            'next_follow_up_at' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        if (! Branch::whereKey($branchId)->where('is_active', true)->exists()) {
            throw ValidationException::withMessages(['branch_id' => 'Cabang sales harus aktif.']);
        }

        $salesPersonId = $user->isSalesManager() ? $validated['sales_person_id'] : $user->id;

        $lead = DB::transaction(function () use ($validated, $branchId, $salesPersonId, $user): SalesLead {
            $customer = Customer::create([
                'code' => 'CUS-'.now()->format('Ymd').'-'.random_int(100000, 999999),
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'] ?? null,
                'identity_number' => $validated['identity_number'] ?? null,
                'source' => $validated['source'],
            ]);

            $lead = SalesLead::create([
                'customer_id' => $customer->id,
                'branch_id' => $branchId,
                'sales_person_id' => $salesPersonId,
                'created_by_id' => $user->id,
                'source' => $validated['source'],
                'status' => 'new',
                'next_follow_up_at' => $validated['next_follow_up_at'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ]);

            $lead->activities()->create([
                'user_id' => $user->id,
                'activity_type' => 'lead_created',
                'description' => 'Lead baru dibuat dengan sumber '.str_replace('_', ' ', $lead->source).'.',
                'happened_at' => now(),
                'next_follow_up_at' => $lead->next_follow_up_at,
            ]);

            return $lead;
        });

        return redirect()->route('sales-leads.show', $lead)->with('success', 'Lead berhasil dibuat dan ditugaskan.');
    }

    public function show(Request $request, SalesLead $lead): View
    {
        $this->authorizeLead($request, $lead);
        $lead->load(['customer', 'branch', 'salesPerson', 'createdBy', 'activities.user', 'salesOrder']);

        $salesPeople = $request->user()->isSalesManager()
            ? User::whereHas('roleDefinition', fn (Builder $query) => $query->where('scope', Role::SCOPE_OWN))
                ->where('is_active', true)
                ->where('branch_id', $lead->branch_id)
                ->orderBy('name')
                ->get()
            : collect();

        return view('dealer.sales.leads.show', [
            'lead' => $lead,
            'salesPeople' => $salesPeople,
            'statuses' => self::STATUSES,
        ]);
    }

    public function update(Request $request, SalesLead $lead): RedirectResponse
    {
        $this->authorizeLead($request, $lead);

        $validated = $request->validate([
            'status' => ['required', Rule::in(['new', 'contacted', 'qualified', 'lost'])],
            'lost_reason' => ['nullable', 'string', 'max:2000', 'required_if:status,lost'],
            'next_follow_up_at' => ['nullable', 'date'],
            'sales_person_id' => $request->user()->isSalesManager()
                ? [
                    'required',
                    Rule::exists('users', 'id')
                        ->whereIn('role', Role::where('scope', Role::SCOPE_OWN)->pluck('slug')->all())
                        ->where('is_active', true)
                        ->where('branch_id', $lead->branch_id),
                ]
                : ['nullable'],
        ]);

        if ($lead->salesOrder()->exists()) {
            throw ValidationException::withMessages(['status' => 'Status lead yang sudah menjadi Sales Order dikelola dari proses penjualan.']);
        }

        $oldSalesPersonId = $lead->sales_person_id;
        $lead->update([
            'status' => $validated['status'],
            'lost_reason' => $validated['status'] === 'lost' ? $validated['lost_reason'] : null,
            'next_follow_up_at' => $validated['next_follow_up_at'] ?? null,
            'sales_person_id' => $request->user()->isSalesManager() ? $validated['sales_person_id'] : $lead->sales_person_id,
        ]);

        $description = 'Status lead diubah menjadi '.str_replace('_', ' ', $lead->status).'.';
        if ($oldSalesPersonId !== $lead->sales_person_id) {
            $description .= ' Sales penanggung jawab diperbarui.';
        }
        if ($lead->status === 'lost') {
            $description .= ' Alasan: '.$lead->lost_reason;
        }

        $lead->activities()->create([
            'user_id' => $request->user()->id,
            'activity_type' => 'status_update',
            'description' => $description,
            'happened_at' => now(),
            'next_follow_up_at' => $lead->next_follow_up_at,
        ]);

        return back()->with('success', 'Lead berhasil diperbarui.');
    }

    public function storeActivity(Request $request, SalesLead $lead): RedirectResponse
    {
        $this->authorizeLead($request, $lead);

        if (in_array($lead->status, ['won', 'lost'], true)) {
            throw ValidationException::withMessages(['description' => 'Lead yang sudah selesai tidak dapat menerima aktivitas baru.']);
        }

        $validated = $request->validate([
            'activity_type' => ['required', Rule::in(['call', 'meeting', 'follow_up', 'note'])],
            'description' => ['required', 'string', 'max:5000'],
            'happened_at' => ['nullable', 'date'],
            'next_follow_up_at' => ['nullable', 'date'],
        ]);

        $lead->activities()->create([
            ...$validated,
            'user_id' => $request->user()->id,
            'happened_at' => $validated['happened_at'] ?? now(),
        ]);

        $lead->update([
            'status' => $lead->status === 'new' ? 'contacted' : $lead->status,
            'next_follow_up_at' => $validated['next_follow_up_at'] ?? null,
        ]);

        return back()->with('success', 'Aktivitas tindak lanjut berhasil dicatat.');
    }

    private function authorizeLead(Request $request, SalesLead $lead): void
    {
        $user = $request->user();
        if ($user->hasGlobalRoleScope()) {
            return;
        }

        if ($user->isBranchAdmin()) {
            abort_unless((int) $lead->branch_id === (int) $user->branch_id, 404);

            return;
        }

        abort_unless($user->isSales() && (int) $lead->sales_person_id === (int) $user->id, 403);
    }
}
