<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class CashBox extends Model
{
    public const MAIN_BRANCH_KEY = 'principal';

    protected $table = 'cash_boxes';

    protected $fillable = [
        'user_id',
        'opening_date',
        'closing_date',
        'opening_balance',
        'total_entries',
        'total_exits',
        'closing_balance',
        'status',
        'observations',
        'active_branch_key',
    ];

    protected $casts = [
        'opening_date' => 'datetime',
        'closing_date' => 'datetime',
        'opening_balance' => 'decimal:2',
        'total_entries' => 'decimal:2',
        'total_exits' => 'decimal:2',
        'closing_balance' => 'decimal:2',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function movements()
    {
        return $this->hasMany(CashBoxMovement::class);
    }

    public function calculateClosingBalance()
    {
        return $this->opening_balance + $this->total_entries - $this->total_exits;
    }

    public static function currentOpenQuery(): Builder
    {
        return static::query()
            ->where('active_branch_key', self::MAIN_BRANCH_KEY)
            ->where('status', 'open');
    }

    public static function currentOpen(): ?self
    {
        return static::currentOpenQuery()->latest('opening_date')->first();
    }

    public static function hasCurrentOpen(): bool
    {
        return static::currentOpenQuery()->exists();
    }

    protected static function booted(): void
    {
        static::saving(function (CashBox $cashBox): void {
            if ($cashBox->status === 'open' && blank($cashBox->active_branch_key)) {
                $cashBox->active_branch_key = self::MAIN_BRANCH_KEY;
            }

            if ($cashBox->status !== 'open') {
                $cashBox->active_branch_key = null;
            }
        });
    }
}
