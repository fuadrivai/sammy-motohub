<?php

namespace App\Services\implement;

use App\Models\Branch;
use App\Services\BranchService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class BranchImplement implements BranchService
{
    public function all(): Collection
    {
        return Branch::orderBy('name')->get();
    }

    public function active(): Collection
    {
        return Branch::where('is_active', true)->orderBy('name')->get();
    }

    public function find(int $id): Branch
    {
        return Branch::findOrFail($id);
    }

    public function paginate(): LengthAwarePaginator
    {
        return Branch::withCount('locations')->latest()->paginate(20);
    }

    public function create(array $data): Branch
    {
        return Branch::create($data);
    }

    public function update(Branch $branch, array $data): Branch
    {
        $branch->update($data);

        return $branch;
    }

    public function delete(Branch $branch): void
    {
        $branch->delete();
    }

    public function apiPaginate(): LengthAwarePaginator
    {
        return $this->paginate();
    }
}
