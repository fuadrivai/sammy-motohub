<?php

namespace App\Services;

use App\Models\Branch;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface BranchService
{
    public function all(): Collection;

    public function active(): Collection;

    public function find(int $id): Branch;

    public function paginate(): LengthAwarePaginator;

    public function create(array $data): Branch;

    public function update(Branch $branch, array $data): Branch;

    public function delete(Branch $branch): void;

    public function apiPaginate(): LengthAwarePaginator;
}
