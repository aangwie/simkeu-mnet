<?php

namespace App\Services;

use App\Exports\ExportDefinition;
use App\Models\User;
use App\Queries\ListQueries;
use Illuminate\Http\Request;

class ExportService
{
    /**
     * Daftar dataset yang boleh diekspor beserta role yang diizinkan.
     */
    public const DATASETS = [
        'customers' => ['admin', 'petugas'],
        'invoices' => ['admin', 'petugas'],
        'payments' => ['admin', 'petugas'],
        'deposits' => ['admin', 'petugas'],
        'payrolls' => ['admin', 'petugas'],
        'expenses' => ['admin', 'petugas'],
        'collectors' => ['admin', 'petugas'],
        'ledgers' => ['admin'],
        'cashflow' => ['admin'],
        'audit' => ['admin'],
        'summary' => ['admin'],
    ];

    public function __construct(
        private readonly ListQueries $queries,
        private readonly ReportService $reports,
    ) {}

    public function isAllowed(string $dataset, User $user): bool
    {
        $roles = self::DATASETS[$dataset] ?? null;

        return $roles !== null && in_array($user->role, $roles, true);
    }

    /**
     * Bangun definisi ekspor sesuai dataset & filter aktif pada halaman.
     */
    public function build(string $dataset, Request $request, User $user): ExportDefinition
    {
        return match ($dataset) {
            'customers' => $this->customers($request, $user),
            'invoices' => $this->invoices($request, $user),
            'payments' => $this->payments($request, $user),
            'deposits' => $this->deposits($request, $user),
            'payrolls' => $this->payrolls($request, $user),
            'expenses' => $this->expenses($request, $user),
            'collectors' => $this->collectors($request, $user),
            'ledgers' => $this->ledgers($request),
            'cashflow' => $this->cashflow($request),
            'audit' => $this->audit($request),
            'summary' => $this->summary($request),
            default => abort(404),
        };
    }

    private function customers(Request $request, User $user): ExportDefinition
    {
        $rows = $this->queries->customers($request, $user)->get()->map(fn ($customer) => [
            $customer->customer_code,
            $customer->name,
            $customer->phone ?: '-',
            $customer->area ?: '-',
            $customer->address ?: '-',
            $customer->collector?->name ?? '-',
            (float) $customer->monthly_fee,
            $customer->status_label,
            $customer->unpaid_amount,
        ])->all();

        return new ExportDefinition(
            key: 'data-pelanggan',
            title: 'Data Pelanggan',
            subtitle: $user->isPetugas() ? 'Daftar pelanggan wilayah tugas '.$user->name : 'Daftar seluruh pelanggan RT/RW Net',
            columns: [
                ['label' => 'Kode', 'width' => 16],
                ['label' => 'Nama Pelanggan', 'width' => 26],
                ['label' => 'Telepon', 'width' => 16],
                ['label' => 'Wilayah', 'width' => 18],
                ['label' => 'Alamat', 'width' => 30],
                ['label' => 'Petugas', 'width' => 18],
                ['label' => 'Biaya / Bulan (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Status', 'align' => 'center'],
                ['label' => 'Piutang (Rp)', 'align' => 'right', 'format' => 'money'],
            ],
            rows: $rows,
            totals: [
                6 => collect($rows)->sum(6),
                8 => collect($rows)->sum(8),
            ],
            meta: $this->meta($request, [
                'status' => 'Status',
                'area' => 'Wilayah',
                'collector' => 'ID Petugas',
            ]),
        );
    }

    private function invoices(Request $request, User $user): ExportDefinition
    {
        $invoices = $this->queries->invoices($request, $user)->get();

        $rows = $invoices->map(fn ($invoice) => [
            $invoice->invoice_number,
            $invoice->customer->name,
            $invoice->customer->customer_code,
            $invoice->period_label,
            $invoice->due_date?->format('d/m/Y'),
            (float) $invoice->amount,
            $invoice->paid_amount,
            $invoice->remaining_amount,
            $invoice->status_label,
        ])->all();

        return new ExportDefinition(
            key: 'tagihan',
            title: 'Rekap Tagihan Pelanggan',
            subtitle: 'Periode '.$this->periodLabel($request),
            columns: [
                ['label' => 'No. Tagihan', 'width' => 26],
                ['label' => 'Pelanggan', 'width' => 26],
                ['label' => 'Kode', 'width' => 14],
                ['label' => 'Periode', 'width' => 18],
                ['label' => 'Jatuh Tempo', 'align' => 'center', 'width' => 14],
                ['label' => 'Nominal (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Dibayar (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Sisa (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Status', 'align' => 'center'],
            ],
            rows: $rows,
            totals: [
                5 => collect($rows)->sum(5),
                6 => collect($rows)->sum(6),
                7 => collect($rows)->sum(7),
            ],
            meta: $this->meta($request, ['status' => 'Status', 'collector' => 'ID Petugas']),
        );
    }

    private function payments(Request $request, User $user): ExportDefinition
    {
        $payments = $this->queries->payments($request, $user)->get();

        $rows = $payments->map(fn ($payment) => [
            $payment->paid_at?->format('d/m/Y H:i'),
            $payment->invoice->invoice_number,
            $payment->invoice->customer->name,
            $payment->method_label,
            $payment->collector->name,
            (float) $payment->amount_paid,
            (float) $payment->commission_earned,
            $payment->deposit?->status_label ?? 'Belum disetor',
        ])->all();

        return new ExportDefinition(
            key: 'pembayaran',
            title: 'Rekap Pembayaran Masuk',
            subtitle: 'Periode '.$this->periodLabel($request),
            columns: [
                ['label' => 'Tanggal Bayar', 'width' => 18],
                ['label' => 'No. Tagihan', 'width' => 26],
                ['label' => 'Pelanggan', 'width' => 26],
                ['label' => 'Metode', 'width' => 20],
                ['label' => 'Dicatat Oleh', 'width' => 18],
                ['label' => 'Nominal (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Komisi (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Status Setoran', 'width' => 20],
            ],
            rows: $rows,
            totals: [
                5 => collect($rows)->sum(5),
                6 => collect($rows)->sum(6),
            ],
            meta: $this->meta($request, ['method' => 'Metode', 'collector' => 'ID Petugas']),
        );
    }

    private function deposits(Request $request, User $user): ExportDefinition
    {
        $deposits = $this->queries->deposits($request, $user)->withCount('payments')->get();

        $rows = $deposits->map(fn ($deposit) => [
            $deposit->deposit_code,
            $deposit->collector->name,
            $deposit->deposited_at?->format('d/m/Y H:i'),
            $deposit->payments_count,
            (float) $deposit->total_cash_amount,
            $deposit->status_label,
            $deposit->verifier?->name ?? '-',
            $deposit->verified_at?->format('d/m/Y H:i') ?? '-',
        ])->all();

        return new ExportDefinition(
            key: 'setoran-kas',
            title: 'Rekap Setoran Kas Petugas',
            subtitle: $user->isPetugas() ? 'Setoran atas nama '.$user->name : 'Seluruh setoran tunai petugas',
            columns: [
                ['label' => 'Kode Setoran', 'width' => 20],
                ['label' => 'Petugas', 'width' => 20],
                ['label' => 'Tanggal Setor', 'width' => 18],
                ['label' => 'Jumlah Nota', 'align' => 'center', 'width' => 12],
                ['label' => 'Nominal (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Status', 'width' => 20],
                ['label' => 'Verifikator', 'width' => 18],
                ['label' => 'Diverifikasi Pada', 'width' => 18],
            ],
            rows: $rows,
            totals: [4 => collect($rows)->sum(4)],
            meta: $this->meta($request, ['status' => 'Status', 'collector' => 'ID Petugas']),
        );
    }

    private function payrolls(Request $request, User $user): ExportDefinition
    {
        $payrolls = $this->queries->payrolls($request, $user)->get();

        $rows = $payrolls->map(fn ($payroll) => [
            periode_id($payroll->period_month.'-01'),
            $payroll->collector->name,
            $payroll->total_transactions,
            (float) $payroll->total_commission,
            (float) $payroll->allowance_amount,
            (float) $payroll->bonus_or_deduction,
            (float) $payroll->net_payout,
            $payroll->status_label,
            $payroll->paid_at?->format('d/m/Y H:i') ?? '-',
        ])->all();

        return new ExportDefinition(
            key: 'honor-petugas',
            title: 'Rekap Honor Petugas',
            subtitle: $user->isPetugas() ? 'Riwayat honor '.$user->name : 'Rekap komisi & tunjangan seluruh petugas',
            columns: [
                ['label' => 'Periode', 'width' => 16],
                ['label' => 'Petugas', 'width' => 22],
                ['label' => 'Nota Tunai', 'align' => 'center', 'width' => 12],
                ['label' => 'Komisi (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Tunjangan (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Bonus/Denda (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Diterima (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Status', 'width' => 18],
                ['label' => 'Dicairkan Pada', 'width' => 18],
            ],
            rows: $rows,
            totals: [
                2 => collect($rows)->sum(2),
                3 => collect($rows)->sum(3),
                4 => collect($rows)->sum(4),
                5 => collect($rows)->sum(5),
                6 => collect($rows)->sum(6),
            ],
            meta: $this->meta($request, ['period' => 'Periode']),
        );
    }

    private function expenses(Request $request, User $user): ExportDefinition
    {
        $expenses = $this->queries->expenses($request, $user)->get();

        $rows = $expenses->map(fn ($expense) => [
            $expense->expense_code,
            $expense->expense_date?->format('d/m/Y'),
            $expense->category,
            $expense->description ?: '-',
            $expense->requester?->name ?? '-',
            (float) $expense->amount,
            $expense->status_label,
            $expense->approver?->name ?? '-',
        ])->all();

        return new ExportDefinition(
            key: 'pengeluaran',
            title: 'Rekap Pengeluaran Operasional',
            subtitle: $user->isPetugas() ? 'Pengeluaran & klaim '.$user->name : 'Seluruh pengeluaran dan klaim lapangan',
            columns: [
                ['label' => 'Kode', 'width' => 18],
                ['label' => 'Tanggal', 'width' => 14],
                ['label' => 'Kategori', 'width' => 18],
                ['label' => 'Keterangan', 'width' => 34],
                ['label' => 'Diajukan', 'width' => 18],
                ['label' => 'Nominal (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Status', 'width' => 14],
                ['label' => 'Disetujui Oleh', 'width' => 18],
            ],
            rows: $rows,
            totals: [5 => collect($rows)->sum(5)],
            meta: $this->meta($request, ['status' => 'Status', 'category' => 'Kategori']),
        );
    }

    private function collectors(Request $request, User $user): ExportDefinition
    {
        $period = $request->input('period', now()->format('Y-m'));

        $collectors = User::query()
            ->collectors()
            ->when($user->isPetugas(), fn ($query) => $query->whereKey($user->id))
            ->when($request->filled('q'), fn ($query) => $query->where('name', 'like', '%'.$request->string('q')->toString().'%'))
            ->orderBy('name')
            ->get();

        $rows = $collectors->map(function (User $collector) use ($period) {
            $recap = $this->reports->collectorRecap($collector, $period);

            return [
                $collector->name,
                $recap['target_customers'],
                $recap['cash_transactions'],
                $recap['cash_total'],
                $recap['commission'],
                $recap['allowance'],
                $recap['commission'] + $recap['allowance'],
                $recap['unpaid_customers'],
            ];
        })->all();

        return new ExportDefinition(
            key: 'rekap-petugas',
            title: 'Rekap Kinerja Petugas',
            subtitle: 'Periode '.periode_id($period.'-01'),
            orientation: 'portrait',
            columns: [
                ['label' => 'Petugas', 'width' => 24],
                ['label' => 'Pelanggan', 'align' => 'center', 'width' => 12],
                ['label' => 'Nota Tunai', 'align' => 'center', 'width' => 12],
                ['label' => 'Tunai Tertagih (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Komisi (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Tunjangan (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Total Hak (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Belum Bayar', 'align' => 'center', 'width' => 12],
            ],
            rows: $rows,
            totals: [
                1 => collect($rows)->sum(1),
                2 => collect($rows)->sum(2),
                3 => collect($rows)->sum(3),
                4 => collect($rows)->sum(4),
                5 => collect($rows)->sum(5),
                6 => collect($rows)->sum(6),
                7 => collect($rows)->sum(7),
            ],
            meta: ['Periode' => periode_id($period.'-01')],
        );
    }

    private function ledgers(Request $request): ExportDefinition
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $ledgers = $this->queries->ledgers($request)->get();

        $rows = $ledgers->map(fn ($ledger) => [
            $ledger->transaction_date?->format('d/m/Y H:i'),
            $ledger->category,
            $ledger->description ?: '-',
            $ledger->type_label,
            $ledger->type === 'debit' ? (float) $ledger->amount : 0.0,
            $ledger->type === 'credit' ? (float) $ledger->amount : 0.0,
            $ledger->creator?->name ?? 'Sistem',
        ])->all();

        $income = (float) collect($rows)->sum(4);
        $expense = (float) collect($rows)->sum(5);

        return new ExportDefinition(
            key: 'buku-kas',
            title: 'Buku Kas Utama',
            subtitle: 'Rentang '.tanggal_id($from).' s.d. '.tanggal_id($to),
            columns: [
                ['label' => 'Tanggal', 'width' => 18],
                ['label' => 'Kategori', 'width' => 22],
                ['label' => 'Keterangan', 'width' => 36],
                ['label' => 'Tipe', 'align' => 'center', 'width' => 12],
                ['label' => 'Kas Masuk (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Kas Keluar (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Dicatat Oleh', 'width' => 18],
            ],
            rows: $rows,
            totals: [4 => $income, 5 => $expense],
            meta: [
                'Periode' => tanggal_id($from).' s.d. '.tanggal_id($to),
                'Kas Masuk' => rupiah($income),
                'Kas Keluar' => rupiah($expense),
                'Saldo' => rupiah($income - $expense),
                ...$this->meta($request, ['type' => 'Tipe', 'category' => 'Kategori']),
            ],
        );
    }

    private function cashflow(Request $request): ExportDefinition
    {
        $definition = $this->ledgers($request);

        return new ExportDefinition(
            key: 'arus-kas',
            title: 'Laporan Arus Kas',
            subtitle: $definition->subtitle,
            columns: $definition->columns,
            rows: $definition->rows,
            totals: $definition->totals,
            meta: $definition->meta,
        );
    }

    private function audit(Request $request): ExportDefinition
    {
        $from = $request->input('from', now()->startOfMonth()->toDateString());
        $to = $request->input('to', now()->toDateString());

        $rows = $this->reports->depositAudit($from, $to, $request->input('q'))->map(fn ($row) => [
            $row['collector']->name,
            $row['customers_count'],
            $row['collected'],
            $row['verified_deposit'],
            $row['linked_payments'],
            $row['pending_deposit'],
            $row['cash_in_hand'],
            $row['difference'],
        ])->all();

        return new ExportDefinition(
            key: 'audit-setoran',
            title: 'Audit Selisih Setoran',
            subtitle: 'Rentang '.tanggal_id($from).' s.d. '.tanggal_id($to),
            orientation: 'portrait',
            columns: [
                ['label' => 'Petugas', 'width' => 24],
                ['label' => 'Pelanggan', 'align' => 'center', 'width' => 12],
                ['label' => 'Tunai Tertagih (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Setoran Verified (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Transaksi Terlampir (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Setoran Pending (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Kas di Tangan (Rp)', 'align' => 'right', 'format' => 'money'],
                ['label' => 'Selisih (Rp)', 'align' => 'right', 'format' => 'money'],
            ],
            rows: $rows,
            totals: [
                1 => collect($rows)->sum(1),
                2 => collect($rows)->sum(2),
                3 => collect($rows)->sum(3),
                4 => collect($rows)->sum(4),
                5 => collect($rows)->sum(5),
                6 => collect($rows)->sum(6),
                7 => collect($rows)->sum(7),
            ],
            meta: [
                'Periode' => tanggal_id($from).' s.d. '.tanggal_id($to),
                'Total Selisih' => rupiah(collect($rows)->sum(7)),
            ],
        );
    }

    private function summary(Request $request): ExportDefinition
    {
        $period = $request->input('period', now()->format('Y-m'));
        $from = $period.'-01';
        $to = date('Y-m-t', strtotime($from));

        $summary = $this->reports->summary($from, $to);
        $method = $this->reports->methodBreakdown($from, $to);
        $receivables = $this->reports->receivables();

        $rows = [];

        foreach ($summary['income_by_category'] as $row) {
            $rows[] = ['Pemasukan', $row->category, (float) $row->total];
        }

        foreach ($summary['expense_by_category'] as $row) {
            $rows[] = ['Pengeluaran', $row->category, (float) $row->total];
        }

        return new ExportDefinition(
            key: 'laporan-keuangan',
            title: 'Laporan Keuangan',
            subtitle: 'Periode '.periode_id($from),
            orientation: 'portrait',
            columns: [
                ['label' => 'Tipe', 'width' => 16],
                ['label' => 'Kategori', 'width' => 30],
                ['label' => 'Nominal (Rp)', 'align' => 'right', 'format' => 'money'],
            ],
            rows: $rows,
            meta: [
                'Periode' => periode_id($from),
                'Total Pemasukan' => rupiah($summary['income']),
                'Total Pengeluaran' => rupiah($summary['expense']),
                'Laba Bersih' => rupiah($summary['net']),
                'Transfer ke Admin' => rupiah($method['transfer_admin']),
                'Tunai via Petugas' => rupiah($method['cash_collector']),
                'Tunai ke Admin' => rupiah($method['cash_admin']),
                'Total Piutang' => rupiah($receivables['total']),
                'Tagihan Jatuh Tempo' => $receivables['overdue_count'].' tagihan',
            ],
        );
    }

    private function periodLabel(Request $request): string
    {
        $period = $request->input('period', now()->format('Y-m'));

        return $period === 'all' ? 'Semua periode' : periode_id($period.'-01');
    }

    /**
     * @param  array<string, string>  $labels
     * @return array<string, string>
     */
    private function meta(Request $request, array $labels): array
    {
        $meta = [];

        foreach ($labels as $field => $label) {
            if (! $request->filled($field)) {
                continue;
            }

            $value = $request->input($field);

            if ($field === 'period' && $value !== 'all') {
                $value = periode_id($value.'-01');
            }

            $meta[$label] = (string) $value;
        }

        return $meta;
    }
}
