<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PurchaseOrderItem extends Model
{
    protected $fillable = ['purchase_order_id', 'motorcycle_model_id', 'motorcycle_variant_id', 'description', 'quantity', 'unit_price', 'subtotal'];

    public function purchaseOrder()
    {
        return $this->belongsTo(PurchaseOrder::class);
    }

    public function motorcycleModel()
    {
        return $this->belongsTo(MotorcycleModel::class);
    }

    public function motorcycleVariant()
    {
        return $this->belongsTo(MotorcycleVariant::class);
    }
}
