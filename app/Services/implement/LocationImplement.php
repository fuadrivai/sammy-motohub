<?php

namespace App\Services\implement;

use App\Models\Branch;
use App\Models\Location;
use App\Services\LocationService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class LocationImplement implements LocationService
{
    public function paginate(): LengthAwarePaginator
    {
        return Location::with('branch')->latest()->paginate(20);
    }

    public function branches(): Collection
    {
        return Branch::where('is_active', true)->orderBy('name')->get();
    }

    public function create(array $data): Location
    {
        return Location::create($data);
    }

    public function find(int $id): Location
    {
        return Location::with('branch')->findOrFail($id);
    }

    public function update(Location $location, array $data): Location
    {
        $location->update($data);

        return $location;
    }

    public function delete(Location $location): void
    {
        $location->delete();
    }

    public function apiPaginate(): LengthAwarePaginator
    {
        return Location::with('branch')->latest()->paginate(20);
    }
}
