<?php

namespace App\Services;

use App\Models\MotorcycleColor;
use Illuminate\Database\Eloquent\Collection;

interface MotorcycleColorService
{
    public function all(): Collection;

    public function create(array $data): MotorcycleColor;

    public function update(MotorcycleColor $color, array $data): MotorcycleColor;

    public function delete(MotorcycleColor $color): void;
}
