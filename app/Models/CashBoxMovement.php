<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CashBoxMovement extends Model
{
    protected $table = 'cash_box_movements';

    protected $fillable = [
        'cash_box_id',
        'user_id',
        'type',
        'status',
        'amount',
        'concept',
        'description',
        'sale_id',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function cashBox()
    {
        return $this->belongsTo(CashBox::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }
}
