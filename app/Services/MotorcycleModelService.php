<?php

namespace App\Services;

use App\Models\MotorcycleModel;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface MotorcycleModelService
{
    public function paginate(): LengthAwarePaginator;

    public function brands(): Collection;

    public function all(): Collection;

    public function create(array $data): MotorcycleModel;

    public function update(MotorcycleModel $motorcycleModel, array $data): MotorcycleModel;

    public function delete(MotorcycleModel $motorcycleModel): void;
}
