<?php

namespace App\Services;

use App\Models\MotorcycleVariant;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface MotorcycleVariantService
{
    public function paginate(): LengthAwarePaginator;

    public function models(): Collection;

    public function all(): Collection;

    public function create(array $data): MotorcycleVariant;

    public function update(MotorcycleVariant $variant, array $data): MotorcycleVariant;

    public function delete(MotorcycleVariant $variant): void;
}
