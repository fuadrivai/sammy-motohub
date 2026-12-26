<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\MotorcycleVariant;
use App\Services\MotorcycleVariantService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MotorcycleVariantController extends Controller
{
    public function __construct(private readonly MotorcycleVariantService $variantService) {}

    public function index()
    {
        return response()->json($this->variantService->paginate());
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'motorcycle_model_id' => ['required', 'exists:motorcycle_models,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('motorcycle_variants', 'code')->where(fn ($query) => $query->where('motorcycle_model_id', $request->integer('motorcycle_model_id')))],
            'name' => ['required', 'string', 'max:255'],
            'engine_capacity' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ]);

        return response()->json($this->variantService->create($validated), 201);
    }

    public function show(MotorcycleVariant $motorcycleVariant)
    {
        return response()->json($motorcycleVariant->load('motorcycleModel.brand'));
    }

    public function update(Request $request, MotorcycleVariant $motorcycleVariant)
    {
        $validated = $request->validate([
            'motorcycle_model_id' => ['required', 'exists:motorcycle_models,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('motorcycle_variants', 'code')->where(fn ($query) => $query->where('motorcycle_model_id', $request->integer('motorcycle_model_id')))->ignore($motorcycleVariant->id)],
            'name' => ['required', 'string', 'max:255'],
            'engine_capacity' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['required', 'boolean'],
        ]);

        return response()->json($this->variantService->update($motorcycleVariant, $validated));
    }

    public function destroy(MotorcycleVariant $motorcycleVariant)
    {
        $this->variantService->delete($motorcycleVariant);

        return response()->json(status: 204);
    }
}
