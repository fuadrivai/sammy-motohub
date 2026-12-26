<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\StockTransfer;
use App\Models\User;
use App\Services\StockTransferService;
use Illuminate\Http\Request;

class StockTransferController extends Controller
{
    public function __construct(private readonly StockTransferService $transferService) {}

    public function index(Request $request)
    {
        $branchId = $request->user()->isBranchAdmin() ? (int) $request->user()->branch_id : null;

        return view('dealer.stock-transfers.index', ['transfers' => $this->transferService->paginate($branchId)]);
    }

    public function create(Request $request)
    {
        return view('dealer.stock-transfers.create', [
            'locations' => Location::with('branch')
                ->where('is_active', true)
                ->when($request->user()->isBranchAdmin(), fn ($query) => $query->where('branch_id', $request->user()->branch_id))
                ->orderBy('name')
                ->get(),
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
        if ($request->user()->isBranchAdmin()) {
            $locationCount = Location::whereIn('id', [
                $validated['from_location_id'],
                $validated['to_location_id'],
            ])->where('branch_id', $request->user()->branch_id)->count();
            abort_unless($locationCount === 2, 404);
        }

        try {
            $transfer = $this->transferService->create($validated, $validated['motorcycle_ids'], $request->user()->id);

            return redirect()->route('stock-transfers.show', $transfer)->with('success', 'Transfer draft berhasil dibuat.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['motorcycle_ids' => $exception->getMessage()]);
        }
    }

    public function show(Request $request, StockTransfer $stockTransfer)
    {
        $this->authorizeTransfer($request->user(), $stockTransfer);
        $stockTransfer->load(['fromLocation.branch', 'toLocation.branch', 'items.motorcycle.motorcycleModel.brand']);

        return view('dealer.stock-transfers.show', ['transfer' => $stockTransfer]);
    }

    public function dispatch(Request $request, StockTransfer $stockTransfer)
    {
        $this->authorizeTransfer($request->user(), $stockTransfer);

        try {
            $this->transferService->dispatch($stockTransfer);

            return back()->with('success', 'Transfer dikirim dan unit masuk status in_transit.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }
    }

    public function receive(StockTransfer $stockTransfer, Request $request)
    {
        $this->authorizeTransfer($request->user(), $stockTransfer);

        try {
            $this->transferService->receive($stockTransfer, $request->user()->id);

            return back()->with('success', 'Transfer diterima dan stok lokasi tujuan diperbarui.');
        } catch (\InvalidArgumentException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }
    }

    public function cancel(Request $request, StockTransfer $stockTransfer)
    {
        $this->authorizeTransfer($request->user(), $stockTransfer);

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
        if ($request->user()->isBranchAdmin()) {
            abort_unless(
                Location::whereKey($locationId)->where('branch_id', $request->user()->branch_id)->exists(),
                404,
            );
        }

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

    private function authorizeTransfer(User $user, StockTransfer $transfer): void
    {
        if (! $user->isBranchAdmin()) {
            return;
        }

        $locationsInBranch = Location::whereIn('id', [
            $transfer->from_location_id,
            $transfer->to_location_id,
        ])->where('branch_id', $user->branch_id)->count();

        abort_unless($locationsInBranch === 2, 404);
    }
}
