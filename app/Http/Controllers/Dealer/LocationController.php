<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Services\LocationService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LocationController extends Controller
{
    public function __construct(private readonly LocationService $locationService) {}

    public function index()
    {
        return view('dealer.locations.index', [
            'locations' => $this->locationService->paginate(),
        ]);
    }

    public function create()
    {
        return view('dealer.locations.create', [
            'branches' => $this->locationService->branches(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('locations', 'code')->where(fn ($query) => $query->where('branch_id', $request->input('branch_id'))),
            ],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:warehouse,branch,showroom,workshop'],
            'is_active' => ['required', 'boolean'],
        ]);

        $location = $this->locationService->create($validated);

        return redirect()->route('locations.show', $location)
            ->with('success', 'Lokasi berhasil ditambahkan.');
    }

    public function show(Location $location)
    {
        $location = $this->locationService->find($location->id);

        return view('dealer.locations.show', compact('location'));
    }

    public function edit(Location $location)
    {
        return view('dealer.locations.edit', [
            'location' => $location,
            'branches' => $this->locationService->branches(),
        ]);
    }

    public function update(Request $request, Location $location)
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'code' => [
                'required',
                'string',
                'max:20',
                Rule::unique('locations', 'code')
                    ->where(fn ($query) => $query->where('branch_id', $request->input('branch_id')))
                    ->ignore($location->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:warehouse,branch,showroom,workshop'],
            'is_active' => ['required', 'boolean'],
        ]);

        $location = $this->locationService->update($location, $validated);

        return redirect()->route('locations.show', $location)
            ->with('success', 'Lokasi berhasil diperbarui.');
    }

    public function destroy(Location $location)
    {
        $this->locationService->delete($location);

        return redirect()->route('locations.index')
            ->with('success', 'Lokasi berhasil dihapus.');
    }
}
