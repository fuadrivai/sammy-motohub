<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MotorcycleVariant extends Model
{
    protected $fillable = ['motorcycle_model_id', 'code', 'name', 'engine_capacity', 'is_active'];

    protected function casts(): array
    {
        return [
            'engine_capacity' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function motorcycleModel()
    {
        return $this->belongsTo(MotorcycleModel::class);
    }
}
