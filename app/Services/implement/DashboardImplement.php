<?php

namespace App\Services\implement;

use App\Models\Branch;
use App\Models\BranchSalesTarget;
use App\Models\Motorcycle;
use App\Services\DashboardService;
use App\Services\MotorcycleService;
use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Facades\DB;

class DashboardImplement implements DashboardService
{
    public function __construct(private readonly MotorcycleService $motorcycleService) {}

    public function summary(?int $branchId = null): array
    {
        $periodStart = now()->startOfMonth();
        $periodEnd = now();
        $branches = Branch::query()
            ->where('is_active', true)
            ->when($branchId !== null, fn (EloquentBuilder $query) => $query->whereKey($branchId))
            ->orderBy('name')
            ->get();
        $branchIds = $branches->modelKeys();
        $targets = BranchSalesTarget::query()
            ->where('year', $periodStart->year)
            ->where('month', $periodStart->month)
            ->whereIn('branch_id', $branchIds)
            ->get()
            ->keyBy('branch_id');
        $monthlySales = DB::table('sales_orders')
            ->select('sales_orders.branch_id')
            ->selectRaw('COUNT(sales_orders.id) as sold_units')
            ->selectRaw('COALESCE(SUM(sales_orders.total), 0) as revenue')
            ->where('sales_orders.status', 'delivered')
            ->whereNotNull('sales_orders.motorcycle_id')
            ->whereIn('sales_orders.branch_id', $branchIds)
            ->whereExists(function (QueryBuilder $query) use ($periodStart, $periodEnd): void {
                $query->selectRaw('1')
                    ->from('sales_deliveries')
                    ->whereColumn('sales_deliveries.sales_order_id', 'sales_orders.id')
                    ->where('sales_deliveries.status', 'delivered')
                    ->whereBetween('sales_deliveries.delivered_at', [$periodStart, $periodEnd]);
            })
            ->groupBy('sales_orders.branch_id')
            ->get()
            ->keyBy('branch_id');
        $branchTargets = $branches->map(function (Branch $branch) use ($targets, $monthlySales): array {
            $target = $targets->get($branch->id);
            $sales = $monthlySales->get($branch->id);
            $targetUnits = (int) ($target?->target_units ?? 0);
            $targetRevenueCents = $this->moneyToCents($target?->target_revenue);
            $salesUnits = (int) ($sales->sold_units ?? 0);
            $salesRevenueCents = $this->moneyToCents($sales->revenue ?? null);

            return [
                'branch' => $branch,
                'hasTarget' => $target !== null,
                'targetUnits' => $targetUnits,
                'targetRevenue' => $targetRevenueCents / 100,
                'targetRevenueCents' => $targetRevenueCents,
                'salesUnits' => $salesUnits,
                'salesRevenue' => $salesRevenueCents / 100,
                'salesRevenueCents' => $salesRevenueCents,
                'unitProgress' => $targetUnits > 0 ? round($salesUnits / $targetUnits * 100, 1) : null,
                'revenueProgress' => $targetRevenueCents > 0
                    ? round($salesRevenueCents / $targetRevenueCents * 100, 1)
                    : null,
            ];
        });
        $inventory = Motorcycle::query()
            ->whereIn('stock_status', ['available', 'reserved', 'transit'])
            ->when(
                $branchId !== null,
                fn (EloquentBuilder $query) => $query->whereHas(
                    'location',
                    fn (EloquentBuilder $locationQuery) => $locationQuery->where('branch_id', $branchId),
                ),
            )
            ->selectRaw('COUNT(*) as total_units')
            ->selectRaw("COUNT(CASE WHEN stock_status = 'available' THEN 1 END) as available_units")
            ->selectRaw("COUNT(CASE WHEN stock_status = 'reserved' THEN 1 END) as reserved_units")
            ->selectRaw("COUNT(CASE WHEN stock_status = 'transit' THEN 1 END) as transit_units")
            ->first();
        $fifoMotorcycles = $branchId === 0
            ? collect()
            : $this->motorcycleService
                ->fifoPaginate($branchId === null ? [] : ['branch' => $branchId], 5)
                ->getCollection();

        $targetUnits = (int) $branchTargets->sum('targetUnits');
        $targetRevenueCents = (int) $branchTargets->sum('targetRevenueCents');
        $salesUnits = (int) $branchTargets->sum('salesUnits');
        $salesRevenueCents = (int) $branchTargets->sum('salesRevenueCents');

        return [
            'inventorySummary' => [
                'total' => (int) ($inventory->total_units ?? 0),
                'available' => (int) ($inventory->available_units ?? 0),
                'reserved' => (int) ($inventory->reserved_units ?? 0),
                'transit' => (int) ($inventory->transit_units ?? 0),
            ],
            'salesUnits' => $salesUnits,
            'salesRevenue' => $salesRevenueCents / 100,
            'targetUnits' => $targetUnits,
            'targetRevenue' => $targetRevenueCents / 100,
            'targetUnitsProgress' => $targetUnits > 0 ? round($salesUnits / $targetUnits * 100, 1) : null,
            'targetRevenueProgress' => $targetRevenueCents > 0
                ? round($salesRevenueCents / $targetRevenueCents * 100, 1)
                : null,
            'hasTargets' => $branchTargets->contains('hasTarget', true),
            'branchTargets' => $branchTargets,
            'fifoMotorcycles' => $fifoMotorcycles,
            'monthLabel' => now()->format('m/Y'),
        ];
    }

    private function moneyToCents(string|int|float|null $amount): int
    {
        if ($amount === null) {
            return 0;
        }

        $amount = is_float($amount)
            ? number_format($amount, 2, '.', '')
            : (string) $amount;
        [$whole, $fraction] = array_pad(explode('.', $amount, 2), 2, '');

        return ((int) $whole * 100) + (int) str_pad(substr($fraction, 0, 2), 2, '0');
    }
}
