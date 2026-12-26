<?php

namespace App\Services;

use App\Models\StockTransfer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface StockTransferService
{
    public function paginate(): LengthAwarePaginator;

    public function create(array $data, array $motorcycleIds, int $createdBy): StockTransfer;

    public function dispatch(StockTransfer $transfer): StockTransfer;

    public function receive(StockTransfer $transfer, int $receivedBy): StockTransfer;

    public function cancel(StockTransfer $transfer): StockTransfer;
}
