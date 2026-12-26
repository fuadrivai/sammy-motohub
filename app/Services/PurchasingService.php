<?php

namespace App\Services;

use App\Models\GoodsReceipt;
use App\Models\PurchaseOrder;

interface PurchasingService
{
    public function createPurchaseOrder(array $data, array $items, int $createdBy): PurchaseOrder;

    public function createGoodsReceipt(PurchaseOrder $purchaseOrder, array $data, array $units, int $receivedBy): GoodsReceipt;

    public function postGoodsReceipt(GoodsReceipt $receipt): GoodsReceipt;
}
