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

        return view('dealer.motorcycles.stock-summary', [
            'aggregatedStock' => $this->motorcycleService->aggregatedStock($filters),
            'summary' => $this->motorcycleService->summary($filters),
            'brands' => Brand::orderBy('name')->get(),
            'models' => MotorcycleModel::with('brand')->orderBy('name')->get(),
            'variants' => MotorcycleVariant::with('motorcycleModel.brand')->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::with('branch')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
