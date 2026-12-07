<?php

namespace App\Services;

use App\Models\PayrollPayout;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollService
{
    public function __construct(private readonly LedgerService $ledger) {}

    /**
     * Susun / perbarui rekap honor petugas untuk satu periode.
     * Rumus: (jumlah nota tunai x komisi) + tunjangan tetap + bonus/denda.
     */
    public function build(User $collector, string $periodMonth, float $bonusOrDeduction = 0): PayrollPayout
    {
        $payments = $collector->payments()
            ->where('payment_method', 'cash_collector')
            ->forPeriod($periodMonth)
            ->get();

        $totalCommission = (float) $payments->sum('commission_earned');
        $allowance = (float) $collector->fixed_allowance;

        $payroll = PayrollPayout::query()->firstOrNew([
            'collector_id' => $collector->id,
            'period_month' => $periodMonth,
        ]);

        if ($payroll->exists && $payroll->status === 'paid') {
            throw ValidationException::withMessages([
                'period_month' => 'Honor periode ini sudah dicairkan dan tidak dapat dihitung ulang.',
            ]);
        }

        $payroll->fill([
            'total_transactions' => $payments->count(),
            'total_commission' => $totalCommission,
            'allowance_amount' => $allowance,
            'bonus_or_deduction' => $bonusOrDeduction,
            'net_payout' => round($totalCommission + $allowance + $bonusOrDeduction, 2),
            'status' => 'draft',
        ])->save();

        return $payroll->fresh(['collector']);
    }

    /**
     * Cairkan honor: catat pengeluaran kas utama.
     */
    public function pay(PayrollPayout $payroll, User $admin): PayrollPayout
    {
        if ($payroll->status === 'paid') {
            throw ValidationException::withMessages([
                'payroll' => 'Honor ini sudah dicairkan.',
            ]);
        }

        return DB::transaction(function () use ($payroll, $admin) {
            $payroll->forceFill([
                'status' => 'paid',
                'paid_at' => now(),
            ])->save();

            $this->ledger->record(
                type: 'credit',
                category: 'Honor Petugas',
                amount: (float) $payroll->net_payout,
                description: 'Pencairan honor '.$payroll->collector->name.' periode '.periode_id($payroll->period_month.'-01'),
                referenceId: $payroll->id,
                referenceType: PayrollPayout::class,
                createdBy: $admin->id,
                date: now(),
            );

            return $payroll->fresh(['collector']);
        });
    }
}
