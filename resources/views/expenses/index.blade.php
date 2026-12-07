@extends('layouts.app')

@section('title', 'Pengeluaran Operasional')

@section('content')
    <x-page-header title="Pengeluaran Operasional" subtitle="Biaya bandwidth, listrik, alat jaringan, dan klaim lapangan" icon="credit-card">
        <x-slot:actions>
            <x-export-menu dataset="expenses" />
            <a href="{{ route('expenses.create') }}" class="btn-primary btn-sm">
                <x-icon name="plus" class="h-4 w-4" /> {{ auth()->user()->isAdmin() ? 'Catat Pengeluaran' : 'Ajukan Klaim' }}
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="card p-4">
            <p class="stat-label">Pengeluaran Disetujui</p>
            <p class="mt-1 text-lg font-extrabold text-brand-700">{{ rupiah($totals['approved']) }}</p>
            <p class="text-[11px] text-slate-500">Berdasarkan filter aktif</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Menunggu Persetujuan</p>
            <p class="mt-1 text-lg font-extrabold text-accent-600">{{ rupiah($totals['pending']) }}</p>
            <p class="text-[11px] text-slate-500">Klaim petugas</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Jumlah Catatan</p>
            <p class="mt-1 text-lg font-extrabold text-slate-900">{{ $totals['count'] }}</p>
            <p class="text-[11px] text-slate-500">Transaksi pengeluaran</p>
        </div>
    </div>

    <div class="card mt-4 mb-4">
        <form method="GET" class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach (['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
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
            <div>
                <label class="label" for="q">Cari</label>
                <x-datatable-search id="q" placeholder="Kode / keterangan" />
            </div>
            <div class="flex items-end gap-2">
                <button type="submit" class="btn-primary btn-sm"><x-icon name="search" class="h-4 w-4" /> Filter</button>
                <a href="{{ route('expenses.index') }}" class="btn-ghost btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
            <p class="text-xs font-bold text-slate-600">Daftar Pengeluaran</p>
            <x-datatable-status />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px]" data-datatable>
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Kode</th>
                        <th class="table-th">Tanggal</th>
                        <th class="table-th">Kategori</th>
                        <th class="table-th">Keterangan</th>
                        <th class="table-th">Diajukan</th>
                        <th class="table-th text-right">Nominal</th>
                        <th class="table-th text-center">Status</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody data-datatable-body>
                    @forelse ($expenses as $expense)
                        <tr class="table-row">
                            <td class="table-td text-xs font-bold text-slate-800">{{ $expense->expense_code }}</td>
                            <td class="table-td text-xs">{{ tanggal_id($expense->expense_date) }}</td>
                            <td class="table-td"><x-badge color="slate">{{ $expense->category }}</x-badge></td>
                            <td class="table-td">
                                <p class="max-w-xs truncate text-xs text-slate-600" title="{{ $expense->description }}">{{ $expense->description ?: '-' }}</p>
                            </td>
                            <td class="table-td text-xs">{{ $expense->requester?->name ?? '-' }}</td>
                            <td class="table-td text-right font-extrabold text-slate-800">{{ rupiah($expense->amount) }}</td>
                            <td class="table-td text-center"><x-badge :color="$expense->status_color" dot>{{ $expense->status_label }}</x-badge></td>
                            <td class="table-td">
                                <div class="flex items-center justify-end gap-1">
                                    @if (auth()->user()->isAdmin() && $expense->status === 'pending')
                                        <form method="POST" action="{{ route('expenses.approve', $expense) }}">
                                            @csrf
                                            <button type="submit" class="btn-emerald btn-sm">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('expenses.reject', $expense) }}"
                                            data-confirm="Tolak klaim {{ $expense->expense_code }}?">
                                            @csrf
                                            <button type="submit" class="btn-danger btn-sm">Tolak</button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-slate-400">{{ $expense->approver?->name ? 'oleh ' . $expense->approver->name : '-' }}</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty title="Belum ada pengeluaran" message="Catat biaya operasional agar laporan laba/rugi akurat." icon="credit-card" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div data-datatable-pagination>
            {{ $expenses->links() }}
        </div>
    </div>
@endsection
