<?php

namespace App\Services\implement;

use App\Models\Branch;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Services\DashboardService;

class DashboardImplement implements DashboardService
{
    public function summary(): array
    {
        return [
            'motorcycles' => Motorcycle::count(),
            'availableMotorcycles' => Motorcycle::where('stock_status', 'available')->count(),
            'branches' => Branch::where('is_active', true)->count(),
            'locations' => Location::where('is_active', true)->count(),
            'recentMotorcycles' => Motorcycle::with(['motorcycleModel.brand', 'location'])
                ->latest()
                ->limit(8)
                ->get(),
        ];
    }
}
