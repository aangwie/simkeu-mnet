<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $fillable = [
        'invoice_id',
        'collected_by',
        'payment_method',
        'amount_paid',
        'commission_earned',
        'deposit_id',
        'proof_image',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount_paid' => 'decimal:2',
            'commission_earned' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collected_by');
    }

    public function deposit(): BelongsTo
    {
        return $this->belongsTo(CollectorDeposit::class, 'deposit_id');
    }

    public function scopeForPeriod($query, ?string $periodMonth)
    {
        if (! $periodMonth) {
            return $query;
        }

        return $query->whereBetween('paid_at', [
            $periodMonth.'-01 00:00:00',
            date('Y-m-t 23:59:59', strtotime($periodMonth.'-01')),
        ]);
    }

    public function getMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'cash_collector' => 'Tunai via Petugas',
            'transfer_admin' => 'Transfer ke Admin',
            'cash_admin' => 'Tunai ke Admin',
            default => $this->payment_method,
        };
    }

    public function getMethodColorAttribute(): string
    {
        return match ($this->payment_method) {
            'cash_collector' => 'orange',
            'transfer_admin' => 'emerald',
            'cash_admin' => 'red',
            default => 'slate',
        };
    }

    public function getIsCashInHandAttribute(): bool
    {
        return $this->payment_method === 'cash_collector'
            && ($this->deposit === null || $this->deposit->status === 'rejected');
    }
}
