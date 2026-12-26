<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'motorcycle_id',
        'movement_type',
        'reference_type',
        'reference_id',
        'from_location_id',
        'to_location_id',
        'movement_date',
        'notes',
        'created_by',
    ];

    protected function casts(): array
    {
        return ['movement_date' => 'datetime'];
    }

    public function motorcycle()
    {
        return $this->belongsTo(Motorcycle::class);
    }

    public function fromLocation()
    {
        return $this->belongsTo(Location::class, 'from_location_id');
    }

    public function toLocation()
    {
        return $this->belongsTo(Location::class, 'to_location_id');
    }
}
