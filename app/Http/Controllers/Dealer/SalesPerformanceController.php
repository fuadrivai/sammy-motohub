<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\BranchSalesTarget;
use App\Models\Role;
use App\Models\SalesTarget;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesPerformanceController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = $request->validate([
            'period' => ['nullable', 'date_format:Y-m'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('is_active', true)],
        ]);
        $period = $filters['period'] ?? today()->format('Y-m');
        [$year, $month] = array_map('intval', explode('-', $period));
        $branchId = $this->visibleBranchId($user, isset($filters['branch_id']) ? (int) $filters['branch_id'] : null);
        $periodStart = Carbon::createFromFormat('!Y-m', $period)->startOfMonth();
        $periodEnd = $periodStart->copy()->endOfMonth();
        $branches = $user->hasGlobalRoleScope()
            ? Branch::where('is_active', true)->orderBy('name')->get()
            : ($user->branch_id ? Branch::whereKey($user->branch_id)->get() : collect());
        $visibleBranches = $user->isSales()
            ? collect()
            : ($branchId === null ? $branches : $branches->where('id', $branchId)->values());

        $salesPeople = User::with('branch')
            ->whereHas('roleDefinition', fn ($query) => $query->where('scope', Role::SCOPE_OWN))
            ->when($user->isSales(), fn ($query) => $query->whereKey($user->id))
            ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))
            ->orderBy('name')
            ->get();

        $deliveredStats = DB::table('sales_orders')
            ->select('sales_orders.sales_person_id')
            ->selectRaw('COUNT(DISTINCT sales_orders.motorcycle_id) as delivered_units')
            ->selectRaw('SUM(sales_orders.total) as delivered_revenue')
            ->where('sales_orders.status', 'delivered')
            ->whereNotNull('sales_orders.motorcycle_id')
            ->whereNotNull('sales_orders.sales_person_id')
            ->whereExists(function (Builder $query) use ($periodStart, $periodEnd): void {
                $query->selectRaw('1')
                    ->from('sales_deliveries')
                    ->whereColumn('sales_deliveries.sales_order_id', 'sales_orders.id')
                    ->where('sales_deliveries.status', 'delivered')
                    ->whereBetween('sales_deliveries.delivered_at', [$periodStart, $periodEnd]);
            })
            ->when($user->isSales(), fn (Builder $query) => $query->where('sales_orders.sales_person_id', $user->id))
            ->when($branchId !== null, fn (Builder $query) => $query->where('sales_orders.branch_id', $branchId))
            ->groupBy('sales_orders.sales_person_id')
            ->get()
            ->keyBy('sales_person_id');

        $targets = SalesTarget::where('year', $year)
            ->where('month', $month)
            ->when($user->isSales(), fn ($query) => $query->where('sales_person_id', $user->id))
            ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))
            ->get()
            ->keyBy('sales_person_id');

        $performance = $salesPeople->map(function (User $salesPerson) use ($deliveredStats, $targets): array {
            $stats = $deliveredStats->get($salesPerson->id);
            $target = $targets->get($salesPerson->id);
            $deliveredUnits = (int) ($stats->delivered_units ?? 0);
            $targetUnits = (int) ($target?->target_units ?? 0);
            $targetRevenue = (float) ($target?->target_revenue ?? 0);
            $commissionPerUnit = (float) ($target?->commission_per_unit ?? 0);

            return [
                'salesPerson' => $salesPerson,
                'target' => $target,
                'deliveredUnits' => $deliveredUnits,
                'deliveredRevenue' => (float) ($stats->delivered_revenue ?? 0),
                'unitProgress' => $targetUnits > 0 ? round($deliveredUnits / $targetUnits * 100, 1) : null,
                'revenueProgress' => $targetRevenue > 0
                    ? round((float) ($stats->delivered_revenue ?? 0) / $targetRevenue * 100, 1)
                    : null,
                'estimatedCommission' => $deliveredUnits * $commissionPerUnit,
            ];
        });

        $branchTargets = BranchSalesTarget::where('year', $year)
            ->where('month', $month)
            ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))
            ->get()
            ->keyBy('branch_id');
        $branchAllocations = DB::table('sales_targets')
            ->select('branch_id')
            ->selectRaw('SUM(target_units) as allocated_units')
            ->selectRaw('SUM(target_revenue) as allocated_revenue')
            ->where('year', $year)
            ->where('month', $month)
            ->when($branchId !== null, fn (Builder $query) => $query->where('branch_id', $branchId))
            ->groupBy('branch_id')
            ->get()
            ->keyBy('branch_id');
        $branchSummary = $visibleBranches->map(function (Branch $branch) use ($branchTargets, $branchAllocations): array {
            $target = $branchTargets->get($branch->id);
            $allocation = $branchAllocations->get($branch->id);
            $targetUnits = (int) ($target?->target_units ?? 0);
            $targetRevenue = $this->moneyToCents($target?->target_revenue ?? 0);
            $allocatedUnits = (int) ($allocation->allocated_units ?? 0);
            $allocatedRevenue = $this->moneyToCents($allocation->allocated_revenue ?? 0);

            return [
                'branch' => $branch,
                'target' => $target,
                'allocatedUnits' => $allocatedUnits,
                'allocatedRevenue' => $allocatedRevenue,
                'remainingUnits' => $targetUnits - $allocatedUnits,
                'remainingRevenue' => ($targetRevenue - $allocatedRevenue) / 100,
                'overAllocated' => $target !== null
                    && ($allocatedUnits > $targetUnits || $allocatedRevenue > $targetRevenue),
            ];
        });

        $canAllocateSalesTargets = $user->isBranchAdmin()
            && $user->hasPermission('sales.targets.manage');
        $canManageBranchTargets = $user->hasGlobalRoleScope()
            && $user->hasPermission('sales.branch-targets.manage');
        $targetSalesPeople = $canAllocateSalesTargets
            ? User::with('branch')
                ->where('is_active', true)
                ->whereHas('roleDefinition', fn ($query) => $query->where('scope', Role::SCOPE_OWN))
                ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))
                ->orderBy('name')
                ->get()
            : collect();

        return view('dealer.sales.performance.index', [
            'performance' => $performance,
            'branchSummary' => $branchSummary,
            'currentBranchTarget' => $branchId !== null ? $branchTargets->get($branchId) : null,
            'targetSalesPeople' => $targetSalesPeople,
            'branches' => $branches,
            'canAllocateSalesTargets' => $canAllocateSalesTargets,
            'canManageBranchTargets' => $canManageBranchTargets,
            'canViewBranchSummary' => ! $user->isSales(),
            'period' => $period,
            'branchId' => $branchId ?? '',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->isBranchAdmin() && $user->hasPermission('sales.targets.manage'), 403);

        $validated = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'branch_id' => [
                Rule::requiredIf(fn (): bool => $user->hasGlobalRoleScope()),
                'nullable',
                'integer',
                Rule::exists('branches', 'id')->where('is_active', true),
            ],
            'sales_person_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('is_active', true)
                    ->whereIn('role', Role::where('scope', Role::SCOPE_OWN)->pluck('slug')->all()),
            ],
            'target_units' => ['required', 'integer', 'min:0', 'max:1000000'],
            'target_revenue' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
            'commission_per_unit' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
        ]);

        $branchId = $this->targetBranchId(
            $user,
            isset($validated['branch_id']) ? (int) $validated['branch_id'] : null,
        );
        [$year, $month] = array_map('intval', explode('-', $validated['period']));
        DB::transaction(function () use ($validated, $user, $branchId, $year, $month): void {
            Branch::whereKey($branchId)->lockForUpdate()->firstOrFail();
            $branchTarget = BranchSalesTarget::where('branch_id', $branchId)
                ->where('year', $year)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            if (! $branchTarget) {
                throw ValidationException::withMessages([
                    'period' => 'Target cabang harus ditetapkan sebelum target dibagikan ke sales.',
                ]);
            }

            $salesPerson = User::whereKey($validated['sales_person_id'])
                ->where('is_active', true)
                ->where('branch_id', $branchId)
                ->whereHas('roleDefinition', fn ($query) => $query->where('scope', Role::SCOPE_OWN))
                ->first();

            if (! $salesPerson) {
                throw ValidationException::withMessages([
                    'sales_person_id' => 'Pilih sales aktif yang berada di cabang target.',
                ]);
            }

            $target = SalesTarget::where('sales_person_id', $salesPerson->id)
                ->where('year', $year)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();
            $currentAllocation = SalesTarget::where('branch_id', $branchId)
                ->where('year', $year)
                ->where('month', $month)
                ->selectRaw('COALESCE(SUM(target_units), 0) as allocated_units')
                ->selectRaw('COALESCE(SUM(target_revenue), 0) as allocated_revenue')
                ->first();
            $otherAllocations = SalesTarget::where('branch_id', $branchId)
                ->where('year', $year)
                ->where('month', $month)
                ->when($target, fn ($query) => $query->where('id', '!=', $target->id))
                ->selectRaw('COALESCE(SUM(target_units), 0) as allocated_units')
                ->selectRaw('COALESCE(SUM(target_revenue), 0) as allocated_revenue')
                ->first();
            $newAllocatedUnits = (int) $otherAllocations->allocated_units + (int) $validated['target_units'];
            $newAllocatedRevenue = $this->moneyToCents($otherAllocations->allocated_revenue)
                + $this->moneyToCents($validated['target_revenue']);
            $unitsOverTarget = $newAllocatedUnits > $branchTarget->target_units
                && $newAllocatedUnits > (int) $currentAllocation->allocated_units;
            $revenueOverTarget = $newAllocatedRevenue > $this->moneyToCents($branchTarget->target_revenue)
                && $newAllocatedRevenue > $this->moneyToCents($currentAllocation->allocated_revenue);

            if ($unitsOverTarget || $revenueOverTarget) {
                $errors = [];
                if ($unitsOverTarget) {
                    $errors['target_units'] = 'Total alokasi target unit sales tidak boleh melebihi target cabang.';
                }
                if ($revenueOverTarget) {
                    $errors['target_revenue'] = 'Total alokasi omzet sales tidak boleh melebihi target cabang.';
                }

                throw ValidationException::withMessages($errors);
            }

            $attributes = [
                'branch_id' => $branchId,
                'target_units' => $validated['target_units'],
                'target_revenue' => $validated['target_revenue'],
                'commission_per_unit' => $validated['commission_per_unit'],
            ];

            if ($target) {
                $target->update($attributes);

                return;
            }

            SalesTarget::create([
                ...$attributes,
                'sales_person_id' => $salesPerson->id,
                'year' => $year,
                'month' => $month,
                'created_by' => $user->id,
            ]);
        });

        return redirect()->route('sales-performance.index', array_filter([
            'period' => $validated['period'],
            'branch_id' => $branchId,
        ]))->with('success', 'Target dan komisi per unit berhasil disimpan.');
    }

    public function storeBranchTarget(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasGlobalRoleScope() && $user->hasPermission('sales.branch-targets.manage'), 403);

        $validated = $request->validate([
            'period' => ['required', 'date_format:Y-m'],
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where('is_active', true),
            ],
            'target_units' => ['required', 'integer', 'min:0', 'max:1000000'],
            'target_revenue' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999999.99'],
        ]);
        [$year, $month] = array_map('intval', explode('-', $validated['period']));
        $branchId = (int) $validated['branch_id'];

        DB::transaction(function () use ($validated, $user, $branchId, $year, $month): void {
            Branch::whereKey($branchId)->lockForUpdate()->firstOrFail();
            $target = BranchSalesTarget::where('branch_id', $branchId)
                ->where('year', $year)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();
            $attributes = [
                'target_units' => $validated['target_units'],
                'target_revenue' => $validated['target_revenue'],
            ];

            if ($target) {
                $target->update($attributes);

                return;
            }

            BranchSalesTarget::create([
                ...$attributes,
                'branch_id' => $branchId,
                'year' => $year,
                'month' => $month,
                'created_by' => $user->id,
            ]);
        });

        return redirect()->route('sales-performance.index', [
            'period' => $validated['period'],
            'branch_id' => $branchId,
        ])->with('success', 'Target cabang berhasil disimpan.');
    }

    private function visibleBranchId(User $user, ?int $requestedBranchId): ?int
    {
        if ($user->isBranchAdmin() || $user->isSales()) {
            return $user->branch_id;
        }

        return $user->hasGlobalRoleScope() ? $requestedBranchId : $user->branch_id;
    }

    private function targetBranchId(User $user, ?int $requestedBranchId): int
    {
        if ($user->isBranchAdmin()) {
            if ($requestedBranchId !== null && $requestedBranchId !== (int) $user->branch_id) {
                throw ValidationException::withMessages([
                    'branch_id' => 'Admin cabang hanya dapat menetapkan target untuk cabangnya sendiri.',
                ]);
            }

            if ($user->branch_id !== null) {
                return (int) $user->branch_id;
            }
        }

        throw ValidationException::withMessages([
            'branch_id' => 'Admin cabang hanya dapat membagikan target untuk cabangnya sendiri.',
        ]);
    }

    private function moneyToCents(string|int|float $amount): int
    {
        $amount = is_float($amount)
            ? number_format($amount, 2, '.', '')
            : (string) $amount;
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
