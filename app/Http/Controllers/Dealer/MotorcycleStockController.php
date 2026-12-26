<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Location;
use App\Models\MotorcycleModel;
use App\Models\MotorcycleVariant;
use App\Services\MotorcycleService;
use Illuminate\Http\Request;

class MotorcycleStockController extends Controller
{
    public function __construct(private readonly MotorcycleService $motorcycleService) {}

    public function __invoke(Request $request)
    {
        $filters = $request->only(['brand', 'model', 'variant', 'branch', 'location']);
        $user = $request->user();
        if ($user->isBranchAdmin()) {
            $filters['branch'] = $user->branch_id;
        }

        return view('dealer.motorcycles.stock-summary', [
            'aggregatedStock' => $this->motorcycleService->aggregatedStock($filters),
            'summary' => $this->motorcycleService->summary($filters),
            'filters' => $filters,
            'brands' => Brand::orderBy('name')->get(),
            'models' => MotorcycleModel::with('brand')->orderBy('name')->get(),
            'variants' => MotorcycleVariant::with('motorcycleModel.brand')->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)
                ->when($user->isBranchAdmin(), fn ($query) => $query->whereKey($user->branch_id))
                ->orderBy('name')
                ->get(),
            'locations' => Location::with('branch')
                ->where('is_active', true)
                ->when($user->isBranchAdmin(), fn ($query) => $query->where('branch_id', $user->branch_id))
                ->orderBy('name')
                ->get(),
        ]);
    }
}
