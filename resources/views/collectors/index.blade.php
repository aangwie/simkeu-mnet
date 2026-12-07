@extends('layouts.app')

@section('title', 'Data Petugas')

@section('content')
    <x-page-header title="Data Petugas" subtitle="Kelola akun kolektor, skema komisi, dan tunjangan" icon="user-circle">
        <x-slot:actions>
            <a href="{{ route('collectors.create') }}" class="btn-primary btn-sm">
                <x-icon name="plus" class="h-4 w-4" /> Tambah Petugas
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($collectors as $row)
            @php $collector = $row['collector']; @endphp
            <div class="card overflow-hidden">
                <div class="border-b border-slate-100 bg-gradient-to-br from-brand-50 to-white p-4">
                    <div class="flex items-start gap-3">
                        <x-avatar :name="$collector->name" size="lg" color="orange" />
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-extrabold text-slate-900">{{ $collector->name }}</p>
                            <p class="truncate text-[11px] text-slate-500">{{ $collector->email }}</p>
                            <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                @if ($collector->is_active)
                                    <x-badge color="emerald" dot>Aktif</x-badge>
                                @else
                                    <x-badge color="slate">Nonaktif</x-badge>
                                @endif
                                <x-badge color="orange">
                                    {{ $collector->commission_type === 'fixed'
                                        ? rupiah($collector->commission_value) . '/nota'
                                        : number_format((float) $collector->commission_value, 1, ',', '.') . '%' }}
                                </x-badge>
                                @if ($collector->can_claim_expense)
                                    <x-badge color="blue">Boleh klaim</x-badge>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-2 gap-3 p-4">
                    <div>
                        <p class="stat-label">Pelanggan</p>
                        <p class="mt-0.5 text-base font-extrabold text-slate-900">{{ $collector->customers_count }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Nota Bulan Ini</p>
                        <p class="mt-0.5 text-base font-extrabold text-slate-900">{{ $row['transactions_month'] }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Kas di Tangan</p>
                        <p class="mt-0.5 text-sm font-extrabold {{ $row['cash_in_hand'] > 0 ? 'text-brand-700' : 'text-slate-400' }}">{{ rupiah($row['cash_in_hand']) }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Setoran Pending</p>
                        <p class="mt-0.5 text-sm font-extrabold text-accent-600">{{ rupiah($row['pending_deposit']) }}</p>
                    </div>
                    <div class="col-span-2 rounded-lg bg-emerald-50 px-3 py-2">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-emerald-700">Komisi bulan ini</p>
                        <p class="text-sm font-extrabold text-emerald-700">{{ rupiah($row['commission_month']) }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-2 border-t border-slate-100 p-4">
                    <a href="{{ route('collectors.edit', $collector) }}" class="btn-outline btn-sm flex-1">
                        <x-icon name="pencil" class="h-4 w-4" /> Ubah
                    </a>
                    <form method="POST" action="{{ route('collectors.destroy', $collector) }}"
                        data-confirm="Hapus atau nonaktifkan petugas {{ $collector->name }}?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger btn-sm" title="Hapus / nonaktifkan">
                            <x-icon name="trash" class="h-4 w-4" />
                        </button>
                    </form>
                </div>
            </div>
        @empty
            <div class="card md:col-span-2 xl:col-span-3">
                <x-empty title="Belum ada petugas" message="Tambahkan akun petugas kolektor untuk mulai menagih." icon="users">
                    <a href="{{ route('collectors.create') }}" class="btn-primary btn-sm">Tambah Petugas</a>
                </x-empty>
            </div>
        @endforelse
    </div>

    <div class="mt-4 rounded-2xl border border-slate-200 bg-white p-4 text-xs text-slate-600">
        <p class="font-bold text-slate-800">Catatan penghapusan</p>
        <p class="mt-1">Petugas yang sudah memiliki riwayat transaksi tidak dihapus permanen, melainkan dinonaktifkan agar data keuangan tetap utuh.</p>
    </div>
@endsection
