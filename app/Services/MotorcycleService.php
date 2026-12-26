<?php

namespace App\Services;

use App\Models\Motorcycle;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface MotorcycleService
{
    public function paginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function summary(array $filters = []): array;

    public function aggregatedStock(array $filters = []): array;

    public function fifoPaginate(array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function formData(): array;

    public function create(array $data, ?int $createdBy = null): Motorcycle;

    public function findForDetail(Motorcycle $motorcycle): Motorcycle;

    public function update(Motorcycle $motorcycle, array $data): Motorcycle;

    public function delete(Motorcycle $motorcycle): void;

    public function apiPaginate(): LengthAwarePaginator;
}
