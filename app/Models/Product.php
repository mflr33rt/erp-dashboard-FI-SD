<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Product extends Model
{
    protected $fillable = [
        'branch_id',
        'sku',
        'serial_barcode',
        'name',
        'category',
        'karat',
        'weight_gram',
        'stock_qty',
        'price',
    ];

    protected function casts(): array
    {
        return [
            'weight_gram' => 'decimal:2',
            'price' => 'decimal:2',
            'stock_qty' => 'integer',
        ];
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function salesOrderItems(): HasMany
    {
        return $this->hasMany(SalesOrderItem::class);
    }
}
