<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Role;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SalesRankingController extends Controller
{
    public function __invoke(Request $request): View
    {
        $filters = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
        ]);
        if ($request->user()->isBranchAdmin()) {
            $filters['branch_id'] = $request->user()->branch_id;
        }

        $startDate = Carbon::parse($filters['start_date'] ?? today()->startOfMonth()->toDateString())->startOfDay();
        $endDate = Carbon::parse($filters['end_date'] ?? today()->toDateString())->endOfDay();

        if ($endDate->lt($startDate)) {
            throw ValidationException::withMessages(['end_date' => 'Tanggal akhir harus sama atau setelah tanggal awal.']);
        }

        $leadCounts = DB::table('sales_leads')
            ->select('sales_person_id')
            ->selectRaw('COUNT(*) as leads_created')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->when($filters['branch_id'] ?? null, fn (Builder $query, int $branchId) => $query->where('branch_id', $branchId))
            ->groupBy('sales_person_id');

        $salesOrderCounts = DB::table('sales_orders')
            ->select('sales_person_id')
            ->selectRaw('COUNT(*) as sales_orders_created')
            ->whereNotNull('sales_lead_id')
            ->whereBetween('created_at', [$startDate, $endDate])
            ->when($filters['branch_id'] ?? null, fn (Builder $query, int $branchId) => $query->where('branch_id', $branchId))
            ->groupBy('sales_person_id');

        $deliveredSales = DB::table('sales_orders')
            ->select('sales_orders.sales_person_id')
            ->selectRaw('COUNT(DISTINCT sales_orders.motorcycle_id) as sold_units')
            ->selectRaw('SUM(sales_orders.total) as net_revenue')
            ->where('sales_orders.status', 'delivered')
            ->whereNotNull('sales_orders.motorcycle_id')
            ->whereExists(function (Builder $query) use ($startDate, $endDate): void {
                $query->selectRaw('1')
                    ->from('sales_deliveries')
                    ->whereColumn('sales_deliveries.sales_order_id', 'sales_orders.id')
                    ->where('sales_deliveries.status', 'delivered')
                    ->whereBetween('sales_deliveries.delivered_at', [$startDate, $endDate]);
            })
            ->when($filters['branch_id'] ?? null, fn (Builder $query, int $branchId) => $query->where('sales_orders.branch_id', $branchId))
            ->groupBy('sales_orders.sales_person_id');

        $rankings = DB::table('users')
            ->leftJoin('branches', 'branches.id', '=', 'users.branch_id')
            ->leftJoinSub($leadCounts, 'lead_counts', 'lead_counts.sales_person_id', '=', 'users.id')
            ->leftJoinSub($salesOrderCounts, 'sales_order_counts', 'sales_order_counts.sales_person_id', '=', 'users.id')
            ->leftJoinSub($deliveredSales, 'sales_performance', 'sales_performance.sales_person_id', '=', 'users.id')
            ->whereIn('users.role', Role::where('scope', Role::SCOPE_OWN)->select('slug'))
            ->when($filters['branch_id'] ?? null, fn (Builder $query, int $branchId) => $query->where('users.branch_id', $branchId))
            ->select([
                'users.id',
                'users.name',
                'branches.name as branch_name',
            ])
            ->selectRaw('COALESCE(lead_counts.leads_created, 0) as leads_created')
            ->selectRaw('COALESCE(sales_order_counts.sales_orders_created, 0) as sales_orders_created')
            ->selectRaw('COALESCE(sales_performance.sold_units, 0) as sold_units')
            ->selectRaw('COALESCE(sales_performance.net_revenue, 0) as net_revenue')
            ->selectRaw('CASE WHEN COALESCE(lead_counts.leads_created, 0) = 0 THEN 0 ELSE ROUND(COALESCE(sales_order_counts.sales_orders_created, 0) * 100.0 / lead_counts.leads_created, 1) END as conversion_rate')
            ->orderByDesc('sold_units')
            ->orderByDesc('net_revenue')
            ->orderBy('users.name')
            ->get();

        return view('dealer.sales.ranking.index', [
            'rankings' => $rankings,
            'branches' => $request->user()->isBranchAdmin()
                ? Branch::whereKey($request->user()->branch_id)->get()
                : Branch::orderBy('name')->get(),
            'branchId' => $filters['branch_id'] ?? '',
            'startDate' => $startDate->toDateString(),
            'endDate' => $endDate->toDateString(),
        ]);
    }
}
