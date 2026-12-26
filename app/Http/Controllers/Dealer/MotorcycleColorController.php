<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\MotorcycleColor;
use App\Services\MotorcycleColorService;
use Illuminate\Http\Request;

class MotorcycleColorController extends Controller
{
    public function __construct(private readonly MotorcycleColorService $colorService) {}

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:motorcycle_colors,code'],
            'name' => ['required', 'string', 'max:255'],
            'is_active' => ['required', 'boolean'],
        ]);
        $this->colorService->create($validated);

        return redirect()->route('motorcycle-masters.index', ['tab' => 'colors'])
            ->with('success', 'Warna berhasil ditambahkan.');
    }

    public function destroy(MotorcycleColor $motorcycleColor)
    {
        $this->colorService->delete($motorcycleColor);

        return redirect()->route('motorcycle-masters.index', ['tab' => 'colors'])
            ->with('success', 'Warna berhasil dihapus.');
    }
}
