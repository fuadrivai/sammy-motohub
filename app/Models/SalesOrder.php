<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SalesOrder extends Model
{
    protected $fillable = [
        'so_number', 'customer_id', 'branch_id', 'motorcycle_id', 'sales_person_id', 'sales_lead_id', 'created_by_id',
        'source', 'payment_method', 'selling_price', 'discount', 'down_payment', 'total', 'status', 'sale_date', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'selling_price' => 'decimal:2',
            'discount' => 'decimal:2',
            'down_payment' => 'decimal:2',
            'total' => 'decimal:2',
            'sale_date' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function motorcycle(): BelongsTo
    {
        return $this->belongsTo(Motorcycle::class);
    }

    public function salesPerson(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sales_person_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_id');
    }

    public function salesLead(): BelongsTo
    {
        return $this->belongsTo(SalesLead::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(SalesOrderDocument::class);
    }

    public function surveys(): HasMany
    {
        return $this->hasMany(SalesSurvey::class)->latest();
    }

    public function creditApplications(): HasMany
    {
        return $this->hasMany(CreditApplication::class)->latest();
    }

    public function creditApplication(): HasOne
    {
        return $this->hasOne(CreditApplication::class)->latestOfMany();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SalesPayment::class)->latest('payment_date');
    }

    public function deliveries(): HasMany
    {
        return $this->hasMany(SalesDelivery::class)->latest();
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(SalesDelivery::class)->latestOfMany();
    }
}
