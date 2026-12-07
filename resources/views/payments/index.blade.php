@extends('layouts.app')

@section('title', 'Pembayaran')

@section('content')
    <x-page-header title="Pembayaran" subtitle="Riwayat uang masuk dari pelanggan" icon="wallet">
        <x-slot:actions>
            <x-export-menu dataset="payments" />
            <a href="{{ route('payments.create') }}" class="btn-accent btn-sm">
                <x-icon name="plus" class="h-4 w-4" /> Catat Pembayaran
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-4">
            <p class="stat-label">Total Penerimaan</p>
            <p class="mt-1 text-lg font-extrabold text-slate-900">{{ rupiah($totals['amount']) }}</p>
            <p class="text-[11px] text-slate-500">{{ $totals['count'] }} transaksi</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Transfer ke Admin</p>
            <p class="mt-1 text-lg font-extrabold text-emerald-600">{{ rupiah($totals['transfer']) }}</p>
            <p class="text-[11px] text-slate-500">Langsung masuk kas utama</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Tunai via Petugas</p>
            <p class="mt-1 text-lg font-extrabold text-accent-600">{{ rupiah($totals['cash_collector']) }}</p>
            <p class="text-[11px] text-slate-500">Masuk kas pegangan petugas</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Tunai ke Admin</p>
            <p class="mt-1 text-lg font-extrabold text-brand-700">{{ rupiah($totals['cash_admin']) }}</p>
            <p class="text-[11px] text-slate-500">Langsung masuk kas utama</p>
        </div>
    </div>

    <div class="card mt-4 mb-4">
        <form method="GET" class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label class="label" for="period">Periode</label>
                <select id="period" name="period" class="select">
                    <option value="all" @selected($period === 'all')>Semua periode</option>
                    @foreach (month_options(12, 1) as $value => $label)
                        <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="method">Metode</label>
                <select id="method" name="method" class="select">
                    <option value="">Semua metode</option>
                    @foreach (['transfer_admin' => 'Transfer ke Admin', 'cash_collector' => 'Tunai via Petugas', 'cash_admin' => 'Tunai ke Admin'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('method') === $value)>{{ $label }}</option>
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

            <div class="lg:col-span-2">
                <label class="label" for="q">Cari</label>
                <x-datatable-search id="q" placeholder="Nama pelanggan / nomor tagihan" />
            </div>

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
                <button type="submit" class="btn-primary btn-sm">
                    <x-icon name="search" class="h-4 w-4" /> Terapkan Filter
                </button>
                <a href="{{ route('payments.index') }}" class="btn-ghost btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
            <p class="text-xs font-bold text-slate-600">Riwayat Pembayaran</p>
            <x-datatable-status />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px]" data-datatable>
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Tanggal</th>
                        <th class="table-th">Pelanggan</th>
                        <th class="table-th">Tagihan</th>
                        <th class="table-th">Metode</th>
                        <th class="table-th">Dicatat Oleh</th>
                        <th class="table-th text-right">Nominal</th>
                        <th class="table-th text-right">Komisi</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody data-datatable-body>
                    @forelse ($payments as $payment)
                        <tr class="table-row">
                            <td class="table-td">
                                <p class="text-xs font-bold text-slate-800">{{ tanggal_id($payment->paid_at) }}</p>
                                <p class="text-[11px] text-slate-500">{{ $payment->paid_at->format('H:i') }} WIB</p>
                            </td>
                            <td class="table-td">
                                <p class="text-sm font-bold text-slate-800">{{ $payment->invoice->customer->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $payment->invoice->customer->customer_code }}</p>
                            </td>
                            <td class="table-td">
                                <a href="{{ route('invoices.show', $payment->invoice) }}" class="text-xs font-semibold text-brand-700 hover:underline">
                                    {{ $payment->invoice->invoice_number }}
                                </a>
                            </td>
                            <td class="table-td"><x-badge :color="$payment->method_color">{{ $payment->method_label }}</x-badge></td>
                            <td class="table-td text-xs">{{ $payment->collector->name }}</td>
                            <td class="table-td text-right font-bold text-slate-800">{{ rupiah($payment->amount_paid) }}</td>
                            <td class="table-td text-right text-xs font-semibold text-accent-700">{{ rupiah($payment->commission_earned) }}</td>
                            <td class="table-td text-right">
                                <a href="{{ route('payments.show', $payment) }}" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" title="Detail">
                                    <x-icon name="eye" class="h-4 w-4" />
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty title="Belum ada pembayaran" message="Pembayaran yang dicatat akan muncul di sini." icon="wallet">
                                    <a href="{{ route('payments.create') }}" class="btn-accent btn-sm">Catat Pembayaran</a>
                                </x-empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div data-datatable-pagination>
            {{ $payments->links() }}
        </div>
    </div>
@endsection
