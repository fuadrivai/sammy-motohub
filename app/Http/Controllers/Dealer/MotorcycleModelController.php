<?php

namespace App\Http\Controllers\Dealer;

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
        return view('dealer.motorcycle-models.index', ['motorcycleModels' => $this->modelService->paginate()]);
    }

    public function create()
    {
        return view('dealer.motorcycle-models.create', ['brands' => $this->modelService->brands()]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'brand_id' => ['required', 'exists:brands,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('motorcycle_models', 'code')->where(fn ($query) => $query->where('brand_id', $request->integer('brand_id')))],
            'name' => ['required', 'string', 'max:255'],
        ]);
        $motorcycleModel = $this->modelService->create($validated);

        if ($request->has('_redirect_tab')) {
            return redirect()->route('motorcycle-masters.index', ['tab' => 'models'])
                ->with('success', 'Model motor berhasil ditambahkan.');
        }

        return redirect()->route('motorcycle-models.show', $motorcycleModel)->with('success', 'Model motor berhasil ditambahkan.');
    }

    public function show(MotorcycleModel $motorcycleModel)
    {
        $motorcycleModel->load(['brand', 'variants']);

        return view('dealer.motorcycle-models.show', compact('motorcycleModel'));
    }

    public function edit(MotorcycleModel $motorcycleModel)
    {
        return view('dealer.motorcycle-models.edit', ['motorcycleModel' => $motorcycleModel, 'brands' => $this->modelService->brands()]);
    }

    public function update(Request $request, MotorcycleModel $motorcycleModel)
    {
        $validated = $request->validate([
            'brand_id' => ['required', 'exists:brands,id'],
            'code' => ['required', 'string', 'max:30', Rule::unique('motorcycle_models', 'code')->where(fn ($query) => $query->where('brand_id', $request->integer('brand_id')))->ignore($motorcycleModel->id)],
            'name' => ['required', 'string', 'max:255'],
        ]);
        $motorcycleModel = $this->modelService->update($motorcycleModel, $validated);

        return redirect()->route('motorcycle-models.show', $motorcycleModel)->with('success', 'Model motor berhasil diperbarui.');
    }

    public function destroy(MotorcycleModel $motorcycleModel)
    {
        $this->modelService->delete($motorcycleModel);

        return redirect()->route('motorcycle-models.index')->with('success', 'Model motor berhasil dihapus.');
    }
}
