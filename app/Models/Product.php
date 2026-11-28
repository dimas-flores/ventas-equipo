<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'code',
        'name',
        'description',
        'purchase_price',
        'sale_price',
        'stock',
        'min_stock',
    ];

    protected $casts = [
        'purchase_price' => 'decimal:2',
        'sale_price' => 'decimal:2',
        'stock' => 'integer',
        'min_stock' => 'integer',
    ];

    public static function categories()
    {
        return [
            '10A' => 'Bebidas',
            '20B' => 'Galletas',
            '30C' => 'Lacteos',
            '40D' => 'Limpieza',
            '50E' => 'Medicamentos',
        ];
    }

    public function getCategoryNameAttribute()
    {
        $prefix = substr($this->code, 0, 3);
        $categories = self::categories();

        return $categories[$prefix] ?? 'Sin Categoria';
    }

    public function batches()
    {
        return $this->hasMany(ProductBatch::class);
    }

    public function inventoryMovements()
    {
        return $this->hasMany(InventoryMovement::class);
    }
}
