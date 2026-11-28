<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    protected $table = 'sales';

    protected $fillable = [
        'user_id',
        'customer_id',
        'document_series',
        'document_number',
        'sale_date',
        'total',
        'tax',
        'currency',
        'payment_method',
        'cash_received',
        'change_amount',
        'status',
        'cancellation_requested_at',
        'cancellation_requested_by',
        'cancelled_at',
        'cancelled_by',
        'cancellation_reason',
    ];

    protected $casts = [
        'sale_date' => 'date',
        'total' => 'decimal:2',
        'tax' => 'decimal:2',
        'cash_received' => 'decimal:2',
        'change_amount' => 'decimal:2',
        'document_number' => 'integer',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
        'cancellation_requested_at' => 'datetime',
        'cancelled_at' => 'datetime',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function details()
    {
        return $this->hasMany(SaleDetail::class);
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function cancellationRequestedBy()
    {
        return $this->belongsTo(User::class, 'cancellation_requested_by');
    }

    public function getHasPendingCancellationAttribute(): bool
    {
        return $this->status === 'completed' && $this->cancellation_requested_at !== null;
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->status === 'cancelled') {
            return 'Anulada';
        }

        return $this->has_pending_cancellation ? 'Anulación pendiente' : 'Completada';
    }

    public function getFormattedDocumentNumberAttribute(): string
    {
        $series = $this->document_series ?: 'B001';
        $number = $this->document_number ?: $this->id;

        return sprintf('%s-%08d', $series, $number);
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'yape' => 'Yape',
            'plin' => 'Plin',
            default => 'Efectivo',
        };
    }
}
