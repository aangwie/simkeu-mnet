@extends('layouts.app')

@section('title', 'Setoran Kas')

@section('content')
    <x-page-header title="Setoran Kas Petugas" subtitle="Pengajuan dan verifikasi setoran tunai petugas ke kas utama" icon="deposit">
        <x-slot:actions>
            <x-export-menu dataset="deposits" />
            @if (auth()->user()->isPetugas())
                <a href="{{ route('deposits.create') }}" class="btn-emerald btn-sm">
                    <x-icon name="plus" class="h-4 w-4" /> Ajukan Setoran
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if (auth()->user()->isPetugas())
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="card p-4">
                <p class="stat-label">Kas di Tangan</p>
                <p class="mt-1 text-lg font-extrabold text-brand-700">{{ rupiah($cashInHand) }}</p>
                <p class="text-[11px] text-slate-500">Belum disetor</p>
            </div>
            <div class="card p-4">
                <p class="stat-label">Setoran Pending</p>
                <p class="mt-1 text-lg font-extrabold text-accent-600">{{ rupiah($pendingAmount) }}</p>
                <p class="text-[11px] text-slate-500">Menunggu verifikasi admin</p>
            </div>
            <div class="card p-4">
                <p class="stat-label">Total Setoran Terverifikasi</p>
                <p class="mt-1 text-lg font-extrabold text-emerald-600">{{ rupiah($totals['verified']) }}</p>
                <p class="text-[11px] text-slate-500">Sepanjang waktu</p>
            </div>
        </div>
    @else
        <div class="grid gap-3 sm:grid-cols-3">
            <div class="card p-4">
                <p class="stat-label">Menunggu Verifikasi</p>
                <p class="mt-1 text-lg font-extrabold text-accent-600">{{ rupiah($totals['pending']) }}</p>
                <p class="text-[11px] text-slate-500">Cek fisik uang lalu verifikasi</p>
            </div>
            <div class="card p-4">
                <p class="stat-label">Sudah Diverifikasi</p>
                <p class="mt-1 text-lg font-extrabold text-emerald-600">{{ rupiah($totals['verified']) }}</p>
                <p class="text-[11px] text-slate-500">Masuk kas utama</p>
            </div>
            <div class="card p-4">
                <p class="stat-label">Jumlah Setoran</p>
                <p class="mt-1 text-lg font-extrabold text-slate-900">{{ $totals['count'] }}</p>
                <p class="text-[11px] text-slate-500">Seluruh riwayat</p>
            </div>
        </div>
    @endif

    <div class="card mt-4 mb-4">
        <form method="GET" class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
            <div>
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach (['pending' => 'Menunggu Verifikasi', 'verified' => 'Terverifikasi', 'rejected' => 'Ditolak'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            @if (auth()->user()->isAdmin())
                <div>
                    <label class="label" for="collector">Petugas</label>
                    <select id="collector" name="collector" class="select">
                        <option value="">Semua petugas</option>
                        @foreach ($collectors as $collector)
                            <option value="{{ $collector->id }}" @selected((string) request('collector') === (string) $collector->id)>{{ $collector->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif

            <div class="sm:col-span-2">
                <label class="label" for="q">Cari</label>
                <x-datatable-search id="q" placeholder="Kode setoran / nama petugas" />
            </div>

            <div class="flex items-end gap-2">
                <button type="submit" class="btn-primary btn-sm">
                    <x-icon name="search" class="h-4 w-4" /> Filter
                </button>
                <a href="{{ route('deposits.index') }}" class="btn-ghost btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
            <p class="text-xs font-bold text-slate-600">Daftar Setoran</p>
            <x-datatable-status />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px]" data-datatable>
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Kode Setoran</th>
                        @if (auth()->user()->isAdmin())
                            <th class="table-th">Petugas</th>
                        @endif
                        <th class="table-th">Tanggal Setor</th>
                        <th class="table-th text-center">Jumlah Nota</th>
                        <th class="table-th text-right">Nominal</th>
                        <th class="table-th text-center">Status</th>
                        <th class="table-th">Verifikator</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody data-datatable-body>
                    @forelse ($deposits as $deposit)
                        <tr class="table-row">
                            <td class="table-td">
                                <a href="{{ route('deposits.show', $deposit) }}" class="text-xs font-bold text-slate-800 hover:text-brand-700">{{ $deposit->deposit_code }}</a>
                            </td>
                            @if (auth()->user()->isAdmin())
                                <td class="table-td">
                                    <div class="flex items-center gap-2">
                                        <x-avatar :name="$deposit->collector->name" size="sm" color="orange" />
                                        <span class="text-xs font-semibold text-slate-700">{{ $deposit->collector->name }}</span>
                                    </div>
                                </td>
                            @endif
                            <td class="table-td">
                                <p class="text-xs font-semibold text-slate-700">{{ tanggal_id($deposit->deposited_at) }}</p>
                                <p class="text-[11px] text-slate-500">{{ $deposit->deposited_at->format('H:i') }} WIB</p>
                            </td>
                            <td class="table-td text-center text-xs font-semibold">{{ $deposit->payments_count }}</td>
                            <td class="table-td text-right font-extrabold text-slate-800">{{ rupiah($deposit->total_cash_amount) }}</td>
                            <td class="table-td text-center">
                                <x-badge :color="$deposit->status_color" dot>{{ $deposit->status_label }}</x-badge>
                            </td>
                            <td class="table-td text-xs">{{ $deposit->verifier?->name ?? '-' }}</td>
                            <td class="table-td text-right">
                                <a href="{{ route('deposits.show', $deposit) }}" class="btn-outline btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty title="Belum ada setoran" message="Setoran tunai petugas akan tampil di sini." icon="deposit" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div data-datatable-pagination>
            {{ $deposits->links() }}
        </div>
    </div>
@endsection
