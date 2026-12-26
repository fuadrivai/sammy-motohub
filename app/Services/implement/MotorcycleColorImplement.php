<?php

namespace App\Services\implement;

use App\Models\MotorcycleColor;
use App\Services\MotorcycleColorService;
use Illuminate\Database\Eloquent\Collection;

class MotorcycleColorImplement implements MotorcycleColorService
{
    public function all(): Collection
    {
        return MotorcycleColor::orderBy('name')->get();
    }

    public function create(array $data): MotorcycleColor
    {
        return MotorcycleColor::create($data);
    }

    public function update(MotorcycleColor $color, array $data): MotorcycleColor
    {
        $color->update($data);

        return $color;
    }

    public function delete(MotorcycleColor $color): void
    {
        $color->delete();
    }
}
