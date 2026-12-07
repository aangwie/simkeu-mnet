@extends('layouts.app')

@section('title', 'Arus Kas')

@section('content')
    <x-page-header title="Arus Kas" subtitle="Rincian mutasi kas utama masuk dan keluar" icon="arrow-down">
        <x-slot:actions>
            <x-export-menu dataset="cashflow" />
            <a href="{{ route('ledger.index', ['from' => $from, 'to' => $to]) }}" class="btn-outline btn-sm">Buku Kas</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="card p-4">
            <p class="stat-label">Kas Masuk</p>
            <p class="mt-1 text-lg font-extrabold text-emerald-600">{{ rupiah($summary['income']) }}</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Kas Keluar</p>
            <p class="mt-1 text-lg font-extrabold text-brand-700">{{ rupiah($summary['expense']) }}</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Selisih Bersih</p>
            <p class="mt-1 text-lg font-extrabold {{ $summary['net'] >= 0 ? 'text-emerald-600' : 'text-brand-700' }}">{{ rupiah($summary['net']) }}</p>
        </div>
    </div>

    <div class="card mt-4 mb-4">
        <form method="GET" class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="label" for="from">Dari Tanggal</label>
                <input id="from" type="date" name="from" value="{{ $from }}" class="input">
            </div>
            <div>
                <label class="label" for="to">Sampai Tanggal</label>
                <input id="to" type="date" name="to" value="{{ $to }}" class="input">
            </div>
            <div>
                <label class="label" for="type">Tipe</label>
                <select id="type" name="type" class="select">
                    <option value="">Semua tipe</option>
                    <option value="debit" @selected(request('type') === 'debit')>Kas Masuk</option>
                    <option value="credit" @selected(request('type') === 'credit')>Kas Keluar</option>
                </select>
            </div>
            <div>
                <label class="label" for="category">Kategori</label>
                <select id="category" name="category" class="select">
                    <option value="">Semua kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="sm:col-span-2">
                <label class="label" for="q">Cari</label>
                <x-datatable-search id="q" placeholder="Keterangan / kategori / pencatat" />
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-primary btn-sm"><x-icon name="search" class="h-4 w-4" /> Filter</button>
                <a href="{{ route('reports.cashflow') }}" class="btn-ghost btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
            <p class="text-xs font-bold text-slate-600">Mutasi Arus Kas</p>
            <div class="flex items-center gap-3">
                <label class="flex items-center gap-1.5 text-[11px] font-semibold text-slate-500">
                    Tampilkan
                    <select data-datatable-page-size
                        class="select h-8 w-auto min-w-[4.5rem] py-1 pr-8 text-xs font-bold text-slate-700"
                        aria-label="Jumlah baris per halaman">
                        @foreach ([10, 20, 50, 100] as $size)
                            <option value="{{ $size }}" @selected($size === 20)>{{ $size }}</option>
                        @endforeach
                    </select>
                    baris
                </label>
                <x-datatable-status />
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px]" data-datatable data-datatable-live="false" data-datatable-page-size="20">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Tanggal</th>
                        <th class="table-th">Kategori</th>
                        <th class="table-th">Keterangan</th>
                        <th class="table-th">Dicatat Oleh</th>
                        <th class="table-th text-center">Tipe</th>
                        <th class="table-th text-right">Nominal</th>
                    </tr>
                </thead>
                <tbody data-datatable-body>
                    @forelse ($ledgers as $ledger)
                        <tr class="table-row">
                            <td class="table-td text-xs">{{ tanggal_id($ledger->transaction_date, true) }}</td>
                            <td class="table-td text-xs font-semibold text-slate-700">{{ $ledger->category }}</td>
                            <td class="table-td"><p class="max-w-sm truncate text-xs text-slate-600" title="{{ $ledger->description }}">{{ $ledger->description }}</p></td>
                            <td class="table-td text-xs">{{ $ledger->creator?->name ?? 'Sistem' }}</td>
                            <td class="table-td text-center">
                                <x-badge :color="$ledger->type === 'debit' ? 'emerald' : 'red'">{{ $ledger->type_label }}</x-badge>
                            </td>
                            <td class="table-td text-right font-bold {{ $ledger->type === 'debit' ? 'text-emerald-700' : 'text-brand-700' }}">
                                {{ $ledger->type === 'debit' ? '+' : '-' }} {{ rupiah($ledger->amount) }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6">
                                <x-empty title="Tidak ada mutasi" message="Belum ada mutasi kas pada rentang tanggal ini." icon="calculator" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div data-datatable-pagination></div>
    </div>
@endsection
