<?php

namespace App\Http\Controllers\Dealer;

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
        return view('dealer.motorcycle-variants.index', ['variants' => $this->variantService->paginate()]);
    }

    public function create()
    {
        return view('dealer.motorcycle-variants.create', ['models' => $this->variantService->models()]);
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
        $variant = $this->variantService->create($validated);

        if ($request->has('_redirect_tab')) {
            return redirect()->route('motorcycle-masters.index', ['tab' => 'variants'])
                ->with('success', 'Variant berhasil ditambahkan.');
        }

        return redirect()->route('motorcycle-variants.show', $variant)->with('success', 'Variant berhasil ditambahkan.');
    }

    public function show(MotorcycleVariant $motorcycleVariant)
    {
        $motorcycleVariant->load('motorcycleModel.brand');

        return view('dealer.motorcycle-variants.show', ['variant' => $motorcycleVariant]);
    }

    public function edit(MotorcycleVariant $motorcycleVariant)
    {
        return view('dealer.motorcycle-variants.edit', ['variant' => $motorcycleVariant, 'models' => $this->variantService->models()]);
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
        $motorcycleVariant = $this->variantService->update($motorcycleVariant, $validated);

        return redirect()->route('motorcycle-variants.show', $motorcycleVariant)->with('success', 'Variant berhasil diperbarui.');
    }

    public function destroy(MotorcycleVariant $motorcycleVariant)
    {
        $this->variantService->delete($motorcycleVariant);

        return redirect()->route('motorcycle-variants.index')->with('success', 'Variant berhasil dihapus.');
    }
}
