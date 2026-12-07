@extends('layouts.app')

@section('title', 'Laporan Keuangan')

@section('content')
    <x-page-header title="Laporan Keuangan" subtitle="Laba/rugi, arus kas, dan piutang berdasarkan periode" icon="chart">
        <x-slot:actions>
            <x-export-menu dataset="summary" />
            <form method="GET" class="flex items-center gap-2">
                <input type="month" name="period" value="{{ $period }}" class="input input-sm w-40" onchange="this.form.submit()">
            </form>
            <a href="{{ route('reports.cashflow', ['from' => $from, 'to' => $to]) }}" class="btn-outline btn-sm">Arus Kas</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Pemasukan Kas" :value="rupiah($summary['income'])" icon="arrow-down" color="emerald" :hint="'Periode ' . periode_id($from)" />
        <x-stat-card label="Pengeluaran Kas" :value="rupiah($summary['expense'])" icon="arrow-up" color="brand" hint="Operasional + honor" />
        <x-stat-card label="Laba Bersih" :value="rupiah($summary['net'])" icon="chart" :color="$summary['net'] >= 0 ? 'emerald' : 'red'"
            :hint="$summary['net'] >= 0 ? 'Surplus kas' : 'Defisit kas'" />
        <x-stat-card label="Total Piutang" :value="rupiah($receivables['total'])" icon="document" color="orange"
            :hint="$receivables['overdue_count'] . ' tagihan jatuh tempo'" />
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <p class="card-title">Tren Kas 6 Bulan</p>
                    <p class="mt-0.5 text-xs text-slate-500">Pemasukan vs pengeluaran kas utama</p>
                </div>
            </div>
            <div class="card-body">
                <x-chart-bars :series="$series" />
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <p class="card-title">Posisi Kas</p>
            </div>
            <div class="card-body space-y-3">
                <div class="rounded-xl bg-gradient-to-br from-brand-600 to-brand-800 p-4 text-white">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-brand-100">Kas Utama</p>
                    <p class="mt-1 text-2xl font-extrabold">{{ rupiah($cashPosition['kas_utama']) }}</p>
                </div>
                <div class="space-y-2 text-sm">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-600">Kas pegangan petugas</span>
                        <span class="font-bold text-slate-800">{{ rupiah($cashPosition['kas_petugas']) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-xs font-semibold text-slate-600">Setoran pending</span>
                        <span class="font-bold text-accent-700">{{ rupiah($cashPosition['setoran_pending']) }}</span>
                    </div>
                    <div class="flex items-center justify-between gap-2 border-t border-dashed border-slate-200 pt-2">
                        <span class="text-xs font-bold uppercase tracking-wide text-slate-500">Total</span>
                        <span class="font-extrabold text-brand-700">{{ rupiah($cashPosition['total']) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card">
            <div class="card-header">
                <p class="card-title">Sumber Pemasukan</p>
            </div>
            <div class="card-body space-y-3">
                @php $incomeMax = max(1, (float) $summary['income_by_category']->max('total')); @endphp
                @forelse ($summary['income_by_category'] as $row)
                    <div>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-slate-700">{{ $row->category }}</span>
                            <span class="font-bold text-slate-800">{{ rupiah($row->total) }}</span>
                        </div>
                        <x-progress class="mt-1" :value="$row->total" :max="$incomeMax" color="emerald" />
                    </div>
                @empty
                    <x-empty title="Belum ada pemasukan" message="Belum ada mutasi kas masuk pada periode ini." icon="wallet" />
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <p class="card-title">Pengeluaran per Kategori</p>
            </div>
            <div class="card-body space-y-3">
                @php $expenseMax = max(1, (float) $summary['expense_by_category']->max('total')); @endphp
                @forelse ($summary['expense_by_category'] as $row)
                    <div>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-slate-700">{{ $row->category }}</span>
                            <span class="font-bold text-slate-800">{{ rupiah($row->total) }}</span>
                        </div>
                        <x-progress class="mt-1" :value="$row->total" :max="$expenseMax" color="red" />
                    </div>
                @empty
                    <x-empty title="Belum ada pengeluaran" message="Belum ada mutasi kas keluar pada periode ini." icon="credit-card" />
                @endforelse
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <p class="card-title">Metode Pembayaran</p>
            </div>
            <div class="card-body space-y-3">
                @php $methodMax = max(1, (float) $method['total']); @endphp
                @foreach ([
                    ['label' => 'Transfer ke Admin', 'value' => $method['transfer_admin'], 'color' => 'emerald'],
                    ['label' => 'Tunai via Petugas', 'value' => $method['cash_collector'], 'color' => 'orange'],
                    ['label' => 'Tunai ke Admin', 'value' => $method['cash_admin'], 'color' => 'red'],
                ] as $item)
                    <div>
                        <div class="flex items-center justify-between gap-2 text-xs">
                            <span class="font-semibold text-slate-700">{{ $item['label'] }}</span>
                            <span class="font-bold text-slate-800">{{ rupiah($item['value']) }}</span>
                        </div>
                        <x-progress class="mt-1" :value="$item['value']" :max="$methodMax" :color="$item['color']" />
                        <p class="mt-0.5 text-[10px] text-slate-400">{{ number_format(percent($item['value'], $methodMax), 1, ',', '.') }}% dari total penerimaan</p>
                    </div>
                @endforeach
                <div class="flex items-center justify-between gap-2 border-t border-dashed border-slate-200 pt-2 text-xs">
                    <span class="font-bold uppercase tracking-wide text-slate-500">Total</span>
                    <span class="font-extrabold text-slate-900">{{ rupiah($method['total']) }}</span>
                </div>
            </div>
        </div>
    </div>

    @if (auth()->user()->isAdmin())
        <div class="card mt-4 overflow-hidden">
            <div class="card-header">
                <p class="card-title">Kinerja Petugas — {{ periode_id($from) }}</p>
                <a href="{{ route('reports.collectors', ['period' => $period]) }}" class="text-xs font-bold text-brand-700 hover:underline">Detail</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px]">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="table-th">Petugas</th>
                            <th class="table-th text-center">Nota Tunai</th>
                            <th class="table-th text-right">Tunai Tertagih</th>
                            <th class="table-th text-right">Komisi</th>
                            <th class="table-th text-right">Tunjangan</th>
                            <th class="table-th text-right">Total Hak</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($collectorRecaps as $row)
                            <tr class="table-row">
                                <td class="table-td">
                                    <div class="flex items-center gap-2.5">
                                        <x-avatar :name="$row['collector']->name" size="sm" color="orange" />
                                        <span class="text-xs font-bold text-slate-800">{{ $row['collector']->name }}</span>
                                    </div>
                                </td>
                                <td class="table-td text-center text-xs">{{ $row['recap']['cash_transactions'] }}</td>
                                <td class="table-td text-right text-xs font-semibold">{{ rupiah($row['recap']['cash_total']) }}</td>
                                <td class="table-td text-right text-xs font-semibold text-accent-700">{{ rupiah($row['recap']['commission']) }}</td>
                                <td class="table-td text-right text-xs font-semibold text-emerald-700">{{ rupiah($row['recap']['allowance']) }}</td>
                                <td class="table-td text-right font-extrabold text-slate-900">{{ rupiah($row['recap']['commission'] + $row['recap']['allowance']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card mt-4 overflow-hidden">
        <div class="card-header">
            <p class="card-title">Mutasi Kas Terakhir</p>
            <a href="{{ route('reports.cashflow', ['from' => $from, 'to' => $to]) }}" class="text-xs font-bold text-brand-700 hover:underline">Lihat semua</a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px]">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Tanggal</th>
                        <th class="table-th">Kategori</th>
                        <th class="table-th">Keterangan</th>
                        <th class="table-th text-center">Tipe</th>
                        <th class="table-th text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recentLedger as $ledger)
                        <tr class="table-row">
                            <td class="table-td text-xs">{{ tanggal_id($ledger->transaction_date, true) }}</td>
                            <td class="table-td text-xs font-semibold text-slate-700">{{ $ledger->category }}</td>
                            <td class="table-td"><p class="max-w-sm truncate text-xs text-slate-600">{{ $ledger->description }}</p></td>
                            <td class="table-td text-center">
                                <x-badge :color="$ledger->type === 'debit' ? 'emerald' : 'red'">{{ $ledger->type_label }}</x-badge>
                            </td>
                            <td class="table-td text-right font-bold {{ $ledger->type === 'debit' ? 'text-emerald-700' : 'text-brand-700' }}">
                                {{ $ledger->type === 'debit' ? '+' : '-' }} {{ rupiah($ledger->amount) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty title="Belum ada mutasi" message="Mutasi kas akan muncul setelah ada pembayaran atau pengeluaran." icon="calculator" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
