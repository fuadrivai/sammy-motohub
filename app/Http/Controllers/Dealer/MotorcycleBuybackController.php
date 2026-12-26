<?php

namespace App\Http\Controllers\Dealer;

use App\Http\Controllers\Controller;
use App\Models\Location;
use App\Models\Motorcycle;
use App\Models\MotorcycleAcquisition;
use App\Models\StockMovement;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class MotorcycleBuybackController extends Controller
{
    public function create(Request $request): View
    {
        $data = [
            'locations' => Location::query()
                ->with('branch')
                ->where('is_active', true)
                ->when(
                    $request->user()->isBranchAdmin(),
                    fn (Builder $query) => $query->where('branch_id', $request->user()->branch_id),
                )
                ->orderBy('name')
                ->get(),
            'matchStatus' => null,
            'motorcycle' => null,
            'salesOrders' => collect(),
            'acquisitions' => collect(),
        ];
        $search = $request->session()->get('motorcycle_buyback_search');

        if (is_array($search) && isset($search['engine_number'], $search['chassis_number'])) {
            $request->session()->keep('motorcycle_buyback_search');
            $data = [
                ...$data,
                ...$this->lookupData($request, $search),
            ];
        }

        return view('dealer.motorcycle-buybacks.create', $data);
    }

    public function lookup(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'engine_number' => ['required', 'string', 'max:255'],
            'chassis_number' => ['required', 'string', 'max:255'],
        ]);
        $engineNumber = trim($validated['engine_number']);
        $chassisNumber = trim($validated['chassis_number']);

        return redirect()->route('motorcycle-buybacks.create')->with('motorcycle_buyback_search', [
            'engine_number' => $engineNumber,
            'chassis_number' => $chassisNumber,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $request->session()->keep('motorcycle_buyback_search');
        $user = $request->user();
        $locationRule = Rule::exists('locations', 'id')->where('is_active', true);
        if ($user->isBranchAdmin()) {
            $locationRule->where('branch_id', $user->branch_id);
        }

        $validated = $request->validate([
            'engine_number' => ['required', 'string', 'max:255'],
            'chassis_number' => ['required', 'string', 'max:255'],
            'acquired_at' => ['required', 'date', 'before_or_equal:today'],
            'purchase_cost' => ['required', 'numeric', 'min:0'],
            'current_location_id' => ['required', 'integer', $locationRule],
            'seller_name' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);
        $engineNumber = trim($validated['engine_number']);
        $chassisNumber = trim($validated['chassis_number']);

        $motorcycle = DB::transaction(function () use ($validated, $engineNumber, $chassisNumber, $request): Motorcycle {
            $motorcycles = Motorcycle::query()
                ->where(function (Builder $query) use ($engineNumber, $chassisNumber): void {
                    $query->whereRaw('LOWER(engine_number) = ?', [mb_strtolower($engineNumber)])
                        ->orWhereRaw('LOWER(chassis_number) = ?', [mb_strtolower($chassisNumber)]);
                })
                ->when(
                    $request->user()->isBranchAdmin(),
                    fn (Builder $query) => $this->scopeToBranch($query, $request->user()->branch_id),
                )
                ->lockForUpdate()
                ->get();

            $engineMatch = $motorcycles->first(
                fn (Motorcycle $motorcycle): bool => mb_strtolower($motorcycle->engine_number) === mb_strtolower($engineNumber),
            );
            $chassisMatch = $motorcycles->first(
                fn (Motorcycle $motorcycle): bool => mb_strtolower($motorcycle->chassis_number) === mb_strtolower($chassisNumber),
            );

            if (! $engineMatch || ! $chassisMatch || ! $engineMatch->is($chassisMatch)) {
                throw ValidationException::withMessages([
                    'engine_number' => 'Nomor mesin dan nomor rangka tidak cocok dengan satu unit motor di cabang Anda.',
                ]);
            }

            if ($engineMatch->stock_status !== 'sold') {
                throw ValidationException::withMessages([
                    'engine_number' => 'Motor ini masih berstatus aktif di inventori dan tidak dapat diproses sebagai motor masuk kembali.',
                ]);
            }

            $location = Location::query()
                ->whereKey($validated['current_location_id'])
                ->where('is_active', true)
                ->when(
                    $request->user()->isBranchAdmin(),
                    fn (Builder $query) => $query->where('branch_id', $request->user()->branch_id),
                )
                ->firstOrFail();

            $engineMatch->update([
                'arrival_date' => $validated['acquired_at'],
                'purchase_cost' => $validated['purchase_cost'],
                'condition' => 'used',
                'current_location_id' => $location->id,
                'stock_status' => 'available',
                'selling_price' => null,
            ]);

            $acquisition = MotorcycleAcquisition::create([
                'motorcycle_id' => $engineMatch->id,
                'acquisition_type' => 'buyback',
                'acquired_at' => $validated['acquired_at'],
                'purchase_cost' => $validated['purchase_cost'],
                'condition' => 'used',
                'location_id' => $location->id,
                'seller_name' => $validated['seller_name'] ?? null,
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            $movementNotes = $validated['notes']
                ?? ($validated['seller_name']
                    ? 'Motor masuk kembali dari '.$validated['seller_name'].'.'
                    : 'Motor masuk kembali ke inventori.');

            StockMovement::create([
                'motorcycle_id' => $engineMatch->id,
                'movement_type' => 'buyback',
                'reference_type' => MotorcycleAcquisition::class,
                'reference_id' => $acquisition->id,
                'to_location_id' => $location->id,
                'movement_date' => $validated['acquired_at'],
                'notes' => $movementNotes,
                'created_by' => $request->user()->id,
            ]);

            return $engineMatch;
        }, attempts: 3);

        return redirect()->route('motorcycles.show', $motorcycle)
            ->with('success', 'Motor berhasil dicatat masuk kembali. Riwayat penjualan sebelumnya tetap tersimpan.');
    }

    private function findByIdentifier(string $column, string $value, Request $request): ?Motorcycle
    {
        return Motorcycle::query()
            ->whereRaw('LOWER('.$column.') = ?', [mb_strtolower($value)])
            ->when(
                $request->user()->isBranchAdmin(),
                fn (Builder $query) => $this->scopeToBranch($query, $request->user()->branch_id),
            )
            ->first();
    }

    /**
     * @param  array{engine_number: string, chassis_number: string}  $search
     * @return array<string, mixed>
     */
    private function lookupData(Request $request, array $search): array
    {
        $engineMatch = $this->findByIdentifier('engine_number', $search['engine_number'], $request);
        $chassisMatch = $this->findByIdentifier('chassis_number', $search['chassis_number'], $request);
        $motorcycle = null;
        $matchStatus = 'not_found';

        if ($engineMatch && $chassisMatch && $engineMatch->is($chassisMatch)) {
            $motorcycle = $engineMatch;
            $matchStatus = $motorcycle->stock_status === 'sold' ? 'sold' : 'active';
        } elseif ($engineMatch || $chassisMatch) {
            $matchStatus = 'conflict';
        }

        return [
            'matchStatus' => $matchStatus,
            'motorcycle' => $motorcycle,
            'salesOrders' => $motorcycle
                ? $motorcycle->salesOrders()
                    ->where('status', 'delivered')
                    ->with(['branch', 'customer'])
                    ->latest('id')
                    ->get()
                : collect(),
            'acquisitions' => $motorcycle
                ? $motorcycle->acquisitions()->with('location.branch')->get()
                : collect(),
            'search' => $search,
        ];
    }

    private function scopeToBranch(Builder $query, int $branchId): Builder
    {
        return $query->where(function (Builder $branchQuery) use ($branchId): void {
            $branchQuery
                ->whereHas('acquisitions.location', fn (Builder $locationQuery) => $locationQuery->where('branch_id', $branchId))
                ->orWhereHas('salesOrders', fn (Builder $salesOrderQuery) => $salesOrderQuery
                    ->where('branch_id', $branchId)
                    ->where('status', 'delivered'));
        });
    }
}
