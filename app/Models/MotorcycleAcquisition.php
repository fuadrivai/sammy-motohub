<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MotorcycleAcquisition extends Model
{
    protected $fillable = [
        'motorcycle_id',
        'acquisition_type',
        'acquired_at',
        'purchase_cost',
        'condition',
        'location_id',
        'seller_name',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'acquired_at' => 'date',
            'purchase_cost' => 'decimal:2',
        ];
    }

    public function motorcycle(): BelongsTo
    {
        return $this->belongsTo(Motorcycle::class);
    }

    public function location(): BelongsTo
    {
        return $this->belongsTo(Location::class);
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
