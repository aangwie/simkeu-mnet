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
                <div class="min-w-0 lg:col-span-2">
                    <div class="card overflow-hidden">
                        <div class="card-header flex-col items-stretch gap-3 sm:flex-row sm:items-center">
                            <div class="min-w-0">
                                <p class="card-title">Transaksi Tunai Belum Disetor</p>
                                <p class="mt-0.5 text-[11px] text-slate-500">Centang transaksi yang uang fisiknya Anda serahkan ke admin.</p>
                            </div>

                            <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                                <div class="relative w-full sm:w-60" data-datatable-search-wrap>
                                    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-9 place-items-center text-slate-400">
                                        <x-icon name="search" class="h-4 w-4" />
                                    </span>
                                    <input id="deposit-payment-search" type="text" data-datatable-search
                                        placeholder="Cari pelanggan / tagihan..." autocomplete="off" spellcheck="false"
                                        inputmode="search" aria-label="Cari transaksi tunai"
                                        class="input input-sm pl-9 pr-9">
                                    <button type="button" data-datatable-clear
                                        class="absolute inset-y-0 right-0 hidden w-9 place-items-center text-slate-400 transition hover:text-brand-600"
                                        aria-label="Hapus pencarian">
                                        <x-icon name="x" class="h-4 w-4" />
                                    </button>
                                    <div data-datatable-suggestions
                                        class="absolute left-0 right-0 top-full z-30 mt-1 hidden max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-xl shadow-slate-900/10"></div>
                                </div>

                                <label class="flex shrink-0 cursor-pointer items-center gap-2 text-xs font-bold text-slate-600">
                                    <input type="checkbox" data-select-all
                                        class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                                    Pilih semua <span class="font-semibold text-slate-400">({{ $payments->count() }})</span>
                                </label>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full min-w-[760px]" data-datatable data-datatable-live="false"
                                data-datatable-page-size="10" data-search="#deposit-payment-search">
                                <thead class="bg-slate-50/80">
                                    <tr>
                                        <th class="table-th w-10"><span class="sr-only">Pilih</span></th>
                                        <th class="table-th">Tanggal Bayar</th>
                                        <th class="table-th">Pelanggan</th>
                                        <th class="table-th">Tagihan</th>
                                        <th class="table-th text-right">Nominal</th>
                                        <th class="table-th text-right">Komisi</th>
                                    </tr>
                                </thead>
                                <tbody data-datatable-body>
                                    @foreach ($payments as $payment)
                                        <tr class="table-row">
                                            <td class="table-td align-top">
                                                <input type="checkbox" name="payment_ids[]" value="{{ $payment->id }}"
                                                    data-amount="{{ (float) $payment->amount_paid }}"
                                                    @checked(in_array($payment->id, old('payment_ids', [])))
                                                    class="h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500"
                                                    aria-label="Pilih transaksi {{ $payment->invoice->invoice_number }}">
                                            </td>
                                            <td class="table-td">
                                                <p class="whitespace-nowrap text-xs font-bold text-slate-800">{{ tanggal_id($payment->paid_at) }}</p>
                                                <p class="text-[11px] text-slate-500">{{ $payment->paid_at->format('H:i') }} WIB</p>
                                            </td>
                                            <td class="table-td">
                                                <p class="truncate text-sm font-bold text-slate-800" data-datatable-label>{{ $payment->invoice->customer->name }}</p>
                                                <p class="truncate text-[11px] text-slate-500">{{ $payment->invoice->customer->customer_code }}</p>
                                            </td>
                                            <td class="table-td text-xs font-semibold text-slate-700">{{ $payment->invoice->invoice_number }}</td>
                                            <td class="table-td text-right font-extrabold text-slate-800">{{ rupiah($payment->amount_paid) }}</td>
                                            <td class="table-td text-right text-xs font-semibold text-accent-700">{{ rupiah($payment->commission_earned) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <div data-datatable-pagination></div>
                    </div>
                </div>

                <div class="min-w-0 space-y-4">
                    <div class="card lg:sticky lg:top-20">
                        <div class="card-header">
                            <p class="card-title">Ringkasan Setoran</p>
                        </div>
                        <div class="card-body space-y-4">
                            <div class="rounded-xl bg-gradient-to-br from-brand-600 to-brand-800 p-4 text-white">
                                <p class="text-[11px] font-bold uppercase tracking-wider text-brand-100">Total dipilih</p>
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
