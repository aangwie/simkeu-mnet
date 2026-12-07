<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Invoice extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_number',
        'customer_id',
        'billing_period',
        'amount',
        'status',
        'due_date',
    ];

    protected function casts(): array
    {
        return [
            'billing_period' => 'date',
            'due_date' => 'date',
            'amount' => 'decimal:2',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function scopeForPeriod($query, ?string $periodMonth)
    {
        if (! $periodMonth) {
            return $query;
        }

        return $query->whereBetween('billing_period', [
            $periodMonth.'-01',
            date('Y-m-t', strtotime($periodMonth.'-01')),
        ]);
    }

    public function scopeUnpaid($query)
    {
        return $query->whereIn('status', ['unpaid', 'partial']);
    }

    public function getPaidAmountAttribute(): float
    {
        return (float) $this->payments->sum('amount_paid');
    }

    public function getRemainingAmountAttribute(): float
    {
        return max(0, (float) $this->amount - $this->paid_amount);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'Lunas',
            'partial' => 'Sebagian',
            default => 'Belum Bayar',
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'emerald',
            'partial' => 'orange',
            default => 'red',
        };
    }

    public function getPeriodLabelAttribute(): string
    {
        return periode_id($this->billing_period);
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->status !== 'paid' && $this->due_date?->isPast();
    }
}
