@extends('layouts.app')

@section('title', 'Audit Setoran')

@section('content')
    <x-page-header title="Audit Setoran" subtitle="Rekonsiliasi uang tunai petugas dengan setoran yang diverifikasi" icon="shield">
        <x-slot:actions>
            <x-export-menu dataset="audit" />
            <a href="{{ route('deposits.index') }}" class="btn-outline btn-sm">Data Setoran</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-5">
        <div class="card p-4">
            <p class="stat-label">Tunai Tertagih</p>
            <p class="mt-1 text-base font-extrabold text-slate-900">{{ rupiah($totals['collected']) }}</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Setoran Terverifikasi</p>
            <p class="mt-1 text-base font-extrabold text-emerald-600">{{ rupiah($totals['verified_deposit']) }}</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Setoran Pending</p>
            <p class="mt-1 text-base font-extrabold text-accent-600">{{ rupiah($totals['pending_deposit']) }}</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Kas di Tangan</p>
            <p class="mt-1 text-base font-extrabold text-brand-700">{{ rupiah($totals['cash_in_hand']) }}</p>
        </div>
        <div class="card p-4 {{ abs($totals['difference']) > 0.01 ? 'ring-2 ring-brand-200' : '' }}">
            <p class="stat-label">Selisih Audit</p>
            <p class="mt-1 text-base font-extrabold {{ abs($totals['difference']) > 0.01 ? 'text-brand-700' : 'text-emerald-600' }}">
                {{ rupiah($totals['difference']) }}
            </p>
        </div>
    </div>

    <div class="card mt-4 mb-4">
        <form method="GET" class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="label" for="from">Dari Tanggal</label>
                <input id="from" type="date" name="from" value="{{ $from }}" class="input">
            </div>
            <div>
                <label class="label" for="to">Sampai Tanggal</label>
                <input id="to" type="date" name="to" value="{{ $to }}" class="input">
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-primary btn-sm"><x-icon name="search" class="h-4 w-4" /> Filter</button>
                <a href="{{ route('reports.audit') }}" class="btn-ghost btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="card-header">
            <div>
                <p class="card-title">Rekonsiliasi per Petugas</p>
                <p class="mt-0.5 text-xs text-slate-500">Selisih = nominal setoran terverifikasi &minus; total transaksi terlampir. Nilai ideal 0.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <div class="w-full sm:w-56">
                    <x-datatable-search id="q" placeholder="Cari nama petugas" />
                </div>
                <x-datatable-status />
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px]" data-datatable>
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Petugas</th>
                        <th class="table-th text-center">Pelanggan</th>
                        <th class="table-th text-right">Tunai Tertagih</th>
                        <th class="table-th text-right">Setoran Verified</th>
                        <th class="table-th text-right">Transaksi Terlampir</th>
                        <th class="table-th text-right">Setoran Pending</th>
                        <th class="table-th text-right">Kas di Tangan</th>
                        <th class="table-th text-right">Selisih</th>
                    </tr>
                </thead>
                <tbody data-datatable-body>
                    @forelse ($rows as $row)
                        <tr class="table-row">
                            <td class="table-td">
                                <div class="flex items-center gap-2.5">
                                    <x-avatar :name="$row['collector']->name" size="sm" color="orange" />
                                    <div class="min-w-0">
                                        <p class="truncate text-xs font-bold text-slate-800">{{ $row['collector']->name }}</p>
                                        <p class="truncate text-[11px] text-slate-500">{{ $row['pending_count'] }} setoran pending</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td text-center text-xs">{{ $row['customers_count'] }}</td>
                            <td class="table-td text-right text-xs font-semibold">{{ rupiah($row['collected']) }}</td>
                            <td class="table-td text-right text-xs font-semibold text-emerald-700">{{ rupiah($row['verified_deposit']) }}</td>
                            <td class="table-td text-right text-xs text-slate-600">{{ rupiah($row['linked_payments']) }}</td>
                            <td class="table-td text-right text-xs font-semibold text-accent-700">{{ rupiah($row['pending_deposit']) }}</td>
                            <td class="table-td text-right text-xs font-semibold text-brand-700">{{ rupiah($row['cash_in_hand']) }}</td>
                            <td class="table-td text-right">
                                @if (abs($row['difference']) < 0.01)
                                    <x-badge color="emerald" dot>Cocok</x-badge>
                                @else
                                    <x-badge color="red" dot>{{ rupiah($row['difference']) }}</x-badge>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty title="Belum ada petugas" message="Audit akan tersedia setelah petugas memiliki transaksi." icon="users" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($rows->count())
                    <tfoot class="border-t border-slate-200 bg-slate-50/60">
                        <tr>
                            <td colspan="2" class="table-td text-right text-xs font-bold uppercase tracking-wide text-slate-500">Total</td>
                            <td class="table-td text-right font-extrabold text-slate-900">{{ rupiah($totals['collected']) }}</td>
                            <td class="table-td text-right font-extrabold text-emerald-700">{{ rupiah($totals['verified_deposit']) }}</td>
                            <td class="table-td"></td>
                            <td class="table-td text-right font-extrabold text-accent-700">{{ rupiah($totals['pending_deposit']) }}</td>
                            <td class="table-td text-right font-extrabold text-brand-700">{{ rupiah($totals['cash_in_hand']) }}</td>
                            <td class="table-td text-right font-extrabold {{ abs($totals['difference']) > 0.01 ? 'text-brand-700' : 'text-emerald-700' }}">{{ rupiah($totals['difference']) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 text-xs text-slate-600">
        <p class="font-bold text-slate-800">Cara membaca audit</p>
        <ul class="mt-2 list-inside list-disc space-y-1">
            <li><span class="font-semibold">Tunai tertagih</span> adalah total pembayaran tunai yang dicatat petugas pada periode filter.</li>
            <li><span class="font-semibold">Kas di tangan</span> adalah uang tunai yang belum disetor atau setorannya ditolak.</li>
            <li><span class="font-semibold">Selisih</span> muncul bila nominal setoran berbeda dengan total transaksi yang dilampirkan. Segera periksa bila tidak nol.</li>
        </ul>
    </div>
@endsection
