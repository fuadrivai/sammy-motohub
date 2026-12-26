<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Brand extends Model
{
    protected $fillable = ['code', 'name'];

    public function motorcycleModels()
    {
        return $this->hasMany(MotorcycleModel::class);
    }
}
