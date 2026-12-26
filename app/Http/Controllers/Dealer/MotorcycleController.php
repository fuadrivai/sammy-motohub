<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Brand;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleModel;
use App\Models\MotorcycleVariant;
use App\Services\MotorcycleService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MotorcycleController extends Controller
{
    /**
     * @var list<int>
     */
    private const PER_PAGE_OPTIONS = [5, 10, 15, 20, 100, 200];

    public function __construct(private readonly MotorcycleService $motorcycleService) {}

    public function index(Request $request)
    {
        $filters = $request->only(['brand', 'model', 'variant', 'branch', 'location']);
        $user = $request->user();
        if ($user->isBranchAdmin()) {
            $filters['branch'] = $user->branch_id;
        }
        $pagination = $request->validate([
            'per_page' => ['nullable', Rule::in(self::PER_PAGE_OPTIONS)],
        ]);
        $perPage = (int) ($pagination['per_page'] ?? 20);
        $motorcycles = $this->motorcycleService->paginate($filters, $perPage);

        return view('dealer.motorcycles.index', [
            'motorcycles' => $motorcycles,
            'filters' => $filters,
            'perPage' => $perPage,
            'perPageOptions' => self::PER_PAGE_OPTIONS,
            'summary' => $this->motorcycleService->summary($filters),
            'brands' => Brand::orderBy('name')->get(),
            'models' => MotorcycleModel::with('brand')->orderBy('name')->get(),
            'variants' => MotorcycleVariant::with('motorcycleModel.brand')->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)
                ->when($user->isBranchAdmin(), fn ($query) => $query->whereKey($user->branch_id))
                ->orderBy('name')
                ->get(),
            'locations' => Location::with('branch')
                ->where('is_active', true)
                ->when($user->isBranchAdmin(), fn ($query) => $query->where('branch_id', $user->branch_id))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(Request $request)
    {
        $formData = $this->motorcycleService->formData();
        if ($request->user()->isBranchAdmin()) {
            $formData['locations'] = Location::with('branch')
                ->where('is_active', true)
                ->where('branch_id', $request->user()->branch_id)
                ->orderBy('name')
                ->get();
        }

        return view('dealer.motorcycles.create', $formData);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $locationRule = Rule::exists('locations', 'id');
        if ($user->isBranchAdmin()) {
            $locationRule->where('branch_id', $user->branch_id)->where('is_active', true);
        }
        $validated = $request->validate([
            'stock_code' => ['required', 'string', 'max:255', 'unique:motorcycles,stock_code'],
            'motorcycle_model_id' => ['required', 'exists:motorcycle_models,id'],
            'motorcycle_variant_id' => ['nullable', 'exists:motorcycle_variants,id'],
            'motorcycle_color_id' => ['nullable', 'exists:motorcycle_colors,id'],
            'engine_number' => ['required', 'string', 'max:255', 'unique:motorcycles,engine_number'],
            'chassis_number' => ['required', 'string', 'max:255', 'unique:motorcycles,chassis_number'],
            'production_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'arrival_date' => ['required', 'date'],
            'condition' => ['required', 'in:new,used'],
            'color' => ['nullable', 'string', 'max:255'],
            'current_location_id' => [
                Rule::requiredIf(fn (): bool => $user->isBranchAdmin()),
                'nullable',
                $locationRule,
            ],
            'stock_status' => ['required', 'string', 'max:30'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
            'images' => ['required', 'array', 'min:1', 'max:5'],
            'images.*' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $images = $validated['images'];
        unset($validated['images']);

        $motorcycle = $this->motorcycleService->create($validated, $user->id);
        foreach ($images as $index => $image) {
            $path = $image->store('motorcycles/'.$motorcycle->id, 'public');
            $motorcycle->images()->create([
                'disk' => 'public',
                'path' => $path,
                'is_primary' => $index === 0,
                'sort_order' => $index,
            ]);
        }

        return redirect()->route('motorcycles.show', $motorcycle)
            ->with('success', 'Unit motor berhasil didaftarkan.');
    }

    public function show(Request $request, Motorcycle $motorcycle)
    {
        $this->authorizeMotorcycle($request, $motorcycle);
        $motorcycle = $this->motorcycleService->findForDetail($motorcycle);

        return view('dealer.motorcycles.show', compact('motorcycle'));
    }

    public function edit(Request $request, Motorcycle $motorcycle)
    {
        $this->authorizeMotorcycle($request, $motorcycle);
        $formData = $this->motorcycleService->formData();
        if ($request->user()->isBranchAdmin()) {
            $formData['locations'] = Location::with('branch')
                ->where('is_active', true)
                ->where('branch_id', $request->user()->branch_id)
                ->orderBy('name')
                ->get();
        }

        return view('dealer.motorcycles.edit', [
            'motorcycle' => $motorcycle,
            ...$formData,
        ]);
    }

    public function update(Request $request, Motorcycle $motorcycle)
    {
        $this->authorizeMotorcycle($request, $motorcycle);
        $user = $request->user();
        $locationRule = Rule::exists('locations', 'id');
        if ($user->isBranchAdmin()) {
            $locationRule->where('branch_id', $user->branch_id)->where('is_active', true);
        }
        $validated = $request->validate([
            'stock_code' => ['required', 'string', 'max:255', 'unique:motorcycles,stock_code,'.$motorcycle->id],
            'motorcycle_model_id' => ['required', 'exists:motorcycle_models,id'],
            'motorcycle_variant_id' => ['nullable', 'exists:motorcycle_variants,id'],
            'motorcycle_color_id' => ['nullable', 'exists:motorcycle_colors,id'],
            'engine_number' => ['required', 'string', 'max:255', 'unique:motorcycles,engine_number,'.$motorcycle->id],
            'chassis_number' => ['required', 'string', 'max:255', 'unique:motorcycles,chassis_number,'.$motorcycle->id],
            'production_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'arrival_date' => ['required', 'date'],
            'condition' => ['required', 'in:new,used'],
            'color' => ['nullable', 'string', 'max:255'],
            'current_location_id' => [
                Rule::requiredIf(fn (): bool => $user->isBranchAdmin()),
                'nullable',
                $locationRule,
            ],
            'stock_status' => ['required', 'string', 'max:30'],
            'purchase_cost' => ['nullable', 'numeric', 'min:0'],
            'selling_price' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'description' => ['nullable', 'string'],
        ]);

        $motorcycle = $this->motorcycleService->update($motorcycle, $validated);

        return redirect()->route('motorcycles.show', $motorcycle)
            ->with('success', 'Data unit motor berhasil diperbarui.');
    }

    public function destroy(Request $request, Motorcycle $motorcycle)
    {
        $this->authorizeMotorcycle($request, $motorcycle);
        $this->motorcycleService->delete($motorcycle);

        return redirect()->route('motorcycles.index')
            ->with('success', 'Unit motor berhasil dihapus.');
    }

    private function authorizeMotorcycle(Request $request, Motorcycle $motorcycle): void
    {
        if ($request->user()->isBranchAdmin()) {
            abort_unless(
                $motorcycle->location()->where('branch_id', $request->user()->branch_id)->exists(),
                404,
            );
        }
    }
}
