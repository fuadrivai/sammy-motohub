<?php

namespace App\Services\implement;

use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleAcquisition;
use App\Models\MotorcycleColor;
use App\Models\MotorcycleModel;
use App\Models\MotorcycleVariant;
use App\Models\StockMovement;
use App\Services\MotorcycleService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

class MotorcycleImplement implements MotorcycleService
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return Motorcycle::with(['motorcycleModel.brand', 'motorcycleVariant', 'motorcycleColor', 'location.branch', 'images'])
            ->when($filters['brand'] ?? null, fn ($query, $brand) => $query->whereHas('motorcycleModel.brand', fn ($brandQuery) => $brandQuery->whereKey($brand)))
            ->when($filters['model'] ?? null, fn ($query, $model) => $query->where('motorcycle_model_id', $model))
            ->when($filters['variant'] ?? null, fn ($query, $variant) => $query->where('motorcycle_variant_id', $variant))
            ->when($filters['branch'] ?? null, fn ($query, $branch) => $query->whereHas('location', fn ($locationQuery) => $locationQuery->where('branch_id', $branch)))
            ->when($filters['location'] ?? null, fn ($query, $location) => $query->where('current_location_id', $location))
            ->latest()
            ->paginate($perPage)
            ->withQueryString();
    }

    public function summary(array $filters = []): array
    {
        $query = Motorcycle::query()
            ->when($filters['brand'] ?? null, fn ($query, $brand) => $query->whereHas('motorcycleModel.brand', fn ($brandQuery) => $brandQuery->whereKey($brand)))
            ->when($filters['model'] ?? null, fn ($query, $model) => $query->where('motorcycle_model_id', $model))
            ->when($filters['variant'] ?? null, fn ($query, $variant) => $query->where('motorcycle_variant_id', $variant))
            ->when($filters['branch'] ?? null, fn ($query, $branch) => $query->whereHas('location', fn ($locationQuery) => $locationQuery->where('branch_id', $branch)))
            ->when($filters['location'] ?? null, fn ($query, $location) => $query->where('current_location_id', $location));

        $total = (clone $query)->count();

        return [
            'total' => $total,
            'available' => (clone $query)->where('stock_status', 'available')->count(),
            'reserved' => (clone $query)->where('stock_status', 'reserved')->count(),
            'without_location' => (clone $query)->whereNull('current_location_id')->count(),
            'branches' => (clone $query)->whereNotNull('current_location_id')
                ->with('location')
                ->get()
                ->pluck('location.branch_id')
                ->filter()
                ->unique()
                ->count(),
            'locations' => (clone $query)->whereNotNull('current_location_id')->distinct()->count('current_location_id'),
        ];
    }

    public function aggregatedStock(array $filters = []): array
    {
        $query = DB::table('motorcycles')
            ->join('motorcycle_models', 'motorcycles.motorcycle_model_id', '=', 'motorcycle_models.id')
            ->join('brands', 'motorcycle_models.brand_id', '=', 'brands.id')
            ->leftJoin('motorcycle_variants', 'motorcycles.motorcycle_variant_id', '=', 'motorcycle_variants.id')
            ->leftJoin('locations', 'motorcycles.current_location_id', '=', 'locations.id')
            ->leftJoin('branches', 'locations.branch_id', '=', 'branches.id')
            ->select([
                'brands.id as brand_id',
                'brands.name as brand',
                'motorcycle_models.id as model_id',
                'motorcycle_models.name as model',
                'motorcycle_variants.id as variant_id',
                'motorcycle_variants.name as variant',
                'branches.id as branch_id',
                'branches.name as branch',
                DB::raw('COUNT(motorcycles.id) as total'),
                DB::raw("SUM(CASE WHEN motorcycles.stock_status = 'available' THEN 1 ELSE 0 END) as available"),
                DB::raw("SUM(CASE WHEN motorcycles.stock_status = 'reserved' THEN 1 ELSE 0 END) as reserved"),
            ])
            ->when($filters['brand'] ?? null, fn ($query, $brand) => $query->where('brands.id', $brand))
            ->when($filters['model'] ?? null, fn ($query, $model) => $query->where('motorcycle_models.id', $model))
            ->when($filters['variant'] ?? null, fn ($query, $variant) => $query->where('motorcycle_variants.id', $variant))
            ->when($filters['branch'] ?? null, fn ($query, $branch) => $query->where('branches.id', $branch))
            ->when($filters['location'] ?? null, fn ($query, $location) => $query->where('locations.id', $location))
            ->groupBy(
                'brands.id',
                'brands.name',
                'motorcycle_models.id',
                'motorcycle_models.name',
                'motorcycle_variants.id',
                'motorcycle_variants.name',
                'branches.id',
                'branches.name',
            )
            ->orderBy('brands.name')
            ->orderBy('motorcycle_models.name')
            ->orderBy('motorcycle_variants.name')
            ->orderBy('branches.name')
            ->get();

        return $query->map(fn ($row) => (array) $row)->all();
    }

    public function fifoPaginate(array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return Motorcycle::with(['motorcycleModel.brand', 'motorcycleVariant', 'location.branch'])
            ->whereIn('stock_status', ['available', 'reserved'])
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('stock_status', $status))
            ->when($filters['brand'] ?? null, fn ($query, $brand) => $query->whereHas('motorcycleModel.brand', fn ($brandQuery) => $brandQuery->whereKey($brand)))
            ->when($filters['model'] ?? null, fn ($query, $model) => $query->where('motorcycle_model_id', $model))
            ->when($filters['variant'] ?? null, fn ($query, $variant) => $query->where('motorcycle_variant_id', $variant))
            ->when($filters['branch'] ?? null, fn ($query, $branch) => $query->whereHas('location', fn ($locationQuery) => $locationQuery->where('branch_id', $branch)))
            ->when($filters['location'] ?? null, fn ($query, $location) => $query->where('current_location_id', $location))
            ->orderByRaw('arrival_date IS NULL ASC')
            ->orderBy('arrival_date')
            ->orderBy('id')
            ->paginate($perPage)
            ->withQueryString();
    }

    public function formData(): array
    {
        return [
            'models' => MotorcycleModel::with('brand')->orderBy('name')->get(),
            'variants' => MotorcycleVariant::with('motorcycleModel.brand')->where('is_active', true)->orderBy('name')->get(),
            'colors' => MotorcycleColor::where('is_active', true)->orderBy('name')->get(),
            'locations' => Location::with('branch')->where('is_active', true)->orderBy('name')->get(),
        ];
    }

    public function create(array $data, ?int $createdBy = null): Motorcycle
    {
        $motorcycle = Motorcycle::create($data);
        MotorcycleAcquisition::create([
            'motorcycle_id' => $motorcycle->id,
            'acquisition_type' => 'initial',
            'acquired_at' => $motorcycle->arrival_date,
            'purchase_cost' => $motorcycle->purchase_cost,
            'condition' => $motorcycle->condition,
            'location_id' => $motorcycle->current_location_id,
            'notes' => $motorcycle->notes,
            'created_by' => $createdBy,
        ]);
        StockMovement::create([
            'motorcycle_id' => $motorcycle->id,
            'movement_type' => 'registration',
            'to_location_id' => $motorcycle->current_location_id,
            'movement_date' => now(),
            'created_by' => $createdBy,
        ]);

        return $motorcycle;
    }

    public function findForDetail(Motorcycle $motorcycle): Motorcycle
    {
        return $motorcycle->load([
            'motorcycleModel.brand',
            'motorcycleVariant',
            'motorcycleColor',
            'location.branch',
            'movements.fromLocation.branch',
            'movements.toLocation.branch',
            'images',
            'acquisitions.location.branch',
            'acquisitions.createdBy',
        ]);
    }

    public function update(Motorcycle $motorcycle, array $data): Motorcycle
    {
        $motorcycle->update($data);

        return $motorcycle;
    }

    public function delete(Motorcycle $motorcycle): void
    {
        $motorcycle->delete();
    }

    public function apiPaginate(): LengthAwarePaginator
    {
        return $this->paginate();
    }
}
