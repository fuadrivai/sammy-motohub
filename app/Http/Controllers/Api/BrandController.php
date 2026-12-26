<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\BrandService;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function __construct(private readonly BrandService $brandService) {}

    public function index()
    {
        return response()->json($this->brandService->paginate());
    }

    public function store(Request $request)
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:20', 'unique:brands,code'], 'name' => ['required', 'string', 'max:255']]);

        return response()->json($this->brandService->create($validated), 201);
    }

    public function show(Brand $brand)
    {
        return response()->json($brand);
    }

    public function update(Request $request, Brand $brand)
    {
        $validated = $request->validate(['code' => ['required', 'string', 'max:20', 'unique:brands,code,'.$brand->id], 'name' => ['required', 'string', 'max:255']]);

        return response()->json($this->brandService->update($brand, $validated));
    }

    public function destroy(Brand $brand)
    {
        $this->brandService->delete($brand);

        return response()->json(status: 204);
    }
}
