<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CollectorDeposit extends Model
{
    use HasFactory;

    protected $fillable = [
        'deposit_code',
        'collector_id',
        'verified_by',
        'total_cash_amount',
        'status',
        'notes',
        'deposited_at',
        'verified_at',
    ];

    protected function casts(): array
    {
        return [
            'total_cash_amount' => 'decimal:2',
            'deposited_at' => 'datetime',
            'verified_at' => 'datetime',
        ];
    }

    public function collector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'collector_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'deposit_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'Menunggu Verifikasi',
            'verified' => 'Terverifikasi',
            'rejected' => 'Ditolak',
            default => $this->status,
        };
    }

    public function getStatusColorAttribute(): string
    {
        return match ($this->status) {
            'pending' => 'orange',
            'verified' => 'emerald',
            'rejected' => 'red',
            default => 'slate',
        };
    }
}
