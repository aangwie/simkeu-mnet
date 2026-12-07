<?php

namespace App\Services;

use App\Models\CollectorDeposit;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DepositService
{
    public function __construct(private readonly LedgerService $ledger) {}

    /**
     * Petugas mengajukan setoran tunai. Transaksi tunai yang dipilih akan
     * dikunci ke setoran ini sehingga tidak bisa diajukan dua kali.
     *
     * @param  array<int, int>  $paymentIds
     */
    public function create(User $collector, array $paymentIds, ?string $notes = null, ?string $depositedAt = null): CollectorDeposit
    {
        return DB::transaction(function () use ($collector, $paymentIds, $notes, $depositedAt) {
            $payments = $collector->payments()
                ->where('payment_method', 'cash_collector')
                ->where(function ($query) {
                    $query->whereNull('deposit_id')
                        ->orWhereHas('deposit', fn ($q) => $q->where('status', 'rejected'));
                })
                ->whereIn('id', $paymentIds)
                ->lockForUpdate()
                ->get();

            if ($payments->isEmpty()) {
                throw ValidationException::withMessages([
                    'payment_ids' => 'Tidak ada transaksi tunai yang bisa disetorkan.',
                ]);
            }

            $deposit = CollectorDeposit::create([
                'deposit_code' => $this->generateCode(),
                'collector_id' => $collector->id,
                'verified_by' => null,
                'total_cash_amount' => (float) $payments->sum('amount_paid'),
                'status' => 'pending',
                'notes' => $notes,
                'deposited_at' => $depositedAt ?: now(),
                'verified_at' => null,
            ]);

            Payment::query()
                ->whereIn('id', $payments->pluck('id'))
                ->update(['deposit_id' => $deposit->id]);

            return $deposit->fresh(['collector']);
        });
    }

    /**
     * Admin memverifikasi setoran: saldo pindah dari kas petugas ke kas utama.
     */
    public function verify(CollectorDeposit $deposit, User $admin): CollectorDeposit
    {
        if ($deposit->status !== 'pending') {
            throw ValidationException::withMessages([
                'deposit' => 'Setoran ini sudah diproses sebelumnya.',
            ]);
        }

        return DB::transaction(function () use ($deposit, $admin) {
            $deposit->forceFill([
                'status' => 'verified',
                'verified_by' => $admin->id,
                'verified_at' => now(),
            ])->save();

            $this->ledger->record(
                type: 'debit',
                category: 'Setoran Petugas',
                amount: (float) $deposit->total_cash_amount,
                description: 'Setoran tunai '.$deposit->deposit_code.' dari '.$deposit->collector->name,
                referenceId: $deposit->id,
                referenceType: CollectorDeposit::class,
                createdBy: $admin->id,
                date: now(),
            );

            return $deposit->fresh(['collector', 'verifier']);
        });
    }

    /**
     * Admin menolak setoran (misal uang fisik tidak sesuai). Transaksi tunai
     * dikembalikan ke kas pegangan petugas.
     */
    public function reject(CollectorDeposit $deposit, User $admin, ?string $reason = null): CollectorDeposit
    {
        if ($deposit->status !== 'pending') {
            throw ValidationException::withMessages([
                'deposit' => 'Setoran ini sudah diproses sebelumnya.',
            ]);
        }

        return DB::transaction(function () use ($deposit, $admin, $reason) {
            Payment::query()
                ->where('deposit_id', $deposit->id)
                ->update(['deposit_id' => null]);

            $notes = trim(($deposit->notes ? $deposit->notes."\n" : '').'Ditolak: '.($reason ?: 'tidak ada keterangan'));

            $deposit->forceFill([
                'status' => 'rejected',
                'verified_by' => $admin->id,
                'verified_at' => now(),
                'notes' => $notes,
            ])->save();

            return $deposit->fresh(['collector', 'verifier']);
        });
    }

    /**
     * Petugas membatalkan pengajuan setoran yang masih pending.
     */
    public function cancel(CollectorDeposit $deposit, User $collector): void
    {
        if ($deposit->status !== 'pending' || $deposit->collector_id !== $collector->id) {
            throw ValidationException::withMessages([
                'deposit' => 'Setoran ini tidak dapat dibatalkan.',
            ]);
        }

        DB::transaction(function () use ($deposit) {
            Payment::query()
                ->where('deposit_id', $deposit->id)
                ->update(['deposit_id' => null]);

            $deposit->delete();
        });
    }

    private function generateCode(): string
    {
        $prefix = 'DEP-'.now()->format('Ymd').'-';
        $sequence = CollectorDeposit::query()->where('deposit_code', 'like', $prefix.'%')->count() + 1;

        do {
            $code = $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            $sequence++;
        } while (CollectorDeposit::query()->where('deposit_code', $code)->exists());

        return $code;
    }
}
