<?php

namespace App\Services;

use App\Models\CashLedger;
use Illuminate\Support\Carbon;

class LedgerService
{
    /**
     * Catat satu baris mutasi pada buku besar kas utama admin.
     * type "debit" = uang masuk, "credit" = uang keluar.
     */
    public function record(
        string $type,
        string $category,
        float $amount,
        ?string $description = null,
        ?int $referenceId = null,
        ?string $referenceType = null,
        ?int $createdBy = null,
        ?Carbon $date = null,
    ): CashLedger {
        return CashLedger::create([
            'transaction_date' => $date ?? now(),
            'type' => $type,
            'category' => $category,
            'reference_id' => $referenceId,
            'reference_type' => $referenceType,
            'amount' => round($amount, 2),
            'description' => $description,
            'created_by' => $createdBy,
        ]);
    }

    public function hasEntry(string $referenceType, int $referenceId): bool
    {
        return CashLedger::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->exists();
    }

    public function removeFor(string $referenceType, int $referenceId): void
    {
        CashLedger::query()
            ->where('reference_type', $referenceType)
            ->where('reference_id', $referenceId)
            ->delete();
    }

    /**
     * Saldo kas utama saat ini.
     */
    public function balance(): float
    {
        $debit = (float) CashLedger::query()->where('type', 'debit')->sum('amount');
        $credit = (float) CashLedger::query()->where('type', 'credit')->sum('amount');

        return round($debit - $credit, 2);
    }
}
