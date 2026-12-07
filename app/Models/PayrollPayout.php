<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PayrollPayout extends Model
{
    use HasFactory;

    protected $fillable = [
        'collector_id',
        'period_month',
        'total_transactions',
        'total_commission',
        'allowance_amount',
        'bonus_or_deduction',
        'net_payout',
        'status',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'total_commission' => 'decimal:2',
            'allowance_amount' => 'decimal:2',
            'bonus_or_deduction' => 'decimal:2',
            'net_payout' => 'decimal:2',
            'paid_at' => 'datetime',
        ];
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return $this->status === 'paid' ? 'Sudah Dicairkan' : 'Draft';
    }

    public function getStatusColorAttribute(): string
    {
        return $this->status === 'paid' ? 'emerald' : 'orange';
    }
}
