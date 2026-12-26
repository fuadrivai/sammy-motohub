<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\GoodsReceipt;
use App\Models\Location;
use App\Models\MotorcycleModel;
use App\Models\PurchaseOrder;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchasingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PurchasingController extends Controller
{
    public function __construct(private readonly PurchasingService $purchasingService) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $purchaseOrders = PurchaseOrder::with(['supplier', 'branch', 'items'])
            ->when($user->isBranchAdmin(), fn ($query) => $query->where('branch_id', $user->branch_id))
            ->latest()
            ->paginate(20);

        return view('dealer.purchasing.index', [
            'purchaseOrders' => $purchaseOrders,
        ]);
    }

    public function create(Request $request)
    {
        $user = $request->user();

        return view('dealer.purchasing.create', [
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
            'branches' => Branch::where('is_active', true)
                ->when($user->isBranchAdmin(), fn ($query) => $query->whereKey($user->branch_id))
                ->orderBy('name')
                ->get(),
            'models' => MotorcycleModel::with(['brand', 'variants'])->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $validated = $request->validate([
            'supplier_id' => ['required', 'exists:suppliers,id'],
            'branch_id' => [
                Rule::requiredIf(fn (): bool => $user->isBranchAdmin()),
                'nullable',
                'exists:branches,id',
            ],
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
        if ($user->isBranchAdmin()) {
            $validated['branch_id'] = $user->branch_id;
        }

        try {
            $purchaseOrder = $this->purchasingService->createPurchaseOrder($validated, $validated['items'], $user->id);

            return redirect()->route('purchasing.show', $purchaseOrder)->with('success', 'Purchase Order berhasil dibuat.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['items' => $exception->getMessage()]);
        }
    }

    public function show(Request $request, PurchaseOrder $purchaseOrder)
    {
        $this->authorizePurchaseOrder($request->user(), $purchaseOrder);
        $purchaseOrder->load(['supplier', 'branch', 'items.motorcycleModel.brand', 'items.motorcycleVariant', 'receipts.location']);

        return view('dealer.purchasing.show', [
            'purchaseOrder' => $purchaseOrder,
            'locations' => Location::with('branch')
                ->where('is_active', true)
                ->when($purchaseOrder->branch_id !== null, fn ($query) => $query->where('branch_id', $purchaseOrder->branch_id))
                ->orderBy('name')
                ->get(),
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

    public function createReceipt(Request $request, PurchaseOrder $purchaseOrder)
    {
        $this->authorizePurchaseOrder($request->user(), $purchaseOrder);
        $purchaseOrder->load(['items.motorcycleModel.brand', 'items.motorcycleVariant']);

        return view('dealer.purchasing.receipt-create', [
            'purchaseOrder' => $purchaseOrder,
            'locations' => Location::with('branch')
                ->where('is_active', true)
                ->when($purchaseOrder->branch_id !== null, fn ($query) => $query->where('branch_id', $purchaseOrder->branch_id))
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function storeReceipt(Request $request, PurchaseOrder $purchaseOrder)
    {
        $this->authorizePurchaseOrder($request->user(), $purchaseOrder);
        $locationRule = Rule::exists('locations', 'id');
        if ($purchaseOrder->branch_id !== null) {
            $locationRule->where('branch_id', $purchaseOrder->branch_id);
        }
        $validated = $request->validate([
            'location_id' => ['required', $locationRule],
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

    public function showReceipt(Request $request, GoodsReceipt $goodsReceipt)
    {
        $goodsReceipt->load('purchaseOrder');
        $this->authorizePurchaseOrder($request->user(), $goodsReceipt->purchaseOrder);
        $goodsReceipt->load(['purchaseOrder.items', 'location.branch', 'items.purchaseOrderItem', 'items.motorcycle']);

        return view('dealer.purchasing.receipt-show', ['receipt' => $goodsReceipt]);
    }

    public function postReceipt(Request $request, GoodsReceipt $goodsReceipt)
    {
        $goodsReceipt->load('purchaseOrder');
        $this->authorizePurchaseOrder($request->user(), $goodsReceipt->purchaseOrder);

        try {
            $this->purchasingService->postGoodsReceipt($goodsReceipt);

            return back()->with('success', 'Goods Receipt diposting dan unit inventori dibuat.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }
    }

    private function authorizePurchaseOrder(User $user, PurchaseOrder $purchaseOrder): void
    {
        if ($user->isBranchAdmin()) {
            abort_unless((int) $purchaseOrder->branch_id === (int) $user->branch_id, 404);
        }
    }
}
