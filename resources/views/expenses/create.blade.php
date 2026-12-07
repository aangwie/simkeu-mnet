@extends('layouts.app')

@section('title', auth()->user()->isAdmin() ? 'Catat Pengeluaran' : 'Ajukan Klaim')

@section('content')
    <x-page-header :title="auth()->user()->isAdmin() ? 'Catat Pengeluaran' : 'Ajukan Klaim Pengeluaran'"
        :subtitle="auth()->user()->isAdmin() ? 'Pengeluaran langsung mengurangi kas utama' : 'Klaim akan ditinjau admin sebelum dibayarkan'"
        icon="credit-card">
        <x-slot:actions>
            <a href="{{ route('expenses.index') }}" class="btn-outline btn-sm">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <p class="card-title">Formulir Pengeluaran</p>
            </div>
            <form method="POST" action="{{ route('expenses.store') }}" class="card-body space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="label" for="expense_date">Tanggal <span class="text-brand-600">*</span></label>
                        <input id="expense_date" type="date" name="expense_date" value="{{ old('expense_date', now()->toDateString()) }}" required class="input">
                    </div>
                    <div>
                        <label class="label" for="amount">Nominal (Rp) <span class="text-brand-600">*</span></label>
                        <input id="amount" type="number" name="amount" min="1" step="1000" value="{{ old('amount') }}" required class="input" placeholder="0">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="category">Kategori <span class="text-brand-600">*</span></label>
                        <select id="category" name="category" required class="select">
                            <option value="">Pilih kategori...</option>
                            @foreach ($categories as $value => $label)
                                <option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label" for="description">Keterangan</label>
                        <textarea id="description" name="description" rows="4" class="input" placeholder="Rincian pengeluaran, nomor nota, atau tujuan pembayaran">{{ old('description') }}</textarea>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <a href="{{ route('expenses.index') }}" class="btn-outline btn-sm">Batal</a>
                    <button type="submit" class="btn-primary btn-sm">
                        <x-icon name="check" class="h-4 w-4" /> {{ auth()->user()->isAdmin() ? 'Simpan Pengeluaran' : 'Ajukan Klaim' }}
                    </button>
                </div>
            </form>
        </div>

        <div class="space-y-4">
            <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs text-slate-600">
                <p class="font-bold text-slate-800">Kategori umum</p>
                <ul class="mt-2 space-y-1.5">
                    <li><span class="font-semibold text-slate-700">Bandwidth</span> — biaya langganan internet upstream.</li>
                    <li><span class="font-semibold text-slate-700">Listrik</span> — token atau tagihan daya perangkat jaringan.</li>
                    <li><span class="font-semibold text-slate-700">Alat Jaringan</span> — ONT, kabel, switch, konektor.</li>
                    <li><span class="font-semibold text-slate-700">Transport</span> — bensin dan transport petugas.</li>
                </ul>
            </div>

            @if (auth()->user()->isAdmin())
                <div class="rounded-2xl border border-brand-200 bg-brand-50 p-4 text-xs text-brand-800">
                    <p class="flex items-center gap-2 font-bold"><x-icon name="warning" class="h-4 w-4" /> Penting</p>
                    <p class="mt-1">Pengeluaran yang Anda catat langsung berstatus <span class="font-bold">disetujui</span> dan mengurangi kas utama.</p>
                </div>
            @else
                <div class="rounded-2xl border border-accent-200 bg-accent-50 p-4 text-xs text-accent-800">
                    <p class="flex items-center gap-2 font-bold"><x-icon name="clock" class="h-4 w-4" /> Menunggu persetujuan</p>
                    <p class="mt-1">Klaim Anda akan berstatus menunggu hingga admin menyetujui. Setelah disetujui, biaya dicatat sebagai pengeluaran kas utama.</p>
                </div>
            @endif
        </div>
    </div>
@endsection
