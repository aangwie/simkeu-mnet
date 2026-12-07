@extends('layouts.app')

@section('title', 'Dashboard Admin')

@section('content')
    <x-page-header title="Dashboard Bendahara" subtitle="Ringkasan kas, tagihan, dan kinerja petugas bulan ini" icon="home">
        <x-slot:actions>
            <a href="{{ route('invoices.index') }}" class="btn-outline btn-sm">
                <x-icon name="document" class="h-4 w-4" /> Tagihan
            </a>
            <a href="{{ route('payments.create') }}" class="btn-accent btn-sm">
                <x-icon name="plus" class="h-4 w-4" /> Catat Pembayaran
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Kas Utama Admin" :value="rupiah($cashPosition['kas_utama'])" icon="wallet" color="brand"
            :hint="'Saldo bersih buku kas'" />
        <x-stat-card label="Pemasukan Bulan Ini" :value="rupiah($stats['income_month'])" icon="arrow-down" color="emerald"
            :hint="'Laba bersih ' . rupiah($stats['net_month'])" />
        <x-stat-card label="Piutang Tagihan" :value="rupiah($stats['receivables']['total'])" icon="document" color="orange"
            :hint="$stats['receivables']['count'] . ' tagihan belum lunas'" />
        <x-stat-card label="Pelanggan Aktif" :value="$stats['customers_active'] . ' / ' . $stats['customers_total']" icon="users" color="slate"
            :hint="$stats['collectors'] . ' petugas aktif'" />
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        {{-- Grafik --}}
        <div class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <p class="card-title">Arus Kas 6 Bulan Terakhir</p>
                    <p class="mt-0.5 text-xs text-slate-500">Pemasukan vs pengeluaran kas utama</p>
                </div>
                <a href="{{ route('reports.cashflow') }}" class="btn-ghost btn-sm">
                    Detail <x-icon name="chevron-right" class="h-3.5 w-3.5" />
                </a>
            </div>
            <div class="card-body">
                <x-chart-bars :series="$series" />
            </div>
        </div>

        {{-- Posisi kas --}}
        <div class="card">
            <div class="card-header">
                <p class="card-title">Posisi Kas Saat Ini</p>
                <x-badge color="emerald" dot>Real-time</x-badge>
            </div>
            <div class="card-body space-y-4">
                <div class="rounded-xl bg-gradient-to-br from-brand-600 to-brand-800 p-4 text-white shadow-lg shadow-brand-600/20">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-brand-100">Kas Utama Admin</p>
                    <p class="mt-1 text-2xl font-extrabold tracking-tight">{{ rupiah($cashPosition['kas_utama']) }}</p>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                            <span class="h-2.5 w-2.5 rounded-full bg-accent-500"></span> Kas di tangan petugas
                        </span>
                        <span class="text-sm font-bold text-slate-800">{{ rupiah($cashPosition['kas_petugas']) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="flex items-center gap-2 text-xs font-semibold text-slate-600">
                            <span class="h-2.5 w-2.5 rounded-full bg-emerald-500"></span> Setoran menunggu verifikasi
                        </span>
                        <span class="text-sm font-bold text-slate-800">{{ rupiah($cashPosition['setoran_pending']) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-dashed border-slate-200 pt-3">
                        <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Total uang beredar</span>
                        <span class="text-sm font-extrabold text-brand-700">{{ rupiah($cashPosition['total']) }}</span>
                    </div>
                </div>

                <div class="rounded-xl bg-slate-50 p-3">
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-600">
                        <span>Tingkat kolektibilitas</span>
                        <span class="font-extrabold text-slate-800">{{ number_format($stats['collection_rate'], 1, ',', '.') }}%</span>
                    </div>
                    <x-progress class="mt-2" :value="$stats['paid_invoices']" :max="max(1, $stats['total_invoices'])" color="emerald" />
                    <p class="mt-1.5 text-[11px] text-slate-500">
                        {{ $stats['paid_invoices'] }} dari {{ $stats['total_invoices'] }} tagihan periode {{ periode_id($stats['period'] . '-01') }} sudah lunas
                    </p>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        {{-- Kas petugas --}}
        <div class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <p class="card-title">Kas Pegangan Petugas</p>
                    <p class="mt-0.5 text-xs text-slate-500">Uang tunai yang belum disetor ke kas utama</p>
                </div>
                <a href="{{ route('reports.audit') }}" class="btn-ghost btn-sm">Audit</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[560px]">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="table-th">Petugas</th>
                            <th class="table-th text-center">Pelanggan</th>
                            <th class="table-th text-right">Kas di Tangan</th>
                            <th class="table-th text-right">Setoran Pending</th>
                            <th class="table-th text-right">Komisi Bulan Ini</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($collectorRows as $row)
                            <tr class="table-row">
                                <td class="table-td">
                                    <div class="flex items-center gap-2.5">
                                        <x-avatar :name="$row['collector']->name" size="sm" color="orange" />
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-slate-800">{{ $row['collector']->name }}</p>
                                            <p class="truncate text-[11px] text-slate-500">{{ $row['collector']->email }}</p>
                                        </div>
                                    </div>
                                </td>
                                <td class="table-td text-center font-semibold">{{ $row['customers'] }}</td>
                                <td class="table-td text-right font-bold {{ $row['cash_in_hand'] > 0 ? 'text-brand-700' : 'text-slate-400' }}">
                                    {{ rupiah($row['cash_in_hand']) }}
                                </td>
                                <td class="table-td text-right font-semibold text-accent-700">{{ rupiah($row['pending_deposit']) }}</td>
                                <td class="table-td text-right font-semibold text-emerald-700">{{ rupiah($row['commission']) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5">
                                    <x-empty title="Belum ada petugas" message="Tambahkan akun petugas terlebih dahulu." icon="users" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        {{-- Tugas admin --}}
        <div class="space-y-4">
            <div class="card">
                <div class="card-header">
                    <p class="card-title">Menunggu Verifikasi</p>
                    <a href="{{ route('deposits.index', ['status' => 'pending']) }}" class="text-xs font-bold text-brand-700 hover:underline">Semua</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($pendingDeposits as $deposit)
                        <a href="{{ route('deposits.show', $deposit) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-slate-50">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-slate-800">{{ $deposit->collector->name }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ $deposit->deposit_code }} &middot; {{ tanggal_id($deposit->deposited_at) }}</p>
                            </div>
                            <span class="shrink-0 text-sm font-extrabold text-accent-700">{{ rupiah($deposit->total_cash_amount) }}</span>
                        </a>
                    @empty
                        <x-empty title="Tidak ada setoran pending" message="Semua setoran sudah diverifikasi." icon="check" />
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <p class="card-title">Klaim Pengeluaran</p>
                    <a href="{{ route('expenses.index', ['status' => 'pending']) }}" class="text-xs font-bold text-brand-700 hover:underline">Semua</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($pendingExpenses as $expense)
                        <div class="flex items-center justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-slate-800">{{ $expense->category }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ $expense->requester?->name ?? '-' }} &middot; {{ tanggal_id($expense->expense_date) }}</p>
                            </div>
                            <span class="shrink-0 text-sm font-extrabold text-slate-700">{{ rupiah($expense->amount) }}</span>
                        </div>
                    @empty
                        <x-empty title="Tidak ada klaim" message="Tidak ada pengeluaran yang menunggu persetujuan." icon="credit-card" />
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        {{-- Pembayaran terbaru --}}
        <div class="card">
            <div class="card-header">
                <p class="card-title">Pembayaran Terbaru</p>
                <a href="{{ route('payments.index') }}" class="text-xs font-bold text-brand-700 hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($recentPayments as $payment)
                    <a href="{{ route('payments.show', $payment) }}" class="flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50">
                        <x-avatar :name="$payment->invoice->customer->name" size="sm" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-800">{{ $payment->invoice->customer->name }}</p>
                            <p class="truncate text-[11px] text-slate-500">
                                {{ $payment->invoice->invoice_number }} &middot; {{ tanggal_id($payment->paid_at, true) }}
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-extrabold text-slate-800">{{ rupiah($payment->amount_paid) }}</p>
                            <x-badge :color="$payment->method_color" class="mt-1">{{ $payment->method_label }}</x-badge>
                        </div>
                    </a>
                @empty
                    <x-empty title="Belum ada pembayaran" message="Pembayaran pelanggan akan muncul di sini." icon="wallet" />
                @endforelse
            </div>
        </div>

        {{-- Tagihan jatuh tempo --}}
        <div class="card">
            <div class="card-header">
                <p class="card-title">Tagihan Perlu Ditagih</p>
                <a href="{{ route('invoices.index', ['status' => 'unpaid']) }}" class="text-xs font-bold text-brand-700 hover:underline">Lihat semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($overdueInvoices as $invoice)
                    <a href="{{ route('invoices.show', $invoice) }}" class="flex items-center gap-3 px-5 py-3 transition hover:bg-slate-50">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-bold text-slate-800">{{ $invoice->customer->name }}</p>
                            <p class="truncate text-[11px] text-slate-500">
                                {{ $invoice->invoice_number }} &middot; JT {{ tanggal_id($invoice->due_date) }}
                                @if ($invoice->customer->collector) &middot; {{ $invoice->customer->collector->name }} @endif
                            </p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-extrabold text-brand-700">{{ rupiah($invoice->remaining_amount) }}</p>
                            @if ($invoice->is_overdue)
                                <x-badge color="red" class="mt-1">Jatuh tempo</x-badge>
                            @else
                                <x-badge color="orange" class="mt-1">Belum bayar</x-badge>
                            @endif
                        </div>
                    </a>
                @empty
                    <x-empty title="Semua tagihan aman" message="Tidak ada tagihan yang perlu ditagih saat ini." icon="check" />
                @endforelse
            </div>
        </div>
    </div>
@endsection
