<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_PETUGAS = 'petugas';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'commission_type',
        'commission_value',
        'fixed_allowance',
        'allowance_notes',
        'can_claim_expense',
        'is_active',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'commission_value' => 'decimal:2',
            'fixed_allowance' => 'decimal:2',
            'can_claim_expense' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Relations */
    /* ------------------------------------------------------------------ */

    public function customers(): HasMany
    {
        return $this->hasMany(Customer::class, 'assigned_collector_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class, 'collected_by');
    }

    public function deposits(): HasMany
    {
        return $this->hasMany(CollectorDeposit::class, 'collector_id');
    }

    public function payrolls(): HasMany
    {
        return $this->hasMany(PayrollPayout::class, 'collector_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'requested_by');
    }

    /* ------------------------------------------------------------------ */
    /* Scopes & helpers */
    /* ------------------------------------------------------------------ */

    public function scopeCollectors($query)
    {
        return $query->where('role', self::ROLE_PETUGAS);
    }

    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    public function isPetugas(): bool
    {
        return $this->role === self::ROLE_PETUGAS;
    }

    public function getRoleLabelAttribute(): string
    {
        return $this->isAdmin() ? 'Admin / Bendahara' : 'Petugas Kolektor';
    }

    public function getInitialsAttribute(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->name)) ?: [];
        $initials = '';

        foreach (array_slice($words, 0, 2) as $word) {
            $initials .= mb_strtoupper(mb_substr($word, 0, 1));
        }

        return $initials !== '' ? $initials : 'U';
    }

    /**
     * Hitung komisi untuk satu nota berdasarkan konfigurasi user.
     */
    public function commissionFor(float $amount): float
    {
        if ($this->commission_type === 'fixed') {
            return round((float) $this->commission_value, 2);
        }

        if ($this->commission_type === 'percentage') {
            return round($amount * ((float) $this->commission_value / 100), 2);
        }

        return 0.0;
    }

    /**
     * Uang tunai yang masih dipegang petugas (belum disetor / setoran ditolak).
     */
    public function cashInHand(): float
    {
        return (float) $this->payments()
            ->where('payment_method', 'cash_collector')
            ->where(function ($query) {
                $query->whereNull('deposit_id')
                    ->orWhereHas('deposit', fn ($q) => $q->where('status', 'rejected'));
            })
            ->sum('amount_paid');
    }

    /**
     * Uang tunai yang sudah diajukan setor namun belum diverifikasi admin.
     */
    public function pendingDepositAmount(): float
    {
        return (float) $this->deposits()
            ->where('status', 'pending')
            ->sum('total_cash_amount');
    }

    public function totalCollectedCash(?string $periodMonth = null): float
    {
        $query = $this->payments()->where('payment_method', 'cash_collector');

        if ($periodMonth) {
            $query->whereBetween('paid_at', [
                $periodMonth.'-01 00:00:00',
                date('Y-m-t 23:59:59', strtotime($periodMonth.'-01')),
            ]);
        }

        return (float) $query->sum('amount_paid');
    }
}
