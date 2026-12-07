@extends('layouts.app')

@section('title', 'Detail Pembayaran')

@section('content')
    <x-page-header title="Detail Pembayaran" :subtitle="'Tagihan ' . $payment->invoice->invoice_number" icon="wallet">
        <x-slot:actions>
            <a href="{{ route('payments.index') }}" class="btn-outline btn-sm">Kembali</a>
            <a href="{{ route('invoices.show', $payment->invoice) }}" class="btn-outline btn-sm">Lihat Tagihan</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <p class="card-title">Informasi Transaksi</p>
                <x-badge :color="$payment->method_color" dot>{{ $payment->method_label }}</x-badge>
            </div>
            <div class="card-body">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="stat-label">Pelanggan</p>
                        <p class="mt-1 text-sm font-bold text-slate-800">{{ $payment->invoice->customer->name }}</p>
                        <p class="text-xs text-slate-500">{{ $payment->invoice->customer->customer_code }}</p>
                        <p class="text-xs text-slate-500">{{ $payment->invoice->customer->area ?: '-' }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Tagihan</p>
                        <p class="mt-1 text-sm font-bold text-slate-800">{{ $payment->invoice->invoice_number }}</p>
                        <p class="text-xs text-slate-500">Periode {{ $payment->invoice->period_label }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Waktu Pembayaran</p>
                        <p class="mt-1 text-sm font-bold text-slate-800">{{ tanggal_id($payment->paid_at, true) }} WIB</p>
                    </div>
                    <div>
                        <p class="stat-label">Dicatat Oleh</p>
                        <p class="mt-1 text-sm font-bold text-slate-800">{{ $payment->collector->name }}</p>
                        <p class="text-xs text-slate-500">{{ $payment->collector->role_label }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Nominal</p>
                        <p class="mt-1 text-xl font-extrabold text-slate-900">{{ rupiah($payment->amount_paid) }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Komisi Petugas</p>
                        <p class="mt-1 text-xl font-extrabold text-accent-600">{{ rupiah($payment->commission_earned) }}</p>
                    </div>
                </div>

                <div class="mt-5 rounded-xl bg-slate-50 p-4">
                    <p class="stat-label">Status Uang</p>
                    @if ($payment->payment_method === 'cash_collector')
                        @if ($payment->deposit && $payment->deposit->status === 'verified')
                            <p class="mt-1 text-sm font-bold text-emerald-700">Sudah disetor dan diverifikasi admin melalui {{ $payment->deposit->deposit_code }}.</p>
                        @elseif ($payment->deposit && $payment->deposit->status === 'pending')
                            <p class="mt-1 text-sm font-bold text-accent-700">Sudah diajukan setor melalui {{ $payment->deposit->deposit_code }}, menunggu verifikasi admin.</p>
                        @else
                            <p class="mt-1 text-sm font-bold text-brand-700">Masih dipegang petugas (kas pegangan), belum disetor ke admin.</p>
                        @endif
                    @else
                        <p class="mt-1 text-sm font-bold text-emerald-700">Langsung masuk kas utama admin.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="space-y-4">
            <div class="card">
                <div class="card-header">
                    <p class="card-title">Bukti Pembayaran</p>
                </div>
                <div class="card-body">
                    @if ($payment->proof_image)
                        <a href="{{ asset($payment->proof_image) }}" target="_blank" rel="noopener" class="block overflow-hidden rounded-xl border border-slate-200">
                            <img src="{{ asset($payment->proof_image) }}" alt="Bukti pembayaran" class="h-48 w-full object-cover">
                        </a>
                        <p class="mt-2 text-center text-[11px] text-slate-500">Klik gambar untuk memperbesar.</p>
                    @else
                        <x-empty title="Tanpa bukti" message="Pembayaran ini tidak dilampiri bukti transfer." icon="document" />
                    @endif
                </div>
            </div>

            @if (auth()->user()->isAdmin())
                <div class="card">
                    <div class="card-header">
                        <p class="card-title">Zona Berbahaya</p>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('payments.destroy', $payment) }}"
                            data-confirm="Batalkan pembayaran {{ rupiah($payment->amount_paid) }} ini? Status tagihan akan dihitung ulang.">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger w-full">
                                <x-icon name="trash" class="h-4 w-4" /> Batalkan Pembayaran
                            </button>
                        </form>
                        <p class="mt-2 text-[11px] text-slate-500">Gunakan hanya untuk kesalahan input. Mutasi kas terkait akan dihapus.</p>
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection
