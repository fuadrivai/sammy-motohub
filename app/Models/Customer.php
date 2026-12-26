<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['code', 'name', 'phone', 'email', 'address', 'identity_number', 'source'];

    public function salesOrders()
    {
        return $this->hasMany(SalesOrder::class);
    }
}
