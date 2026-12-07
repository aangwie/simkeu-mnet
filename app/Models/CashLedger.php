<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CashLedger extends Model
{
    use HasFactory;

    protected $table = 'cash_ledger';

    protected $fillable = [
        'transaction_date',
        'type',
        'category',
        'reference_id',
        'reference_type',
        'amount',
        'description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'transaction_date' => 'datetime',
            'amount' => 'decimal:2',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function scopeDebit($query)
    {
        return $query->where('type', 'debit');
    }

    public function scopeCredit($query)
    {
        return $query->where('type', 'credit');
    }

    public function scopeBetweenDates($query, ?string $from, ?string $to)
    {
        if ($from) {
            $query->where('transaction_date', '>=', $from.' 00:00:00');
        }

        if ($to) {
            $query->where('transaction_date', '<=', $to.' 23:59:59');
        }

        return $query;
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->type === 'debit' ? 'Kas Masuk' : 'Kas Keluar';
    }
}
