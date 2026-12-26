<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MotorcycleModel;
use App\Services\MotorcycleModelService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MotorcycleModelController extends Controller
{
    public function __construct(private readonly MotorcycleModelService $modelService) {}

    public function index()
    {
        return response()->json($this->modelService->paginate());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'brand_id' => ['required', 'exists:brands,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('motorcycle_models', 'code')->where(fn ($query) => $query->where('brand_id', $request->integer('brand_id')))],
            'name' => ['required', 'string', 'max:255'],
        ]);

        return response()->json($this->modelService->create($validated), 201);
    }

    public function show(MotorcycleModel $motorcycleModel)
    {
        return response()->json($motorcycleModel->load('brand'));
    }

    public function update(Request $request, MotorcycleModel $motorcycleModel)
    {
        $validated = $request->validate([
            'brand_id' => ['required', 'exists:brands,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('motorcycle_models', 'code')->where(fn ($query) => $query->where('brand_id', $request->integer('brand_id')))->ignore($motorcycleModel->id)],
            'name' => ['required', 'string', 'max:255'],
        ]);

        return response()->json($this->modelService->update($motorcycleModel, $validated));
    }

    public function destroy(MotorcycleModel $motorcycleModel)
    {
        $this->modelService->delete($motorcycleModel);

        return response()->json(status: 204);
    }
}
