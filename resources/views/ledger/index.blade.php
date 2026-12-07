@extends('layouts.app')

@section('title', 'Buku Kas')

@section('content')
    <x-page-header title="Buku Kas Utama" subtitle="Seluruh mutasi kas masuk dan keluar milik admin" icon="calculator">
        <x-slot:actions>
            <x-export-menu dataset="ledgers" />
            <a href="{{ route('reports.cashflow', ['from' => $from, 'to' => $to]) }}" class="btn-outline btn-sm">Arus Kas</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="card p-4">
            <p class="stat-label">Kas Masuk</p>
            <p class="mt-1 text-lg font-extrabold text-emerald-600">{{ rupiah($income) }}</p>
            <p class="text-[11px] text-slate-500">Periode filter</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Kas Keluar</p>
            <p class="mt-1 text-lg font-extrabold text-brand-700">{{ rupiah($expense) }}</p>
            <p class="text-[11px] text-slate-500">Periode filter</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Saldo Periode</p>
            <p class="mt-1 text-lg font-extrabold {{ $income - $expense >= 0 ? 'text-emerald-600' : 'text-brand-700' }}">{{ rupiah($income - $expense) }}</p>
            <p class="text-[11px] text-slate-500">Masuk &minus; keluar</p>
        </div>
    </div>

    <div class="card mt-4 mb-4">
        <form method="GET" class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-6">
            <div>
                <label class="label" for="from">Dari</label>
                <input id="from" type="date" name="from" value="{{ $from }}" class="input">
            </div>
            <div>
                <label class="label" for="to">Sampai</label>
                <input id="to" type="date" name="to" value="{{ $to }}" class="input">
            </div>
            <div>
                <label class="label" for="type">Tipe</label>
                <select id="type" name="type" class="select">
                    <option value="">Semua</option>
                    <option value="debit" @selected(request('type') === 'debit')>Masuk</option>
                    <option value="credit" @selected(request('type') === 'credit')>Keluar</option>
                </select>
            </div>
            <div>
                <label class="label" for="category">Kategori</label>
                <select id="category" name="category" class="select">
                    <option value="">Semua</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="lg:col-span-2">
                <label class="label" for="q">Cari keterangan</label>
                <x-datatable-search id="q" placeholder="Keterangan / kategori" />
            </div>
            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-6">
                <button type="submit" class="btn-primary btn-sm"><x-icon name="search" class="h-4 w-4" /> Filter</button>
                <a href="{{ route('ledger.index') }}" class="btn-ghost btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
            <p class="text-xs font-bold text-slate-600">Mutasi Buku Kas</p>
            <x-datatable-status />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px]" data-datatable>
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Tanggal</th>
                        <th class="table-th">Kategori</th>
                        <th class="table-th">Keterangan</th>
                        <th class="table-th">Referensi</th>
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
                            <td class="table-td text-[11px] text-slate-500">
                                {{ $ledger->reference_type ? class_basename($ledger->reference_type) : '-' }} #{{ $ledger->reference_id ?? '-' }}
                            </td>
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
                            <td colspan="7">
                                <x-empty title="Buku kas kosong" message="Belum ada mutasi pada rentang tanggal ini." icon="calculator" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div data-datatable-pagination>
            {{ $ledgers->links() }}
        </div>
    </div>
@endsection
