@extends('layouts.app')

@section('title', 'Detail Tagihan')

@section('content')
    <x-page-header :title="$invoice->invoice_number" :subtitle="$invoice->customer->name . ' · Periode ' . $invoice->period_label" icon="document">
        <x-slot:actions>
            <a href="{{ route('invoices.index') }}" class="btn-outline btn-sm">Kembali</a>
            @if ($invoice->status !== 'paid')
                <a href="{{ route('payments.create', ['invoice' => $invoice->id]) }}" class="btn-accent btn-sm">
                    <x-icon name="plus" class="h-4 w-4" /> Catat Pembayaran
                </a>
            @endif
            <button type="button" onclick="window.print()" class="btn-outline btn-sm no-print">
                <x-icon name="printer" class="h-4 w-4" /> Cetak
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <p class="card-title">Rincian Tagihan</p>
                <x-badge :color="$invoice->status_color" dot>{{ $invoice->status_label }}</x-badge>
            </div>
            <div class="card-body">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="stat-label">Pelanggan</p>
                        <p class="mt-1 text-sm font-bold text-slate-800">{{ $invoice->customer->name }}</p>
                        <p class="text-xs text-slate-500">{{ $invoice->customer->customer_code }}</p>
                        <p class="text-xs text-slate-500">{{ $invoice->customer->phone ?: '-' }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $invoice->customer->address ?: '' }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Wilayah & Petugas</p>
                        <p class="mt-1 text-sm font-bold text-slate-800">{{ $invoice->customer->area ?: 'Tanpa wilayah' }}</p>
                        <p class="text-xs text-slate-500">Petugas: {{ $invoice->customer->collector?->name ?? 'Belum ditentukan' }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Periode</p>
                        <p class="mt-1 text-sm font-bold text-slate-800">{{ $invoice->period_label }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Jatuh Tempo</p>
                        <p class="mt-1 text-sm font-bold {{ $invoice->is_overdue ? 'text-brand-700' : 'text-slate-800' }}">
                            {{ tanggal_id($invoice->due_date) }}
                            @if ($invoice->is_overdue)
                                <span class="ml-1 text-[10px] font-bold uppercase text-brand-600">(terlambat)</span>
                            @endif
                        </p>
                    </div>
                </div>

                <div class="mt-5 grid gap-3 sm:grid-cols-3">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <p class="stat-label">Nominal Tagihan</p>
                        <p class="mt-1 text-lg font-extrabold text-slate-900">{{ rupiah($invoice->amount) }}</p>
                    </div>
                    <div class="rounded-xl bg-emerald-50 p-4">
                        <p class="stat-label text-emerald-700">Sudah Dibayar</p>
                        <p class="mt-1 text-lg font-extrabold text-emerald-700">{{ rupiah($invoice->paid_amount) }}</p>
                    </div>
                    <div class="rounded-xl bg-brand-50 p-4">
                        <p class="stat-label text-brand-700">Sisa Tagihan</p>
                        <p class="mt-1 text-lg font-extrabold text-brand-700">{{ rupiah($invoice->remaining_amount) }}</p>
                    </div>
                </div>

                <x-progress class="mt-4" :value="$invoice->paid_amount" :max="max(1, (float) $invoice->amount)" color="emerald" />
                <p class="mt-1 text-[11px] text-slate-500">
                    {{ number_format(percent($invoice->paid_amount, max(1, (float) $invoice->amount)), 1, ',', '.') }}% dari total tagihan sudah dibayar.
                </p>
            </div>
        </div>

        <div class="space-y-4">
            <div class="card">
                <div class="card-header">
                    <p class="card-title">Aksi Cepat</p>
                </div>
                <div class="card-body space-y-2">
                    @if ($invoice->status !== 'paid')
                        <a href="{{ route('payments.create', ['invoice' => $invoice->id]) }}" class="btn-accent w-full">
                            <x-icon name="wallet" class="h-4 w-4" /> Catat Pembayaran
                        </a>
                    @endif
                    <a href="{{ route('customers.show', $invoice->customer) }}" class="btn-outline w-full">
                        <x-icon name="user-circle" class="h-4 w-4" /> Profil Pelanggan
                    </a>

                    @if (auth()->user()->isAdmin() && ! $invoice->payments->count())
                        <form method="POST" action="{{ route('invoices.destroy', $invoice) }}"
                            data-confirm="Hapus tagihan {{ $invoice->invoice_number }}?">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-danger w-full">
                                <x-icon name="trash" class="h-4 w-4" /> Hapus Tagihan
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <div class="rounded-2xl border border-slate-200 bg-white p-4 text-xs text-slate-600">
                <p class="font-bold text-slate-800">Catatan</p>
                <p class="mt-1">Tagihan yang sudah memiliki pembayaran tidak dapat dihapus. Batalkan pembayaran terlebih dahulu bila terjadi kesalahan input.</p>
            </div>
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="card-header">
            <p class="card-title">Riwayat Pembayaran Tagihan</p>
            <span class="text-xs text-slate-500">{{ $invoice->payments->count() }} transaksi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px]">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Tanggal</th>
                        <th class="table-th">Metode</th>
                        <th class="table-th">Dicatat Oleh</th>
                        <th class="table-th">Setoran</th>
                        <th class="table-th text-right">Nominal</th>
                        <th class="table-th text-right">Komisi</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoice->payments as $payment)
                        <tr class="table-row">
                            <td class="table-td text-xs">{{ tanggal_id($payment->paid_at, true) }}</td>
                            <td class="table-td"><x-badge :color="$payment->method_color">{{ $payment->method_label }}</x-badge></td>
                            <td class="table-td text-xs">{{ $payment->collector->name }}</td>
                            <td class="table-td">
                                @if ($payment->deposit)
                                    <a href="{{ route('deposits.show', $payment->deposit) }}" class="text-xs font-semibold text-brand-700 hover:underline">
                                        {{ $payment->deposit->deposit_code }}
                                    </a>
                                    <x-badge :color="$payment->deposit->status_color" class="ml-1">{{ $payment->deposit->status_label }}</x-badge>
                                @else
                                    <x-badge color="slate">Belum disetor</x-badge>
                                @endif
                            </td>
                            <td class="table-td text-right font-bold text-slate-800">{{ rupiah($payment->amount_paid) }}</td>
                            <td class="table-td text-right text-xs text-accent-700">{{ rupiah($payment->commission_earned) }}</td>
                            <td class="table-td text-right">
                                <a href="{{ route('payments.show', $payment) }}" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" title="Detail pembayaran">
                                    <x-icon name="eye" class="h-4 w-4" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty title="Belum ada pembayaran" message="Tagihan ini belum dibayar sama sekali." icon="wallet" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($invoice->payments->count())
                    <tfoot class="border-t border-slate-200 bg-slate-50/60">
                        <tr>
                            <td colspan="4" class="table-td text-right text-xs font-bold uppercase tracking-wide text-slate-500">Total</td>
                            <td class="table-td text-right font-extrabold text-slate-900">{{ rupiah($invoice->paid_amount) }}</td>
                            <td class="table-td text-right font-bold text-accent-700">{{ rupiah($invoice->payments->sum('commission_earned')) }}</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
