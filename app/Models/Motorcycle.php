<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Hidden(['stnk_path', 'bpkb_path'])]
class Motorcycle extends Model
{
    protected $fillable = [
        'stock_code',
        'motorcycle_model_id',
        'motorcycle_variant_id',
        'motorcycle_color_id',
        'engine_number',
        'chassis_number',
        'production_year',
        'arrival_date',
        'condition',
        'color',
        'current_location_id',
        'stock_status',
        'purchase_cost',
        'selling_price',
        'notes',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'production_year' => 'integer',
            'arrival_date' => 'date',
            'purchase_cost' => 'decimal:2',
            'selling_price' => 'decimal:2',
        ];
    }

    public function motorcycleModel()
    {
        return $this->belongsTo(MotorcycleModel::class);
    }

    public function motorcycleVariant()
    {
        return $this->belongsTo(MotorcycleVariant::class);
    }

    public function motorcycleColor()
    {
        return $this->belongsTo(MotorcycleColor::class);
    }

    public function location()
    {
        return $this->belongsTo(Location::class, 'current_location_id');
    }

    public function movements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(MotorcycleImage::class)->orderBy('sort_order');
    }

    public function acquisitions(): HasMany
    {
        return $this->hasMany(MotorcycleAcquisition::class)
            ->latest('acquired_at')
            ->latest('id');
    }

    public function salesOrders(): HasMany
    {
        return $this->hasMany(SalesOrder::class);
    }
}
