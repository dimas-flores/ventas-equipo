<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class InventoryMovement extends Model
{
    protected $fillable = [
        'product_id',
        'inventory_count_id',
        'user_id',
        'type',
        'quantity_change',
        'unit_cost',
        'total_cost',
        'stock_before',
        'stock_after',
        'reason',
        'reference',
    ];

    protected $casts = [
        'unit_cost' => 'decimal:2',
        'total_cost' => 'decimal:2',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function inventoryCount()
    {
        return $this->belongsTo(InventoryCount::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
