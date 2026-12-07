<?php

namespace App\Services;

use App\Models\CashLedger;
use App\Models\CollectorDeposit;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\PayrollPayout;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class ReportService
{
    public function __construct(private readonly LedgerService $ledger) {}

    /**
     * Ringkasan pemasukan / pengeluaran / laba bersih kas utama.
     *
     * @return array{income:float, expense:float, net:float, income_by_category:Collection, expense_by_category:Collection}
     */
    public function summary(?string $from = null, ?string $to = null): array
    {
        $base = fn () => CashLedger::query()->betweenDates($from, $to);

        $income = (float) $base()->where('type', 'debit')->sum('amount');
        $expense = (float) $base()->where('type', 'credit')->sum('amount');

        return [
            'income' => $income,
            'expense' => $expense,
            'net' => round($income - $expense, 2),
            'income_by_category' => $base()
                ->where('type', 'debit')
                ->selectRaw('category, SUM(amount) as total')
                ->groupBy('category')
                ->orderByDesc('total')
                ->get(),
            'expense_by_category' => $base()
                ->where('type', 'credit')
                ->selectRaw('category, SUM(amount) as total')
                ->groupBy('category')
                ->orderByDesc('total')
                ->get(),
        ];
    }

    /**
     * Arus kas per metode pembayaran pada satu periode.
     *
     * @return array{transfer_admin:float, cash_collector:float, cash_admin:float, total:float}
     */
    public function methodBreakdown(?string $from = null, ?string $to = null): array
    {
        $query = Payment::query();

        if ($from) {
            $query->where('paid_at', '>=', $from.' 00:00:00');
        }

        if ($to) {
            $query->where('paid_at', '<=', $to.' 23:59:59');
        }

        $rows = $query
            ->selectRaw('payment_method, SUM(amount_paid) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method');

        $transfer = (float) ($rows['transfer_admin'] ?? 0);
        $cashCollector = (float) ($rows['cash_collector'] ?? 0);
        $cashAdmin = (float) ($rows['cash_admin'] ?? 0);

        return [
            'transfer_admin' => $transfer,
            'cash_collector' => $cashCollector,
            'cash_admin' => $cashAdmin,
            'total' => round($transfer + $cashCollector + $cashAdmin, 2),
        ];
    }

    /**
     * Posisi kas saat ini: kas utama, kas pegangan petugas, dan setoran pending.
     *
     * @return array{kas_utama:float, kas_petugas:float, setoran_pending:float, total:float}
     */
    public function cashPosition(): array
    {
        $kasUtama = $this->ledger->balance();

        $kasPetugas = (float) Payment::query()
            ->where('payment_method', 'cash_collector')
            ->where(function ($query) {
                $query->whereNull('deposit_id')
                    ->orWhereHas('deposit', fn ($q) => $q->where('status', 'rejected'));
            })
            ->sum('amount_paid');

        $setoranPending = (float) CollectorDeposit::query()
            ->where('status', 'pending')
            ->sum('total_cash_amount');

        return [
            'kas_utama' => $kasUtama,
            'kas_petugas' => $kasPetugas,
            'setoran_pending' => $setoranPending,
            'total' => round($kasUtama + $kasPetugas + $setoranPending, 2),
        ];
    }

    /**
     * Deret pemasukan vs pengeluaran beberapa bulan terakhir untuk grafik.
     *
     * @return array<int, array{label:string, period:string, income:float, expense:float}>
     */
    public function monthlySeries(int $months = 6): array
    {
        $series = [];
        $cursor = now()->startOfMonth()->subMonths($months - 1);

        for ($i = 0; $i < $months; $i++) {
            $start = $cursor->copy()->startOfMonth();
            $end = $cursor->copy()->endOfMonth();

            $income = (float) CashLedger::query()
                ->where('type', 'debit')
                ->whereBetween('transaction_date', [$start, $end])
                ->sum('amount');

            $expense = (float) CashLedger::query()
                ->where('type', 'credit')
                ->whereBetween('transaction_date', [$start, $end])
                ->sum('amount');

            $series[] = [
                'label' => $start->translatedFormat('M'),
                'period' => $start->format('Y-m'),
                'income' => $income,
                'expense' => $expense,
            ];

            $cursor->addMonth();
        }

        return $series;
    }

    /**
     * Audit setoran per petugas: bandingkan nilai setoran dengan transaksi yang
     * dilampirkan. Selisih harus 0 bila pencatatan konsisten.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function depositAudit(?string $from = null, ?string $to = null, ?string $keyword = null): Collection
    {
        return User::query()
            ->collectors()
            ->when($keyword, fn ($query) => $query->where('name', 'like', '%'.$keyword.'%'))
            ->withCount('customers')
            ->get()
            ->map(function (User $collector) use ($from, $to) {
                $deposits = $collector->deposits();

                if ($from) {
                    $deposits->where('deposited_at', '>=', $from.' 00:00:00');
                }

                if ($to) {
                    $deposits->where('deposited_at', '<=', $to.' 23:59:59');
                }

                $depositRows = $deposits->get();
                $verified = $depositRows->where('status', 'verified');
                $pending = $depositRows->where('status', 'pending');

                $linkedTotal = (float) Payment::query()
                    ->whereIn('deposit_id', $verified->pluck('id'))
                    ->sum('amount_paid');

                $collected = (float) $collector->payments()
                    ->where('payment_method', 'cash_collector')
                    ->when($from, fn ($q) => $q->where('paid_at', '>=', $from.' 00:00:00'))
                    ->when($to, fn ($q) => $q->where('paid_at', '<=', $to.' 23:59:59'))
                    ->sum('amount_paid');

                return [
                    'collector' => $collector,
                    'customers_count' => $collector->customers_count,
                    'collected' => $collected,
                    'verified_deposit' => (float) $verified->sum('total_cash_amount'),
                    'pending_deposit' => (float) $pending->sum('total_cash_amount'),
                    'linked_payments' => $linkedTotal,
                    'difference' => round((float) $verified->sum('total_cash_amount') - $linkedTotal, 2),
                    'cash_in_hand' => $collector->cashInHand(),
                    'pending_count' => $pending->count(),
                ];
            });
    }

    /**
     * Rekap penagihan pribadi petugas pada satu periode.
     *
     * @return array<string, mixed>
     */
    public function collectorRecap(User $collector, string $periodMonth): array
    {
        $payments = $collector->payments()->forPeriod($periodMonth);

        $cashPayments = (clone $payments)->where('payment_method', 'cash_collector')->get();

        return [
            'period' => $periodMonth,
            'transactions' => (clone $payments)->count(),
            'cash_transactions' => $cashPayments->count(),
            'cash_total' => (float) $cashPayments->sum('amount_paid'),
            'commission' => (float) $cashPayments->sum('commission_earned'),
            'allowance' => (float) $collector->fixed_allowance,
            'target_customers' => $collector->customers()->count(),
            'unpaid_customers' => $collector->customers()
                ->whereHas('invoices', function ($query) use ($periodMonth) {
                    $query->unpaid()->forPeriod($periodMonth);
                })->count(),
        ];
    }

    /**
     * Total piutang (tagihan belum lunas).
     *
     * @return array{total:float, count:int, overdue:float, overdue_count:int}
     */
    public function receivables(): array
    {
        $invoices = Invoice::query()->unpaid()->get();

        $overdue = $invoices->filter(fn (Invoice $invoice) => $invoice->is_overdue);

        return [
            'total' => (float) $invoices->sum(fn (Invoice $invoice) => $invoice->remaining_amount),
            'count' => $invoices->count(),
            'overdue' => (float) $overdue->sum(fn (Invoice $invoice) => $invoice->remaining_amount),
            'overdue_count' => $overdue->count(),
        ];
    }

    /**
     * Statistik ringkas untuk dashboard admin.
     *
     * @return array<string, mixed>
     */
    public function dashboardStats(): array
    {
        $period = now()->format('Y-m');
        $start = Carbon::parse($period.'-01')->startOfMonth();
        $end = $start->copy()->endOfMonth();

        $incomeThisMonth = (float) CashLedger::query()
            ->where('type', 'debit')
            ->whereBetween('transaction_date', [$start, $end])
            ->sum('amount');

        $expenseThisMonth = (float) CashLedger::query()
            ->where('type', 'credit')
            ->whereBetween('transaction_date', [$start, $end])
            ->sum('amount');

        $billed = (float) Invoice::query()->forPeriod($period)->sum('amount');
        $paidInvoices = Invoice::query()->forPeriod($period)->where('status', 'paid')->count();
        $totalInvoices = Invoice::query()->forPeriod($period)->count();

        return [
            'period' => $period,
            'kas_utama' => $this->ledger->balance(),
            'income_month' => $incomeThisMonth,
            'expense_month' => $expenseThisMonth,
            'net_month' => round($incomeThisMonth - $expenseThisMonth, 2),
            'customers_active' => Customer::query()->where('status', 'active')->count(),
            'customers_total' => Customer::query()->count(),
            'collectors' => User::query()->collectors()->where('is_active', true)->count(),
            'billed' => $billed,
            'paid_invoices' => $paidInvoices,
            'total_invoices' => $totalInvoices,
            'collection_rate' => percent($paidInvoices, max(1, $totalInvoices)),
            'receivables' => $this->receivables(),
            'cash_position' => $this->cashPosition(),
            'pending_deposits' => CollectorDeposit::query()->where('status', 'pending')->count(),
            'pending_expenses' => Expense::query()->where('status', 'pending')->count(),
            'payroll_drafts' => PayrollPayout::query()->where('status', 'draft')->count(),
        ];
    }
}
