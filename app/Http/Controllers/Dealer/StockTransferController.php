<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\StockTransfer;
use App\Services\StockTransferService;
use Illuminate\Http\Request;

class StockTransferController extends Controller
{
    public function __construct(private readonly StockTransferService $transferService) {}

    public function index()
    {
        return view('dealer.stock-transfers.index', ['transfers' => $this->transferService->paginate()]);
    }

    public function create()
    {
        return view('dealer.stock-transfers.create', [
            'locations' => Location::with('branch')->where('is_active', true)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'from_location_id' => ['required', 'exists:locations,id'],
            'to_location_id' => ['required', 'exists:locations,id', 'different:from_location_id'],
            'motorcycle_ids' => ['required', 'array', 'min:1'],
            'motorcycle_ids.*' => ['required', 'exists:motorcycles,id'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $transfer = $this->transferService->create($validated, $validated['motorcycle_ids'], $request->user()->id);

            return redirect()->route('stock-transfers.show', $transfer)->with('success', 'Transfer draft berhasil dibuat.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['motorcycle_ids' => $exception->getMessage()]);
        }
    }

    public function show(StockTransfer $stockTransfer)
    {
        $stockTransfer->load(['fromLocation.branch', 'toLocation.branch', 'items.motorcycle.motorcycleModel.brand']);

        return view('dealer.stock-transfers.show', ['transfer' => $stockTransfer]);
    }

    public function dispatch(StockTransfer $stockTransfer)
    {
        try {
            $this->transferService->dispatch($stockTransfer);

            return back()->with('success', 'Transfer dikirim dan unit masuk status in_transit.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }
    }

    public function receive(StockTransfer $stockTransfer, Request $request)
    {
        try {
            $this->transferService->receive($stockTransfer, $request->user()->id);

            return back()->with('success', 'Transfer diterima dan stok lokasi tujuan diperbarui.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }
    }

    public function cancel(StockTransfer $stockTransfer)
    {
        try {
            $this->transferService->cancel($stockTransfer);

            return back()->with('success', 'Transfer dibatalkan.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }
    }

    public function availableUnits(Request $request)
    {
        $locationId = $request->integer('location_id');

        return response()->json(
            Motorcycle::with(['motorcycleModel.brand'])
                ->where('current_location_id', $locationId)
                ->where('stock_status', 'available')
                ->orderBy('stock_code')
                ->get()
                ->map(fn ($motorcycle) => [
                    'id' => $motorcycle->id,
                    'stock_code' => $motorcycle->stock_code,
                    'label' => ($motorcycle->motorcycleModel->brand->name ?? '').' '.($motorcycle->motorcycleModel->name ?? '').' - '.$motorcycle->stock_code,
                ]),
        );
    }
}
