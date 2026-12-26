<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\BrandService;
use Illuminate\Http\Request;

class BrandController extends Controller
{
    public function __construct(private readonly BrandService $brandService) {}

    public function index()
    {
        return view('dealer.brands.index', ['brands' => $this->brandService->paginate()]);
    }

    public function create()
    {
        return view('dealer.brands.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:brands,code'],
            'name' => ['required', 'string', 'max:255'],
        ]);
        $brand = $this->brandService->create($validated);

        if ($request->has('_redirect_tab')) {
            return redirect()->route('motorcycle-masters.index', ['tab' => 'brands'])
                ->with('success', 'Brand berhasil ditambahkan.');
        }

        return redirect()->route('brands.show', $brand)->with('success', 'Brand berhasil ditambahkan.');
    }

    public function show(Brand $brand)
    {
        return view('dealer.brands.show', compact('brand'));
    }

    public function edit(Brand $brand)
    {
        return view('dealer.brands.edit', compact('brand'));
    }

    public function update(Request $request, Brand $brand)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20', 'unique:brands,code,'.$brand->id],
            'name' => ['required', 'string', 'max:255'],
        ]);
        $brand = $this->brandService->update($brand, $validated);

        return redirect()->route('brands.show', $brand)->with('success', 'Brand berhasil diperbarui.');
    }

    public function destroy(Brand $brand)
    {
        $this->brandService->delete($brand);

        return redirect()->route('brands.index')->with('success', 'Brand berhasil dihapus.');
    }
}
