<?php

namespace App\Services\implement;

use App\Models\Brand;
use App\Services\BrandService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class BrandImplement implements BrandService
{
    public function paginate(): LengthAwarePaginator
    {
        return Brand::latest()->paginate(20);
    }

    public function all(): Collection
    {
        return Brand::orderBy('name')->get();
    }

    public function create(array $data): Brand
    {
        return Brand::create($data);
    }

    public function update(Brand $brand, array $data): Brand
    {
        $brand->update($data);

        return $brand;
    }

    public function delete(Brand $brand): void
    {
        $brand->delete();
    }
}
