<?php

namespace App\Http\Controllers\Api;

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
        return response()->json($this->locationService->apiPaginate());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'code' => ['required', 'string', 'max:20', Rule::unique('locations', 'code')->where(fn ($query) => $query->where('branch_id', $request->input('branch_id')))],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:warehouse,branch,showroom,workshop'],
            'is_active' => ['required', 'boolean'],
        ]);

        return response()->json($this->locationService->create($validated), 201);
    }

    public function show(Location $location)
    {
        return response()->json($this->locationService->find($location->id));
    }

    public function update(Request $request, Location $location)
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'code' => ['required', 'string', 'max:20', Rule::unique('locations', 'code')->where(fn ($query) => $query->where('branch_id', $request->input('branch_id')))->ignore($location->id)],
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'in:warehouse,branch,showroom,workshop'],
            'is_active' => ['required', 'boolean'],
        ]);

        return response()->json($this->locationService->update($location, $validated));
    }

    public function destroy(Location $location)
    {
        $this->locationService->delete($location);

        return response()->json(status: 204);
    }
}
