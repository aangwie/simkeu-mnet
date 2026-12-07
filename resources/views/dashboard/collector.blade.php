@extends('layouts.app')

@section('title', 'Dashboard Petugas')

@section('content')
    <x-page-header title="Dashboard Petugas" :subtitle="'Ringkasan penagihan Anda periode ' . periode_id($period . '-01')" icon="home">
        <x-slot:actions>
            <a href="{{ route('deposits.create') }}" class="btn-emerald btn-sm">
                <x-icon name="deposit" class="h-4 w-4" /> Setor Tunai
            </a>
            <a href="{{ route('payments.create') }}" class="btn-accent btn-sm">
                <x-icon name="plus" class="h-4 w-4" /> Catat Pembayaran
            </a>
        </x-slot:actions>
    </x-page-header>

    {{-- Kartu kas pegangan --}}
    <div class="card overflow-hidden border-0 bg-gradient-to-br from-brand-700 via-brand-800 to-brand-950 text-white">
        <div class="relative grid gap-6 p-5 sm:p-6 lg:grid-cols-3">
            <div class="pointer-events-none absolute inset-0 overflow-hidden">
                <div class="absolute -right-10 -top-16 h-52 w-52 rounded-full bg-accent-500/25 blur-2xl"></div>
                <div class="absolute -bottom-24 left-1/3 h-56 w-56 rounded-full bg-emerald-500/15 blur-2xl"></div>
            </div>

            <div class="relative lg:col-span-2">
                <p class="text-[11px] font-bold uppercase tracking-wider text-brand-200">Kas Tunai di Tangan Anda</p>
                <p class="mt-1 text-3xl font-extrabold tracking-tight sm:text-4xl">{{ rupiah($cashInHand) }}</p>
                <p class="mt-1 text-xs text-brand-100/80">
                    Uang tunai pelanggan yang belum disetor ke admin. Segera ajukan setoran agar saldo tercatat di kas utama.
                </p>

                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route('deposits.create') }}" class="btn bg-white text-brand-800 shadow-sm hover:bg-brand-50">
                        <x-icon name="deposit" class="h-4 w-4" /> Ajukan Setoran
                    </a>
                    <a href="{{ route('deposits.index') }}" class="btn border border-white/25 bg-white/10 text-white hover:bg-white/20">
                        Riwayat Setoran
                    </a>
                </div>
            </div>

            <div class="relative space-y-2">
                <div class="rounded-xl bg-white/10 p-3 ring-1 ring-white/15">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-brand-200">Setoran menunggu verifikasi</p>
                    <p class="mt-0.5 text-lg font-extrabold">{{ rupiah($pendingDeposit) }}</p>
                </div>
                <div class="rounded-xl bg-white/10 p-3 ring-1 ring-white/15">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-brand-200">Total tunai tertagih bulan ini</p>
                    <p class="mt-0.5 text-lg font-extrabold">{{ rupiah($recap['cash_total']) }}</p>
                </div>
                <div class="rounded-xl bg-emerald-500/20 p-3 ring-1 ring-emerald-400/30">
                    <p class="text-[10px] font-bold uppercase tracking-wider text-emerald-200">Estimasi honor berjalan</p>
                    <p class="mt-0.5 text-lg font-extrabold text-emerald-100">{{ rupiah($recap['commission'] + $recap['allowance']) }}</p>
                </div>
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat-card label="Nota Tunai Bulan Ini" :value="$recap['cash_transactions'] . ' nota'" icon="document" color="brand"
            :hint="'Total ' . rupiah($recap['cash_total'])" />
        <x-stat-card label="Komisi Berjalan" :value="rupiah($recap['commission'])" icon="banknotes" color="orange"
            :hint="$user->commission_type === 'fixed' ? 'Rp ' . number_format((float) $user->commission_value, 0, ',', '.') . ' / nota' : number_format((float) $user->commission_value, 1, ',', '.') . '% per nota'" />
        <x-stat-card label="Tunjangan Tetap" :value="rupiah($recap['allowance'])" icon="shield" color="emerald"
            :hint="$user->allowance_notes ?: 'Tunjangan bulanan'" />
        <x-stat-card label="Pelanggan Belum Bayar" :value="$recap['unpaid_customers'] . ' / ' . $recap['target_customers']" icon="users" color="slate"
            hint="Wilayah tugas Anda" />
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <div>
                    <p class="card-title">Penagihan Tunai 6 Bulan Terakhir</p>
                    <p class="mt-0.5 text-xs text-slate-500">Total uang tunai yang Anda tagih per bulan</p>
                </div>
                <a href="{{ route('reports.collectors') }}" class="btn-ghost btn-sm">Rekap</a>
            </div>
            <div class="card-body">
                <x-chart-bars :series="$series" :show-expense="false" />
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <p class="card-title">Riwayat Honor</p>
                <a href="{{ route('payroll.index') }}" class="text-xs font-bold text-brand-700 hover:underline">Semua</a>
            </div>
            <div class="divide-y divide-slate-100">
                @forelse ($payroll as $payout)
                    <a href="{{ route('payroll.show', $payout) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-slate-50">
                        <div class="min-w-0">
                            <p class="truncate text-xs font-bold text-slate-800">{{ periode_id($payout->period_month . '-01') }}</p>
                            <p class="truncate text-[11px] text-slate-500">{{ $payout->total_transactions }} nota tunai</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-extrabold text-slate-800">{{ rupiah($payout->net_payout) }}</p>
                            <x-badge :color="$payout->status_color" class="mt-1">{{ $payout->status_label }}</x-badge>
                        </div>
                    </a>
                @empty
                    <x-empty title="Belum ada honor" message="Honor akan muncul setelah admin menghitung rekap." icon="banknotes" />
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-4 grid gap-4 lg:grid-cols-2">
        <div class="card">
            <div class="card-header">
                <div>
                    <p class="card-title">Pelanggan Belum Bayar</p>
                    <p class="mt-0.5 text-xs text-slate-500">Prioritas kunjungan penagihan</p>
                </div>
                <a href="{{ route('customers.index') }}" class="text-xs font-bold text-brand-700 hover:underline">Semua</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[480px]">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="table-th">Pelanggan</th>
                            <th class="table-th">Wilayah</th>
                            <th class="table-th text-right">Tagihan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($unpaidCustomers as $customer)
                            <tr class="table-row">
                                <td class="table-td">
                                    <a href="{{ route('customers.show', $customer) }}" class="block">
                                        <p class="text-sm font-bold text-slate-800">{{ $customer->name }}</p>
                                        <p class="text-[11px] text-slate-500">{{ $customer->customer_code }} &middot; {{ $customer->phone }}</p>
                                    </a>
                                </td>
                                <td class="table-td text-xs">{{ $customer->area ?: '-' }}</td>
                                <td class="table-td text-right">
                                    <p class="text-sm font-extrabold text-brand-700">{{ rupiah($customer->unpaid_amount) }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $customer->unpaid_count }} tagihan</p>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">
                                    <x-empty title="Semua sudah bayar" message="Tidak ada pelanggan yang menunggak di wilayah Anda." icon="check" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="space-y-4">
            <div class="card">
                <div class="card-header">
                    <p class="card-title">Pembayaran Terakhir</p>
                    <a href="{{ route('payments.index') }}" class="text-xs font-bold text-brand-700 hover:underline">Semua</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($recentPayments as $payment)
                        <a href="{{ route('payments.show', $payment) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-slate-50">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $payment->invoice->customer->name }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ tanggal_id($payment->paid_at, true) }} &middot; {{ $payment->invoice->invoice_number }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-extrabold text-slate-800">{{ rupiah($payment->amount_paid) }}</p>
                                @if ($payment->is_cash_in_hand)
                                    <x-badge color="orange" class="mt-1">Di tangan</x-badge>
                                @else
                                    <x-badge color="emerald" class="mt-1">Sudah disetor</x-badge>
                                @endif
                            </div>
                        </a>
                    @empty
                        <x-empty title="Belum ada pembayaran" message="Catat pembayaran pelanggan pertama Anda." icon="wallet" />
                    @endforelse
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <p class="card-title">Setoran Terakhir</p>
                    <a href="{{ route('deposits.index') }}" class="text-xs font-bold text-brand-700 hover:underline">Semua</a>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($deposits as $deposit)
                        <a href="{{ route('deposits.show', $deposit) }}" class="flex items-center justify-between gap-3 px-5 py-3 transition hover:bg-slate-50">
                            <div class="min-w-0">
                                <p class="truncate text-xs font-bold text-slate-800">{{ $deposit->deposit_code }}</p>
                                <p class="truncate text-[11px] text-slate-500">{{ tanggal_id($deposit->deposited_at, true) }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-extrabold text-slate-800">{{ rupiah($deposit->total_cash_amount) }}</p>
                                <x-badge :color="$deposit->status_color" class="mt-1">{{ $deposit->status_label }}</x-badge>
                            </div>
                        </a>
                    @empty
                        <x-empty title="Belum ada setoran" message="Ajukan setoran setelah menagih pelanggan." icon="deposit" />
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
