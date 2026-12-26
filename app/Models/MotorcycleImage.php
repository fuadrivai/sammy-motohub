<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MotorcycleImage extends Model
{
    protected $fillable = ['motorcycle_id', 'disk', 'path', 'is_primary', 'sort_order'];

    protected function casts(): array
    {
        return [
            'is_primary' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function motorcycle()
    {
        return $this->belongsTo(Motorcycle::class);
    }
}
