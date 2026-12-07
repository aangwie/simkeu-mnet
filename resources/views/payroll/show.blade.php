@extends('layouts.app')

@section('title', 'Detail Honor')

@section('content')
    <x-page-header :title="'Honor ' . $payroll->collector->name" :subtitle="'Periode ' . periode_id($payroll->period_month . '-01')" icon="banknotes">
        <x-slot:actions>
            <a href="{{ route('payroll.index', ['period' => $payroll->period_month]) }}" class="btn-outline btn-sm">Kembali</a>
            <button type="button" onclick="window.print()" class="btn-outline btn-sm no-print">
                <x-icon name="printer" class="h-4 w-4" /> Cetak
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <p class="card-title">Rincian Perhitungan</p>
                <x-badge :color="$payroll->status_color" dot>{{ $payroll->status_label }}</x-badge>
            </div>
            <div class="card-body">
                <div class="flex items-center gap-3 rounded-xl bg-slate-50 p-4">
                    <x-avatar :name="$payroll->collector->name" color="orange" />
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-extrabold text-slate-900">{{ $payroll->collector->name }}</p>
                        <p class="truncate text-xs text-slate-500">{{ $payroll->collector->email }}</p>
                    </div>
                    <div class="text-right text-xs text-slate-500">
                        <p class="font-bold text-slate-700">
                            @if ($payroll->collector->commission_type === 'fixed')
                                {{ rupiah($payroll->collector->commission_value) }} / nota
                            @else
                                {{ number_format((float) $payroll->collector->commission_value, 1, ',', '.') }}% / nota
                            @endif
                        </p>
                        <p>Tunjangan {{ rupiah($payroll->collector->fixed_allowance) }}</p>
                    </div>
                </div>

                <dl class="mt-5 space-y-2.5 text-sm">
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-600">Jumlah nota tunai</dt>
                        <dd class="font-bold text-slate-800">{{ $payroll->total_transactions }} nota</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-600">Total komisi penagihan</dt>
                        <dd class="font-bold text-slate-800">{{ rupiah($payroll->total_commission) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-600">Tunjangan tetap</dt>
                        <dd class="font-bold text-slate-800">{{ rupiah($payroll->allowance_amount) }}</dd>
                    </div>
                    <div class="flex items-center justify-between gap-3">
                        <dt class="text-slate-600">Bonus / denda</dt>
                        <dd class="font-bold {{ (float) $payroll->bonus_or_deduction < 0 ? 'text-brand-700' : 'text-emerald-700' }}">
                            {{ rupiah($payroll->bonus_or_deduction) }}
                        </dd>
                    </div>
                    <div class="flex items-center justify-between gap-3 border-t border-dashed border-slate-200 pt-3">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Total diterima</dt>
                        <dd class="text-xl font-extrabold text-brand-700">{{ rupiah($payroll->net_payout) }}</dd>
                    </div>
                </dl>

                @if ($payroll->status === 'paid')
                    <div class="mt-5 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-xs text-emerald-800">
                        <p class="flex items-center gap-2 font-bold">
                            <x-icon name="check" class="h-4 w-4" /> Sudah dicairkan
                        </p>
                        <p class="mt-1">Dicairkan pada {{ tanggal_id($payroll->paid_at, true) }} WIB dan tercatat sebagai pengeluaran kas utama.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-4 no-print">
            @if (auth()->user()->isAdmin() && $payroll->status === 'draft')
                <div class="card">
                    <div class="card-header">
                        <p class="card-title">Pencairan Honor</p>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('payroll.pay', $payroll) }}"
                            data-confirm="Cairkan honor {{ $payroll->collector->name }} sebesar {{ rupiah($payroll->net_payout) }}? Kas utama akan berkurang.">
                            @csrf
                            <button type="submit" class="btn-emerald w-full">
                                <x-icon name="banknotes" class="h-4 w-4" /> Cairkan Honor
                            </button>
                        </form>
                        <p class="mt-2 text-[11px] text-slate-500">Pencairan dicatat otomatis sebagai pengeluaran "Honor Petugas" pada buku kas.</p>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <p class="card-title">Info Petugas</p>
                </div>
                <div class="card-body space-y-2 text-xs">
                    <div class="flex justify-between gap-2">
                        <span class="text-slate-500">Tunjangan tetap</span>
                        <span class="font-bold text-slate-800">{{ rupiah($payroll->collector->fixed_allowance) }}</span>
                    </div>
                    @if ($payroll->collector->allowance_notes)
                        <div class="rounded-lg bg-slate-50 p-2.5 text-slate-600">{{ $payroll->collector->allowance_notes }}</div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="card-header">
            <p class="card-title">Transaksi Tunai yang Dihitung</p>
            <span class="text-xs text-slate-500">{{ $payments->count() }} nota</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px]">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Tanggal</th>
                        <th class="table-th">Pelanggan</th>
                        <th class="table-th">Tagihan</th>
                        <th class="table-th text-right">Nominal</th>
                        <th class="table-th text-right">Komisi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr class="table-row">
                            <td class="table-td text-xs">{{ tanggal_id($payment->paid_at, true) }}</td>
                            <td class="table-td">
                                <p class="text-sm font-bold text-slate-800">{{ $payment->invoice->customer->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $payment->invoice->customer->customer_code }}</p>
                            </td>
                            <td class="table-td text-xs">{{ $payment->invoice->invoice_number }}</td>
                            <td class="table-td text-right font-semibold">{{ rupiah($payment->amount_paid) }}</td>
                            <td class="table-td text-right font-bold text-accent-700">{{ rupiah($payment->commission_earned) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty title="Tidak ada transaksi" message="Tidak ada penagihan tunai pada periode ini." icon="wallet" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($payments->count())
                    <tfoot class="border-t border-slate-200 bg-slate-50/60">
                        <tr>
                            <td colspan="3" class="table-td text-right text-xs font-bold uppercase tracking-wide text-slate-500">Total</td>
                            <td class="table-td text-right font-extrabold text-slate-900">{{ rupiah($payments->sum('amount_paid')) }}</td>
                            <td class="table-td text-right font-extrabold text-accent-700">{{ rupiah($payments->sum('commission_earned')) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
