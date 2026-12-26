<?php

namespace App\Services\implement;

use App\Models\Motorcycle;
use App\Models\StockMovement;
use App\Models\StockTransfer;
use App\Services\StockTransferService;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class StockTransferImplement implements StockTransferService
{
    public function paginate(?int $branchId = null): LengthAwarePaginator
    {
        return StockTransfer::with(['fromLocation.branch', 'toLocation.branch', 'items.motorcycle'])
            ->when($branchId !== null, fn ($query) => $query
                ->whereHas('fromLocation', fn ($locationQuery) => $locationQuery->where('branch_id', $branchId))
                ->whereHas('toLocation', fn ($locationQuery) => $locationQuery->where('branch_id', $branchId)))
            ->latest()
            ->paginate(20);
    }

    public function create(array $data, array $motorcycleIds, int $createdBy): StockTransfer
    {
        if ($data['from_location_id'] === $data['to_location_id']) {
            throw new InvalidArgumentException('Lokasi asal dan tujuan harus berbeda.');
        }

        $motorcycles = Motorcycle::whereIn('id', array_unique($motorcycleIds))
            ->where('current_location_id', $data['from_location_id'])
            ->where('stock_status', 'available')
            ->get();

        if ($motorcycles->count() !== count(array_unique($motorcycleIds))) {
            throw new InvalidArgumentException('Unit harus tersedia dan berada di lokasi asal.');
        }

        return DB::transaction(function () use ($data, $motorcycleIds, $createdBy) {
            $transfer = StockTransfer::create([
                ...$data,
                'transfer_number' => 'ST-'.now()->format('Ymd-His').'-'.random_int(100, 999),
                'status' => 'draft',
                'created_by' => $createdBy,
            ]);

            $transfer->items()->createMany(
                collect(array_unique($motorcycleIds))->map(fn ($id) => ['motorcycle_id' => $id])->all(),
            );

            return $transfer->load(['fromLocation', 'toLocation', 'items.motorcycle']);
        });
    }

    public function dispatch(StockTransfer $transfer): StockTransfer
    {
        if ($transfer->status !== 'draft') {
            throw new InvalidArgumentException('Transfer hanya dapat dikirim dari status draft.');
        }

        return DB::transaction(function () use ($transfer) {
            foreach ($transfer->items as $item) {
                $motorcycle = $item->motorcycle;
                $motorcycle->update(['stock_status' => 'transit']);
                StockMovement::create([
                    'motorcycle_id' => $motorcycle->id,
                    'movement_type' => 'transfer_out',
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $transfer->id,
                    'from_location_id' => $transfer->from_location_id,
                    'to_location_id' => $transfer->to_location_id,
                    'movement_date' => now(),
                    'created_by' => $transfer->created_by,
                ]);
            }

            $transfer->update(['status' => 'in_transit', 'dispatched_at' => now()]);

            return $transfer->fresh(['fromLocation', 'toLocation', 'items.motorcycle']);
        });
    }

    public function receive(StockTransfer $transfer, int $receivedBy): StockTransfer
    {
        if ($transfer->status !== 'in_transit') {
            throw new InvalidArgumentException('Transfer hanya dapat diterima saat in_transit.');
        }

        return DB::transaction(function () use ($transfer, $receivedBy) {
            foreach ($transfer->items as $item) {
                $motorcycle = $item->motorcycle;
                $motorcycle->update([
                    'current_location_id' => $transfer->to_location_id,
                    'stock_status' => 'available',
                ]);
                StockMovement::create([
                    'motorcycle_id' => $motorcycle->id,
                    'movement_type' => 'transfer_in',
                    'reference_type' => StockTransfer::class,
                    'reference_id' => $transfer->id,
                    'from_location_id' => $transfer->from_location_id,
                    'to_location_id' => $transfer->to_location_id,
                    'movement_date' => now(),
                    'created_by' => $receivedBy,
                ]);
            }

            $transfer->update(['status' => 'received', 'received_at' => now(), 'received_by' => $receivedBy]);

            return $transfer->fresh(['fromLocation', 'toLocation', 'items.motorcycle']);
        });
    }

    public function cancel(StockTransfer $transfer): StockTransfer
    {
        if ($transfer->status !== 'draft') {
            throw new InvalidArgumentException('Transfer hanya dapat dibatalkan saat draft.');
        }

        $transfer->update(['status' => 'cancelled']);

        return $transfer;
    }
}
