<?php

namespace App\Services\implement;

use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\Motorcycle;
use App\Models\MotorcycleAcquisition;
use App\Models\PurchaseOrder;
use App\Models\StockMovement;
use App\Services\PurchasingService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class PurchasingImplement implements PurchasingService
{
    public function createPurchaseOrder(array $data, array $items, int $createdBy): PurchaseOrder
    {
        if (count($items) === 0) {
            throw new InvalidArgumentException('Minimal satu item PO.');
        }

        return DB::transaction(function () use ($data, $items, $createdBy) {
            $subtotal = collect($items)->sum(fn ($item) => (float) $item['quantity'] * (float) $item['unit_price']);
            $tax = (float) ($data['tax'] ?? 0);
            $purchaseOrder = PurchaseOrder::create([
                'po_number' => 'PO-'.now()->format('Ymd-His').'-'.random_int(100, 999),
                'supplier_id' => $data['supplier_id'],
                'branch_id' => $data['branch_id'] ?? null,
                'order_date' => $data['order_date'],
                'expected_date' => $data['expected_date'] ?? null,
                'status' => 'draft',
                'subtotal' => $subtotal,
                'tax' => $tax,
                'total' => $subtotal + $tax,
                'notes' => $data['notes'] ?? null,
                'created_by' => $createdBy,
            ]);

            foreach ($items as $item) {
                $purchaseOrder->items()->create([
                    'motorcycle_model_id' => $item['motorcycle_model_id'],
                    'motorcycle_variant_id' => $item['motorcycle_variant_id'] ?: null,
                    'description' => $item['description'] ?? null,
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'subtotal' => (float) $item['quantity'] * (float) $item['unit_price'],
                ]);
            }

            return $purchaseOrder->load(['supplier', 'branch', 'items.motorcycleModel', 'items.motorcycleVariant']);
        });
    }

    public function createGoodsReceipt(PurchaseOrder $purchaseOrder, array $data, array $units, int $receivedBy): GoodsReceipt
    {
        if (count($units) === 0) {
            throw new InvalidArgumentException('Minimal satu unit penerimaan.');
        }

        return DB::transaction(function () use ($purchaseOrder, $data, $units, $receivedBy) {
            $receipt = GoodsReceipt::create([
                'receipt_number' => 'GR-'.now()->format('Ymd-His').'-'.random_int(100, 999),
                'purchase_order_id' => $purchaseOrder->id,
                'location_id' => $data['location_id'],
                'receipt_date' => $data['receipt_date'],
                'status' => 'draft',
                'received_by' => $receivedBy,
            ]);

            foreach ($units as $unit) {
                GoodsReceiptItem::create([
                    'goods_receipt_id' => $receipt->id,
                    'purchase_order_item_id' => $unit['purchase_order_item_id'],
                    'stock_code' => $unit['stock_code'],
                    'engine_number' => $unit['engine_number'],
                    'chassis_number' => $unit['chassis_number'],
                ]);
            }

            return $receipt->load(['purchaseOrder.items', 'location', 'items']);
        });
    }

    public function postGoodsReceipt(GoodsReceipt $receipt): GoodsReceipt
    {
        if ($receipt->status !== 'draft') {
            throw new InvalidArgumentException('Goods Receipt hanya dapat diposting dari draft.');
        }

        return DB::transaction(function () use ($receipt) {
            foreach ($receipt->items as $receiptItem) {
                $poItem = $receiptItem->purchaseOrderItem;
                $motorcycle = Motorcycle::create([
                    'stock_code' => $receiptItem->stock_code,
                    'motorcycle_model_id' => $poItem->motorcycle_model_id,
                    'motorcycle_variant_id' => $poItem->motorcycle_variant_id,
                    'engine_number' => $receiptItem->engine_number,
                    'chassis_number' => $receiptItem->chassis_number,
                    'production_year' => now()->year,
                    'condition' => 'new',
                    'current_location_id' => $receipt->location_id,
                    'stock_status' => 'available',
                    'purchase_cost' => $poItem->unit_price,
                    'arrival_date' => $receipt->receipt_date,
                ]);

                $receiptItem->update(['motorcycle_id' => $motorcycle->id]);
                MotorcycleAcquisition::create([
                    'motorcycle_id' => $motorcycle->id,
                    'acquisition_type' => 'purchase',
                    'acquired_at' => $receipt->receipt_date,
                    'purchase_cost' => $poItem->unit_price,
                    'condition' => 'new',
                    'location_id' => $receipt->location_id,
                    'notes' => 'Penerimaan barang '.$receipt->receipt_number.'.',
                    'created_by' => $receipt->received_by,
                ]);
                StockMovement::create([
                    'motorcycle_id' => $motorcycle->id,
                    'movement_type' => 'purchase_receipt',
                    'reference_type' => GoodsReceipt::class,
                    'reference_id' => $receipt->id,
                    'to_location_id' => $receipt->location_id,
                    'movement_date' => $receipt->receipt_date,
                    'created_by' => $receipt->received_by,
                ]);
            }

            $receipt->update(['status' => 'posted']);
            $receipt->purchaseOrder->update(['status' => 'received']);

            return $receipt->fresh(['purchaseOrder', 'location', 'items.motorcycle']);
        });
    }
}
