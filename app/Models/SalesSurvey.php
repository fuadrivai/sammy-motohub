<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SalesSurvey extends Model
{
    protected $fillable = [
        'sales_order_id',
        'status',
        'scheduled_date',
        'address',
        'result',
        'created_by_id',
    ];

    protected function casts(): array
    {
        return ['scheduled_date' => 'date'];
    }

    public function salesOrder(): BelongsTo
    {
        return $this->belongsTo(SalesOrder::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }
}
