<?php

namespace App\Services;

use App\Models\Expense;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExpenseService
{
    public function __construct(private readonly LedgerService $ledger) {}

    /**
     * Admin mencatat pengeluaran operasional langsung disetujui.
     * Petugas hanya dapat mengajukan klaim (status pending).
     *
     * @param  array{expense_date:string, category:string, amount:float|string, description?:string|null}  $data
     */
    public function create(array $data, User $actor): Expense
    {
        $isAdmin = $actor->isAdmin();

        return DB::transaction(function () use ($data, $actor, $isAdmin) {
            $expense = Expense::create([
                'expense_code' => $this->generateCode(),
                'expense_date' => $data['expense_date'],
                'category' => $data['category'],
                'amount' => (float) $data['amount'],
                'description' => $data['description'] ?? null,
                'requested_by' => $actor->id,
                'approved_by' => $isAdmin ? $actor->id : null,
                'status' => $isAdmin ? 'approved' : 'pending',
                'approved_at' => $isAdmin ? now() : null,
            ]);

            if ($isAdmin) {
                $this->writeLedger($expense, $actor);
            }

            return $expense->fresh(['requester', 'approver']);
        });
    }

    public function approve(Expense $expense, User $admin): Expense
    {
        if ($expense->status !== 'pending') {
            throw ValidationException::withMessages([
                'expense' => 'Klaim ini sudah diproses sebelumnya.',
            ]);
        }

        return DB::transaction(function () use ($expense, $admin) {
            $expense->forceFill([
                'status' => 'approved',
                'approved_by' => $admin->id,
                'approved_at' => now(),
            ])->save();

            $this->writeLedger($expense, $admin);

            return $expense->fresh(['requester', 'approver']);
        });
    }

    public function reject(Expense $expense, User $admin): Expense
    {
        if ($expense->status !== 'pending') {
            throw ValidationException::withMessages([
                'expense' => 'Klaim ini sudah diproses sebelumnya.',
            ]);
        }

        $expense->forceFill([
            'status' => 'rejected',
            'approved_by' => $admin->id,
            'approved_at' => now(),
        ])->save();

        return $expense->fresh(['requester', 'approver']);
    }

    private function writeLedger(Expense $expense, User $actor): void
    {
        $this->ledger->record(
            type: 'credit',
            category: 'Operasional '.$expense->category,
            amount: (float) $expense->amount,
            description: $expense->description ?: 'Pengeluaran '.$expense->category.' ('.$expense->expense_code.')',
            referenceId: $expense->id,
            referenceType: Expense::class,
            createdBy: $actor->id,
            date: $expense->expense_date->copy()->setTime(12, 0),
        );
    }

    private function generateCode(): string
    {
        $prefix = 'EXP-'.now()->format('Ym').'-';
        $sequence = Expense::query()->where('expense_code', 'like', $prefix.'%')->count() + 1;

        do {
            $code = $prefix.str_pad((string) $sequence, 3, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Expense::query()->where('expense_code', $code)->exists());

        return $code;
    }
}
