@extends('layouts.app')

@section('title', 'Honor Petugas')

@section('content')
    <x-page-header title="Honor Petugas" subtitle="Rekap komisi penagihan tunai dan tunjangan bulanan" icon="banknotes">
        <x-slot:actions>
            <x-export-menu dataset="payrolls" />
            <form method="GET" class="flex items-center gap-2">
                <input type="month" name="period" value="{{ $period }}" class="input input-sm w-40" onchange="this.form.submit()">
            </form>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2 overflow-hidden">
            <div class="card-header">
                <div>
                    <p class="card-title">Rekap Periode {{ periode_id($period . '-01') }}</p>
                    <p class="mt-0.5 text-xs text-slate-500">Rumus: (nota tunai &times; tarif komisi) + tunjangan tetap</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[760px]">
                    <thead class="bg-slate-50/80">
                        <tr>
                            <th class="table-th">Petugas</th>
                            <th class="table-th text-center">Nota Tunai</th>
                            <th class="table-th text-right">Komisi</th>
                            <th class="table-th text-right">Tunjangan</th>
                            <th class="table-th text-right">Estimasi</th>
                            <th class="table-th text-center">Status</th>
                            <th class="table-th text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($collectors as $row)
                            <tr class="table-row">
                                <td class="table-td">
                                    <div class="flex items-center gap-2.5">
                                        <x-avatar :name="$row['collector']->name" size="sm" color="orange" />
                                        <div class="min-w-0">
                                            <p class="truncate text-sm font-bold text-slate-800">{{ $row['collector']->name }}</p>
                                            <p class="truncate text-[11px] text-slate-500">
                                                @if ($row['collector']->commission_type === 'fixed')
                                                    Rp {{ number_format((float) $row['collector']->commission_value, 0, ',', '.') }} / nota
                                                @else
                                                    {{ number_format((float) $row['collector']->commission_value, 1, ',', '.') }}% / nota
                                                @endif
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="table-td text-center font-semibold">{{ $row['recap']['cash_transactions'] }}</td>
                                <td class="table-td text-right font-semibold text-accent-700">{{ rupiah($row['recap']['commission']) }}</td>
                                <td class="table-td text-right font-semibold text-emerald-700">{{ rupiah($row['recap']['allowance']) }}</td>
                                <td class="table-td text-right font-extrabold text-slate-900">{{ rupiah($row['estimate']) }}</td>
                                <td class="table-td text-center">
                                    @if ($row['payroll'])
                                        <x-badge :color="$row['payroll']->status_color" dot>{{ $row['payroll']->status_label }}</x-badge>
                                    @else
                                        <x-badge color="slate">Belum dihitung</x-badge>
                                    @endif
                                </td>
                                <td class="table-td">
                                    <div class="flex items-center justify-end gap-1">
                                        @if ($row['payroll'])
                                            <a href="{{ route('payroll.show', $row['payroll']) }}" class="btn-outline btn-sm">Detail</a>
                                        @else
                                            <form method="POST" action="{{ route('payroll.build') }}">
                                                @csrf
                                                <input type="hidden" name="collector_id" value="{{ $row['collector']->id }}">
                                                <input type="hidden" name="period_month" value="{{ $period }}">
                                                <button type="submit" class="btn-primary btn-sm">Hitung</button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7">
                                    <x-empty title="Belum ada petugas" message="Tambahkan petugas untuk mulai menghitung honor." icon="users" />
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <p class="card-title">Hitung Honor Manual</p>
            </div>
            <form method="POST" action="{{ route('payroll.build') }}" class="card-body space-y-3">
                @csrf
                <div>
                    <label class="label" for="collector_id">Petugas</label>
                    <select id="collector_id" name="collector_id" required class="select">
                        <option value="">Pilih petugas...</option>
                        @foreach ($collectors as $row)
                            <option value="{{ $row['collector']->id }}">{{ $row['collector']->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="label" for="period_month">Periode</label>
                    <input id="period_month" type="month" name="period_month" value="{{ $period }}" required class="input">
                </div>
                <div>
                    <label class="label" for="bonus_or_deduction">Bonus / Denda (Rp)</label>
                    <input id="bonus_or_deduction" type="number" name="bonus_or_deduction" step="1000" value="0" class="input">
                    <p class="mt-1 text-[11px] text-slate-500">Gunakan nilai negatif untuk denda/potongan.</p>
                </div>
                <button type="submit" class="btn-primary w-full">
                    <x-icon name="calculator" class="h-4 w-4" /> Hitung / Perbarui
                </button>
            </form>
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="card-header">
            <p class="card-title">Riwayat Pencairan Honor</p>
            <div class="flex flex-wrap items-center gap-3">
                <div class="w-full sm:w-56">
                    <x-datatable-search id="q" placeholder="Cari petugas / periode" />
                </div>
                <x-datatable-status />
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[760px]" data-datatable>
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Periode</th>
                        <th class="table-th">Petugas</th>
                        <th class="table-th text-center">Nota</th>
                        <th class="table-th text-right">Komisi</th>
                        <th class="table-th text-right">Tunjangan</th>
                        <th class="table-th text-right">Bonus/Denda</th>
                        <th class="table-th text-right">Diterima</th>
                        <th class="table-th text-center">Status</th>
                        <th class="table-th"></th>
                    </tr>
                </thead>
                <tbody data-datatable-body>
                    @forelse ($history as $payroll)
                        <tr class="table-row">
                            <td class="table-td text-xs font-bold">{{ periode_id($payroll->period_month . '-01') }}</td>
                            <td class="table-td text-xs">{{ $payroll->collector->name }}</td>
                            <td class="table-td text-center text-xs">{{ $payroll->total_transactions }}</td>
                            <td class="table-td text-right text-xs">{{ rupiah($payroll->total_commission) }}</td>
                            <td class="table-td text-right text-xs">{{ rupiah($payroll->allowance_amount) }}</td>
                            <td class="table-td text-right text-xs {{ (float) $payroll->bonus_or_deduction < 0 ? 'text-brand-700' : 'text-emerald-700' }}">
                                {{ rupiah($payroll->bonus_or_deduction) }}
                            </td>
                            <td class="table-td text-right font-extrabold text-slate-900">{{ rupiah($payroll->net_payout) }}</td>
                            <td class="table-td text-center"><x-badge :color="$payroll->status_color" dot>{{ $payroll->status_label }}</x-badge></td>
                            <td class="table-td text-right">
                                <a href="{{ route('payroll.show', $payroll) }}" class="btn-outline btn-sm">Detail</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9">
                                <x-empty title="Belum ada riwayat honor" message="Honor yang dihitung akan muncul di sini." icon="banknotes" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div data-datatable-pagination>
            {{ $history->links() }}
        </div>
    </div>
@endsection
