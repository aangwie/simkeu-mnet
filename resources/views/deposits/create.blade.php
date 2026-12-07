@extends('layouts.app')

@section('title', 'Ajukan Setoran')

@section('content')
    <x-page-header title="Ajukan Setoran Tunai" subtitle="Pilih transaksi tunai yang akan disetorkan ke admin" icon="deposit">
        <x-slot:actions>
            <a href="{{ route('deposits.index') }}" class="btn-outline btn-sm">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    @if ($payments->isEmpty())
        <div class="card">
            <x-empty title="Tidak ada tunai untuk disetor" message="Semua pembayaran tunai Anda sudah disetor atau sedang menunggu verifikasi." icon="check">
                <a href="{{ route('payments.create') }}" class="btn-accent btn-sm">Catat Pembayaran</a>
            </x-empty>
        </div>
    @else
        <form method="POST" action="{{ route('deposits.store') }}" data-deposit-form>
            @csrf

            <div class="grid gap-4 lg:grid-cols-3">
                <div class="card overflow-hidden lg:col-span-2">
                    <div class="card-header">
                        <div>
                            <p class="card-title">Transaksi Tunai Belum Disetor</p>
                            <p class="mt-0.5 text-xs text-slate-500">Centang transaksi yang uang fisiknya Anda serahkan ke admin.</p>
                        </div>
                        <label class="flex items-center gap-2 text-xs font-bold text-slate-600">
                            <input type="checkbox" data-select-all class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                            Pilih semua
                        </label>
                    </div>

                    <div class="max-h-[60vh] divide-y divide-slate-100 overflow-y-auto">
                        @foreach ($payments as $payment)
                            <label class="flex cursor-pointer items-center gap-3 px-5 py-3 transition hover:bg-slate-50">
                                <input type="checkbox" name="payment_ids[]" value="{{ $payment->id }}" data-amount="{{ (float) $payment->amount_paid }}"
                                    class="h-4 w-4 shrink-0 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold text-slate-800">{{ $payment->invoice->customer->name }}</p>
                                    <p class="truncate text-[11px] text-slate-500">
                                        {{ $payment->invoice->invoice_number }} &middot; {{ tanggal_id($payment->paid_at, true) }}
                                    </p>
                                </div>
                                <div class="text-right">
                                    <p class="text-sm font-extrabold text-slate-800">{{ rupiah($payment->amount_paid) }}</p>
                                    <p class="text-[11px] text-accent-600">Komisi {{ rupiah($payment->commission_earned) }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </div>

                <div class="space-y-4">
                    <div class="card">
                        <div class="card-header">
                            <p class="card-title">Ringkasan Setoran</p>
                        </div>
                        <div class="card-body space-y-4">
                            <div class="rounded-xl bg-gradient-to-br from-brand-600 to-brand-800 p-4 text-white">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-brand-100">Total disetor</p>
                                <p class="mt-1 text-2xl font-extrabold" data-deposit-total>Rp 0</p>
                                <p class="mt-0.5 text-[11px] text-brand-100/80" data-deposit-count>0 transaksi dipilih</p>
                            </div>

                            <div>
                                <label class="label" for="deposited_at">Tanggal Setor</label>
                                <input id="deposited_at" type="datetime-local" name="deposited_at" value="{{ old('deposited_at', now()->format('Y-m-d\TH:i')) }}" class="input">
                            </div>

                            <div>
                                <label class="label" for="notes">Catatan</label>
                                <textarea id="notes" name="notes" rows="3" class="input" placeholder="Contoh: setoran penagihan Blok A">{{ old('notes') }}</textarea>
                            </div>

                            <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-3 text-[11px] text-emerald-800">
                                Setelah diajukan, saldo kas pegangan Anda akan terkunci sampai admin memverifikasi. Pastikan uang fisik sudah diserahkan.
                            </div>

                            <button type="submit" data-deposit-submit class="btn-emerald w-full" disabled>
                                <x-icon name="deposit" class="h-4 w-4" /> Ajukan Setoran
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </form>
    @endif
@endsection
