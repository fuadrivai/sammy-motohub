<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\GoodsReceipt;
use App\Models\Location;
use App\Models\MotorcycleModel;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Services\PurchasingService;
use Illuminate\Http\Request;

class PurchasingController extends Controller
{
    public function __construct(private readonly PurchasingService $purchasingService) {}

    public function index()
    {
        return view('dealer.purchasing.index', [
            'purchaseOrders' => PurchaseOrder::with(['supplier', 'branch', 'items'])->latest()->paginate(20),
        ]);
    }

    public function create()
    {
        return view('dealer.purchasing.create', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)->orderBy('name')->get(),
            'models' => MotorcycleModel::with(['brand', 'variants'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'branch_id' => ['nullable', 'exists:branches,id'],
            'order_date' => ['required', 'date'],
            'expected_date' => ['nullable', 'date'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.motorcycle_model_id' => ['required', 'exists:motorcycle_models,id'],
            'items.*.motorcycle_variant_id' => ['nullable', 'exists:motorcycle_variants,id'],
            'items.*.description' => ['nullable', 'string'],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        try {
            $purchaseOrder = $this->purchasingService->createPurchaseOrder($validated, $validated['items'], $request->user()->id);

            return redirect()->route('purchasing.show', $purchaseOrder)->with('success', 'Purchase Order berhasil dibuat.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }
    }

    public function show(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['supplier', 'branch', 'items.motorcycleModel.brand', 'items.motorcycleVariant', 'receipts.location']);

        return view('dealer.purchasing.show', [
            'purchaseOrder' => $purchaseOrder,
            'locations' => Location::with('branch')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function suppliers(Request $request)
    {
        $validated = $request->validate([
            'code' => ['required', 'string', 'max:30', 'unique:suppliers,code'],
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
        ]);

        Supplier::create([...$validated, 'is_active' => true]);

        return back()->with('success', 'Supplier berhasil ditambahkan.');
    }

    public function createReceipt(PurchaseOrder $purchaseOrder)
    {
        $purchaseOrder->load(['items.motorcycleModel.brand', 'items.motorcycleVariant']);

        return view('dealer.purchasing.receipt-create', [
            'purchaseOrder' => $purchaseOrder,
            'locations' => Location::with('branch')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function storeReceipt(PurchaseOrder $purchaseOrder, Request $request)
    {
        $validated = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'receipt_date' => ['required', 'date'],
            'units' => ['required', 'array', 'min:1'],
            'units.*.purchase_order_item_id' => ['required', 'exists:purchase_order_items,id'],
            'units.*.stock_code' => ['required', 'string', 'unique:motorcycles,stock_code'],
            'units.*.engine_number' => ['required', 'string', 'unique:motorcycles,engine_number'],
            'units.*.chassis_number' => ['required', 'string', 'unique:motorcycles,chassis_number'],
        ]);

        try {
            $receipt = $this->purchasingService->createGoodsReceipt($purchaseOrder, $validated, $validated['units'], $request->user()->id);

            return redirect()->route('purchasing.receipt.show', $receipt)->with('success', 'Goods Receipt draft berhasil dibuat.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['units' => $exception->getMessage()]);
        }
    }

    public function showReceipt(GoodsReceipt $goodsReceipt)
    {
        $goodsReceipt->load(['purchaseOrder.items', 'location.branch', 'items.purchaseOrderItem', 'items.motorcycle']);

        return view('dealer.purchasing.receipt-show', ['receipt' => $goodsReceipt]);
    }

    public function postReceipt(GoodsReceipt $goodsReceipt)
    {
        try {
            $this->purchasingService->postGoodsReceipt($goodsReceipt);

            return back()->with('success', 'Goods Receipt diposting dan unit inventori dibuat.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }
    }
}
