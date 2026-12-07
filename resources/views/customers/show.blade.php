@extends('layouts.app')

@section('title', 'Detail Pelanggan')

@section('content')
    @php
        $allInvoices = $customer->invoices;
        $totalBilled = (float) $allInvoices->sum('amount');
        $totalPaid = (float) $allInvoices->sum(fn ($invoice) => $invoice->paid_amount);
        $totalUnpaid = (float) $allInvoices->sum(fn ($invoice) => $invoice->remaining_amount);
    @endphp

    <x-page-header :title="$customer->name" :subtitle="$customer->customer_code . ' · ' . ($customer->area ?: 'Tanpa wilayah')" icon="user-circle">
        <x-slot:actions>
            <a href="{{ route('customers.index') }}" class="btn-outline btn-sm">Kembali</a>
            @if (auth()->user()->isAdmin())
                <a href="{{ route('customers.edit', $customer) }}" class="btn-outline btn-sm">
                    <x-icon name="pencil" class="h-4 w-4" /> Ubah
                </a>
                <a href="{{ route('invoices.create', ['customer' => $customer->id]) }}" class="btn-primary btn-sm">
                    <x-icon name="document" class="h-4 w-4" /> Buat Tagihan
                </a>
            @endif
            <a href="{{ route('payments.create') }}" class="btn-accent btn-sm">
                <x-icon name="plus" class="h-4 w-4" /> Catat Bayar
            </a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        {{-- Profil --}}
        <div class="card">
            <div class="card-body">
                <div class="flex items-center gap-3">
                    <x-avatar :name="$customer->name" size="lg" />
                    <div class="min-w-0">
                        <p class="truncate text-base font-extrabold text-slate-900">{{ $customer->name }}</p>
                        <div class="mt-1 flex flex-wrap items-center gap-1.5">
                            <x-badge :color="$customer->status_color" dot>{{ $customer->status_label }}</x-badge>
                            <x-badge color="slate">{{ $customer->customer_code }}</x-badge>
                        </div>
                    </div>
                </div>

                <dl class="mt-5 space-y-3 text-sm">
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Telepon</dt>
                        <dd class="text-right font-semibold text-slate-800">
                            @if ($customer->phone)
                                <a href="tel:{{ $customer->phone }}" class="hover:text-brand-700">{{ $customer->phone }}</a>
                            @else
                                -
                            @endif
                        </dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Alamat</dt>
                        <dd class="max-w-[60%] text-right font-semibold text-slate-800">{{ $customer->address ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Wilayah</dt>
                        <dd class="text-right font-semibold text-slate-800">{{ $customer->area ?: '-' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Petugas</dt>
                        <dd class="text-right font-semibold text-slate-800">{{ $customer->collector?->name ?? 'Belum ditentukan' }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Biaya Bulanan</dt>
                        <dd class="text-right font-extrabold text-brand-700">{{ rupiah($customer->monthly_fee) }}</dd>
                    </div>
                    <div class="flex items-start justify-between gap-3">
                        <dt class="text-xs font-bold uppercase tracking-wide text-slate-500">Terdaftar</dt>
                        <dd class="text-right font-semibold text-slate-800">{{ tanggal_id($customer->created_at) }}</dd>
                    </div>
                </dl>

                @if (auth()->user()->isAdmin())
                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" class="mt-5 border-t border-slate-100 pt-4"
                        data-confirm="Hapus pelanggan {{ $customer->name }} beserta seluruh tagihan dan pembayarannya?">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn-danger btn-sm w-full">
                            <x-icon name="trash" class="h-4 w-4" /> Hapus Pelanggan
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- Statistik & tagihan --}}
        <div class="space-y-4 lg:col-span-2">
            <div class="grid gap-3 sm:grid-cols-3">
                <div class="card p-4">
                    <p class="stat-label">Total Tagihan</p>
                    <p class="mt-1 text-lg font-extrabold text-slate-900">{{ rupiah($totalBilled) }}</p>
                    <p class="text-[11px] text-slate-500">{{ $allInvoices->count() }} tagihan</p>
                </div>
                <div class="card p-4">
                    <p class="stat-label">Sudah Dibayar</p>
                    <p class="mt-1 text-lg font-extrabold text-emerald-600">{{ rupiah($totalPaid) }}</p>
                    <p class="text-[11px] text-slate-500">{{ $allInvoices->where('status', 'paid')->count() }} tagihan lunas</p>
                </div>
                <div class="card p-4">
                    <p class="stat-label">Sisa Piutang</p>
                    <p class="mt-1 text-lg font-extrabold text-brand-700">{{ rupiah($totalUnpaid) }}</p>
                    <p class="text-[11px] text-slate-500">{{ $allInvoices->whereIn('status', ['unpaid', 'partial'])->count() }} belum lunas</p>
                </div>
            </div>

            <div class="card overflow-hidden">
                <div class="card-header">
                    <p class="card-title">Riwayat Tagihan</p>
                    <span class="text-xs text-slate-500">Terbaru di atas</span>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px]">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="table-th">No. Tagihan</th>
                                <th class="table-th">Periode</th>
                                <th class="table-th text-right">Nominal</th>
                                <th class="table-th text-right">Dibayar</th>
                                <th class="table-th text-center">Status</th>
                                <th class="table-th"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($invoices as $invoice)
                                <tr class="table-row">
                                    <td class="table-td">
                                        <p class="text-xs font-bold text-slate-800">{{ $invoice->invoice_number }}</p>
                                        <p class="text-[11px] text-slate-500">JT {{ tanggal_id($invoice->due_date) }}</p>
                                    </td>
                                    <td class="table-td text-xs">{{ $invoice->period_label }}</td>
                                    <td class="table-td text-right font-semibold">{{ rupiah($invoice->amount) }}</td>
                                    <td class="table-td text-right font-semibold text-emerald-700">{{ rupiah($invoice->paid_amount) }}</td>
                                    <td class="table-td text-center">
                                        <x-badge :color="$invoice->status_color" dot>{{ $invoice->status_label }}</x-badge>
                                    </td>
                                    <td class="table-td text-right">
                                        <a href="{{ route('invoices.show', $invoice) }}" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" title="Detail tagihan">
                                            <x-icon name="eye" class="h-4 w-4" />
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6">
                                        <x-empty title="Belum ada tagihan" message="Tagihan pelanggan ini belum dibuat." icon="document" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                {{ $invoices->links() }}
            </div>

            <div class="card overflow-hidden">
                <div class="card-header">
                    <p class="card-title">Riwayat Pembayaran Terakhir</p>
                    <a href="{{ route('payments.index', ['q' => $customer->customer_code]) }}" class="text-xs font-bold text-brand-700 hover:underline">Semua</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full min-w-[560px]">
                        <thead class="bg-slate-50/80">
                            <tr>
                                <th class="table-th">Tanggal</th>
                                <th class="table-th">Tagihan</th>
                                <th class="table-th">Metode</th>
                                <th class="table-th">Petugas</th>
                                <th class="table-th text-right">Nominal</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($payments as $payment)
                                <tr class="table-row">
                                    <td class="table-td text-xs">{{ tanggal_id($payment->paid_at, true) }}</td>
                                    <td class="table-td text-xs">{{ $payment->invoice->invoice_number }}</td>
                                    <td class="table-td"><x-badge :color="$payment->method_color">{{ $payment->method_label }}</x-badge></td>
                                    <td class="table-td text-xs">{{ $payment->collector->name }}</td>
                                    <td class="table-td text-right font-bold text-slate-800">{{ rupiah($payment->amount_paid) }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5">
                                        <x-empty title="Belum ada pembayaran" message="Pembayaran pelanggan ini belum tercatat." icon="wallet" />
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
