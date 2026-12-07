@extends('layouts.app')

@section('title', 'Tagihan Bulanan')

@section('content')
    <x-page-header title="Tagihan Bulanan" subtitle="Kelola tagihan pelanggan per periode penagihan" icon="document">
        <x-slot:actions>
            <x-export-menu dataset="invoices" />
            @if (auth()->user()->isAdmin())
                <a href="{{ route('invoices.create') }}" class="btn-outline btn-sm">
                    <x-icon name="plus" class="h-4 w-4" /> Tagihan Manual
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if (auth()->user()->isAdmin())
        <details class="card mb-4 overflow-hidden">
            <summary class="flex cursor-pointer list-none items-center justify-between gap-3 px-5 py-4">
                <div class="flex items-center gap-3">
                    <span class="grid h-9 w-9 place-items-center rounded-lg bg-accent-50 text-accent-600 ring-1 ring-accent-100">
                        <x-icon name="sparkles" class="h-4 w-4" />
                    </span>
                    <div>
                        <p class="text-sm font-bold text-slate-800">Buat Tagihan Massal</p>
                        <p class="text-[11px] text-slate-500">Buat tagihan otomatis untuk semua pelanggan aktif pada satu periode.</p>
                    </div>
                </div>
                <x-icon name="chevron-down" class="h-5 w-5 text-slate-400" />
            </summary>
            <form method="POST" action="{{ route('invoices.generate') }}" class="grid gap-3 border-t border-slate-100 p-5 sm:grid-cols-4"
                data-confirm="Buat tagihan massal untuk semua pelanggan aktif pada periode ini?">
                @csrf
                <div>
                    <label class="label" for="gen-period">Periode</label>
                    <input id="gen-period" type="month" name="period" value="{{ now()->format('Y-m') }}" required class="input">
                </div>
                <div>
                    <label class="label" for="gen-due">Jatuh Tempo</label>
                    <input id="gen-due" type="date" name="due_date" value="{{ now()->startOfMonth()->addDays(9)->toDateString() }}" required class="input">
                </div>
                <div class="flex items-end sm:col-span-2">
                    <button type="submit" class="btn-accent btn-sm">
                        <x-icon name="document" class="h-4 w-4" /> Generate Tagihan
                    </button>
                </div>
            </form>
        </details>
    @endif

    <div class="grid gap-3 sm:grid-cols-2 xl:grid-cols-4">
        <div class="card p-4">
            <p class="stat-label">Total Tagihan</p>
            <p class="mt-1 text-lg font-extrabold text-slate-900">{{ rupiah($totals['amount']) }}</p>
            <p class="text-[11px] text-slate-500">{{ $totals['count'] }} tagihan</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Sudah Dibayar</p>
            <p class="mt-1 text-lg font-extrabold text-emerald-600">{{ rupiah($totals['paid']) }}</p>
            <p class="text-[11px] text-slate-500">{{ $totals['paid_count'] }} tagihan lunas</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Sisa Piutang</p>
            <p class="mt-1 text-lg font-extrabold text-brand-700">{{ rupiah($totals['unpaid']) }}</p>
            <p class="text-[11px] text-slate-500">{{ $totals['count'] - $totals['paid_count'] }} tagihan belum lunas</p>
        </div>
        <div class="card p-4">
            <p class="stat-label">Kolektibilitas</p>
            <p class="mt-1 text-lg font-extrabold text-accent-600">{{ number_format(percent($totals['paid'], max(1, $totals['amount'])), 1, ',', '.') }}%</p>
            <x-progress class="mt-2" :value="$totals['paid']" :max="max(1, $totals['amount'])" color="emerald" />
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
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach (['unpaid' => 'Belum Bayar', 'partial' => 'Sebagian', 'paid' => 'Lunas'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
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
                <x-datatable-search id="q" placeholder="Nomor tagihan / nama pelanggan" />
            </div>

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
                <button type="submit" class="btn-primary btn-sm">
                    <x-icon name="search" class="h-4 w-4" /> Terapkan Filter
                </button>
                <a href="{{ route('invoices.index') }}" class="btn-ghost btn-sm">Reset</a>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
            <p class="text-xs font-bold text-slate-600">Daftar Tagihan</p>
            <x-datatable-status />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px]" data-datatable>
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">No. Tagihan</th>
                        <th class="table-th">Pelanggan</th>
                        <th class="table-th">Periode</th>
                        <th class="table-th text-right">Nominal</th>
                        <th class="table-th text-right">Dibayar</th>
                        <th class="table-th text-center">Status</th>
                        <th class="table-th">Jatuh Tempo</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody data-datatable-body>
                    @forelse ($invoices as $invoice)
                        <tr class="table-row">
                            <td class="table-td">
                                <a href="{{ route('invoices.show', $invoice) }}" class="text-xs font-bold text-slate-800 hover:text-brand-700">{{ $invoice->invoice_number }}</a>
                            </td>
                            <td class="table-td">
                                <p class="text-sm font-bold text-slate-800">{{ $invoice->customer->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $invoice->customer->customer_code }} &middot; {{ $invoice->customer->area ?: '-' }}</p>
                            </td>
                            <td class="table-td text-xs">{{ $invoice->period_label }}</td>
                            <td class="table-td text-right font-semibold">{{ rupiah($invoice->amount) }}</td>
                            <td class="table-td text-right font-semibold text-emerald-700">{{ rupiah($invoice->paid_amount) }}</td>
                            <td class="table-td text-center">
                                <x-badge :color="$invoice->status_color" dot>{{ $invoice->status_label }}</x-badge>
                            </td>
                            <td class="table-td">
                                <span class="text-xs font-semibold {{ $invoice->is_overdue ? 'text-brand-700' : 'text-slate-600' }}">{{ tanggal_id($invoice->due_date) }}</span>
                                @if ($invoice->is_overdue)
                                    <p class="text-[10px] font-bold uppercase text-brand-600">Terlambat</p>
                                @endif
                            </td>
                            <td class="table-td">
                                <div class="flex items-center justify-end gap-1">
                                    @if ($invoice->status !== 'paid')
                                        <a href="{{ route('payments.create', ['invoice' => $invoice->id]) }}" class="btn-accent btn-sm">
                                            Bayar
                                        </a>
                                    @endif
                                    <a href="{{ route('invoices.show', $invoice) }}" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" title="Detail">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8">
                                <x-empty title="Tidak ada tagihan" message="Belum ada tagihan pada filter yang dipilih." icon="document">
                                    @if (auth()->user()->isAdmin())
                                        <a href="{{ route('invoices.create') }}" class="btn-primary btn-sm">Buat Tagihan</a>
                                    @endif
                                </x-empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div data-datatable-pagination>
            {{ $invoices->links() }}
        </div>
    </div>
@endsection
