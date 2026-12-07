@extends('layouts.app')

@section('title', 'Honor Saya')

@section('content')
    <x-page-header title="Honor Saya" :subtitle="'Estimasi honor dan riwayat pencairan periode ' . periode_id($period . '-01')" icon="banknotes">
        <x-slot:actions>
            <x-export-menu dataset="payrolls" />
            <form method="GET" class="flex items-center gap-2">
                <input type="month" name="period" value="{{ $period }}" class="input input-sm w-40" onchange="this.form.submit()">
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card overflow-hidden border-0 bg-gradient-to-br from-brand-700 via-brand-800 to-brand-950 text-white lg:col-span-2">
            <div class="relative p-5 sm:p-6">
                <div class="pointer-events-none absolute inset-0 overflow-hidden">
                    <div class="absolute -right-8 -top-16 h-48 w-48 rounded-full bg-accent-500/25 blur-2xl"></div>
                    <div class="absolute -bottom-20 left-1/4 h-48 w-48 rounded-full bg-emerald-500/15 blur-2xl"></div>
                </div>
                <div class="relative">
                    <p class="text-[11px] font-bold uppercase tracking-wider text-brand-200">Estimasi Honor Berjalan</p>
                    <p class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ rupiah($recap['commission'] + $recap['allowance']) }}</p>
                    <p class="mt-1 text-xs text-brand-100/80">
                        {{ $recap['cash_transactions'] }} nota tunai &times; tarif komisi + tunjangan tetap.
                    </p>

                    <div class="mt-5 grid gap-2 sm:grid-cols-3">
                        <div class="rounded-xl bg-white/10 p-3 ring-1 ring-white/15">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-brand-200">Komisi</p>
                            <p class="mt-0.5 text-base font-extrabold">{{ rupiah($recap['commission']) }}</p>
                        </div>
                        <div class="rounded-xl bg-white/10 p-3 ring-1 ring-white/15">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-brand-200">Tunjangan</p>
                            <p class="mt-0.5 text-base font-extrabold">{{ rupiah($recap['allowance']) }}</p>
                        </div>
                        <div class="rounded-xl bg-white/10 p-3 ring-1 ring-white/15">
                            <p class="text-[10px] font-bold uppercase tracking-wider text-brand-200">Tunai Tertagih</p>
                            <p class="mt-0.5 text-base font-extrabold">{{ rupiah($recap['cash_total']) }}</p>
                        </div>
                    </div>

                    @if ($current)
                        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
                            <x-badge :color="$current->status_color" dot>{{ $current->status_label }}</x-badge>
                            <span class="text-brand-100/80">Rekap resmi periode ini: <span class="font-bold text-white">{{ rupiah($current->net_payout) }}</span></span>
                            <a href="{{ route('payroll.show', $current) }}" class="font-bold text-accent-300 underline-offset-2 hover:underline">Lihat detail</a>
                        </div>
                    @else
                        <p class="mt-4 text-xs text-brand-100/70">Admin belum mengunci rekap honor periode ini. Angka di atas masih estimasi berjalan.</p>
                    @endif
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <p class="card-title">Skema Honor Anda</p>
            </div>
            <div class="card-body space-y-3 text-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-500">Tipe komisi</span>
                    <x-badge color="orange">{{ auth()->user()->commission_type === 'fixed' ? 'Nominal tetap' : 'Persentase' }}</x-badge>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-500">Nilai komisi</span>
                    <span class="font-extrabold text-slate-800">
                        @if (auth()->user()->commission_type === 'fixed')
                            {{ rupiah(auth()->user()->commission_value) }} / nota
                        @else
                            {{ number_format((float) auth()->user()->commission_value, 1, ',', '.') }}% / nota
                        @endif
                    </span>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-semibold text-slate-500">Tunjangan tetap</span>
                    <span class="font-extrabold text-emerald-700">{{ rupiah(auth()->user()->fixed_allowance) }}</span>
                </div>
                @if (auth()->user()->allowance_notes)
                    <div class="rounded-xl bg-slate-50 p-3 text-[11px] text-slate-600">
                        <p class="font-bold text-slate-700">Rincian tunjangan</p>
                        <p class="mt-1 whitespace-pre-line">{{ auth()->user()->allowance_notes }}</p>
                    </div>
                @endif
                <p class="text-[11px] text-slate-500">Honor hanya dihitung dari pembayaran tunai yang Anda tagih. Transfer langsung ke admin tidak menghasilkan komisi.</p>
            </div>
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="card-header">
            <p class="card-title">Riwayat Pencairan</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[720px]">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Periode</th>
                        <th class="table-th text-center">Nota Tunai</th>
                        <th class="table-th text-right">Komisi</th>
                        <th class="table-th text-right">Tunjangan</th>
                        <th class="table-th text-right">Bonus/Denda</th>
                        <th class="table-th text-right">Diterima</th>
                        <th class="table-th text-center">Status</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($payrolls as $payroll)
                        <tr class="table-row">
                            <td class="table-td text-xs font-bold">{{ periode_id($payroll->period_month . '-01') }}</td>
                            <td class="table-td text-center text-xs">{{ $payroll->total_transactions }}</td>
                            <td class="table-td text-right text-xs">{{ rupiah($payroll->total_commission) }}</td>
                            <td class="table-td text-right text-xs">{{ rupiah($payroll->allowance_amount) }}</td>
                            <td class="table-td text-right text-xs">{{ rupiah($payroll->bonus_or_deduction) }}</td>
                            <td class="table-td text-right font-extrabold text-slate-900">{{ rupiah($payroll->net_payout) }}</td>
                            <td class="table-td text-center"><x-badge :color="$payroll->status_color" dot>{{ $payroll->status_label }}</x-badge></td>
                            <td class="table-td text-right">
                                <a href="{{ route('payroll.show', $payroll) }}" class="btn-outline btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty title="Belum ada riwayat" message="Honor yang sudah dihitung admin akan tampil di sini." icon="banknotes" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        {{ $payrolls->links() }}
    </div>
@endsection
