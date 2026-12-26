<?php

namespace App\Services\implement;

use App\Models\Brand;
use App\Models\MotorcycleModel;
use App\Services\MotorcycleModelService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class MotorcycleModelImplement implements MotorcycleModelService
{
    public function paginate(): LengthAwarePaginator
    {
        return MotorcycleModel::with('brand')->latest()->paginate(20);
    }

    public function brands(): Collection
    {
        return Brand::orderBy('name')->get();
    }

    public function all(): Collection
    {
        return MotorcycleModel::with('brand')->orderBy('name')->get();
    }

    public function create(array $data): MotorcycleModel
    {
        return MotorcycleModel::create($data);
    }

    public function update(MotorcycleModel $motorcycleModel, array $data): MotorcycleModel
    {
        $motorcycleModel->update($data);

        return $motorcycleModel;
    }

    public function delete(MotorcycleModel $motorcycleModel): void
    {
        $motorcycleModel->delete();
    }
}
