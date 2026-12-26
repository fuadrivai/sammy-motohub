<?php

namespace App\Services\implement;

use App\Models\MotorcycleModel;
use App\Models\MotorcycleVariant;
use App\Services\MotorcycleVariantService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class MotorcycleVariantImplement implements MotorcycleVariantService
{
    public function paginate(): LengthAwarePaginator
    {
        return MotorcycleVariant::with('motorcycleModel.brand')->latest()->paginate(20);
    }

    public function models(): Collection
    {
        return MotorcycleModel::with('brand')->orderBy('name')->get();
    }

    public function all(): Collection
    {
        return MotorcycleVariant::with('motorcycleModel.brand')->orderBy('name')->get();
    }

    public function create(array $data): MotorcycleVariant
    {
        return MotorcycleVariant::create($data);
    }

    public function update(MotorcycleVariant $variant, array $data): MotorcycleVariant
    {
        $variant->update($data);

        return $variant;
    }

    public function delete(MotorcycleVariant $variant): void
    {
        $variant->delete();
    }
}
