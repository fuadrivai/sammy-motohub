<?php

namespace App\Services;

use App\Models\Location;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface LocationService
{
    public function paginate(): LengthAwarePaginator;

    public function branches(): Collection;

    public function create(array $data): Location;

    public function find(int $id): Location;

    public function update(Location $location, array $data): Location;

    public function delete(Location $location): void;

    public function apiPaginate(): LengthAwarePaginator;
}
