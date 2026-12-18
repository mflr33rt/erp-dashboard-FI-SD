<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SalesOrder extends Model
{
    public const STATUS_QUOTATION = 'quotation';
    public const STATUS_SALES_ORDER = 'sales_order';
    public const STATUS_DELIVERED = 'delivered';
    public const STATUS_INVOICED = 'invoiced';

    protected $fillable = [
        'so_number',
        'branch_id',
        'customer_id',
        'order_date',
        'status',
        'total_weight_gram',
        'subtotal',
        'tax_amount',
        'total_amount',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'order_date' => 'date',
            'total_weight_gram' => 'decimal:2',
            'subtotal' => 'decimal:2',
            'tax_amount' => 'decimal:2',
            'total_amount' => 'decimal:2',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }

    public function delivery(): HasOne
    {
        return $this->hasOne(Delivery::class);
    }

    public function invoice(): HasOne
    {
        return $this->hasOne(Invoice::class);
    }

    public function statusLabel(): string
    {
        return match ($this->status) {
            self::STATUS_QUOTATION => 'Quotation',
            self::STATUS_SALES_ORDER => 'Sales Order',
            self::STATUS_DELIVERED => 'Delivered',
            self::STATUS_INVOICED => 'Invoiced',
            default => ucfirst($this->status),
        };
    }
}
