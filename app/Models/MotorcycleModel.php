<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MotorcycleModel extends Model
{
    protected $fillable = ['brand_id', 'code', 'name'];

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function motorcycles()
    {
        return $this->hasMany(Motorcycle::class);
    }

    public function variants()
    {
        return $this->hasMany(MotorcycleVariant::class);
    }
}
