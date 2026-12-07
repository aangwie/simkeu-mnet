@extends('layouts.app')

@section('title', 'Detail Setoran')

@section('content')
    <x-page-header :title="$deposit->deposit_code" :subtitle="'Setoran tunai ' . $deposit->collector->name" icon="deposit">
        <x-slot:actions>
            <a href="{{ route('deposits.index') }}" class="btn-outline btn-sm">Kembali</a>
            <button type="button" onclick="window.print()" class="btn-outline btn-sm no-print">
                <x-icon name="printer" class="h-4 w-4" /> Cetak
            </button>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <p class="card-title">Informasi Setoran</p>
                <x-badge :color="$deposit->status_color" dot>{{ $deposit->status_label }}</x-badge>
            </div>
            <div class="card-body">
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <p class="stat-label">Petugas</p>
                        <p class="mt-1 text-sm font-bold text-slate-800">{{ $deposit->collector->name }}</p>
                        <p class="text-xs text-slate-500">{{ $deposit->collector->email }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Nominal Setoran</p>
                        <p class="mt-1 text-2xl font-extrabold text-brand-700">{{ rupiah($deposit->total_cash_amount) }}</p>
                    </div>
                    <div>
                        <p class="stat-label">Waktu Diajukan</p>
                        <p class="mt-1 text-sm font-bold text-slate-800">{{ tanggal_id($deposit->deposited_at, true) }} WIB</p>
                    </div>
                    <div>
                        <p class="stat-label">Waktu Verifikasi</p>
                        <p class="mt-1 text-sm font-bold text-slate-800">{{ $deposit->verified_at ? tanggal_id($deposit->verified_at, true) . ' WIB' : '-' }}</p>
                        <p class="text-xs text-slate-500">{{ $deposit->verifier?->name ? 'oleh ' . $deposit->verifier->name : '' }}</p>
                    </div>
                </div>

                @if ($deposit->notes)
                    <div class="mt-5 rounded-xl bg-slate-50 p-4">
                        <p class="stat-label">Catatan</p>
                        <p class="mt-1 whitespace-pre-line text-sm text-slate-700">{{ $deposit->notes }}</p>
                    </div>
                @endif

                @if ($deposit->status === 'pending')
                    <div class="mt-5 rounded-xl border border-accent-200 bg-accent-50 p-4 text-xs text-accent-800">
                        <p class="flex items-center gap-2 font-bold">
                            <x-icon name="clock" class="h-4 w-4" /> Menunggu verifikasi admin
                        </p>
                        <p class="mt-1">Pastikan uang fisik sebesar {{ rupiah($deposit->total_cash_amount) }} sudah diterima admin sebelum verifikasi dilakukan.</p>
                    </div>
                @endif
            </div>
        </div>

        <div class="space-y-4 no-print">
            @if (auth()->user()->isAdmin() && $deposit->status === 'pending')
                <div class="card">
                    <div class="card-header">
                        <p class="card-title">Verifikasi Setoran</p>
                    </div>
                    <div class="card-body space-y-3">
                        <form method="POST" action="{{ route('deposits.verify', $deposit) }}"
                            data-confirm="Verifikasi setoran {{ $deposit->deposit_code }} sebesar {{ rupiah($deposit->total_cash_amount) }}? Saldo akan masuk kas utama.">
                            @csrf
                            <button type="submit" class="btn-emerald w-full">
                                <x-icon name="check" class="h-4 w-4" /> Verifikasi & Terima Uang
                            </button>
                        </form>

                        <form method="POST" action="{{ route('deposits.reject', $deposit) }}"
                            data-confirm="Tolak setoran ini? Dana akan dikembalikan ke kas pegangan petugas.">
                            @csrf
                            <label class="label" for="reason">Alasan penolakan</label>
                            <input id="reason" name="reason" class="input input-sm" placeholder="Contoh: uang fisik kurang Rp 50.000">
                            <button type="submit" class="btn-danger btn-sm mt-2 w-full">
                                <x-icon name="x" class="h-4 w-4" /> Tolak Setoran
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            @if (auth()->user()->isPetugas() && $deposit->status === 'pending')
                <div class="card">
                    <div class="card-header">
                        <p class="card-title">Batalkan Pengajuan</p>
                    </div>
                    <div class="card-body">
                        <form method="POST" action="{{ route('deposits.cancel', $deposit) }}"
                            data-confirm="Batalkan pengajuan setoran ini? Transaksi akan kembali ke kas pegangan Anda.">
                            @csrf
                            <button type="submit" class="btn-danger w-full">
                                <x-icon name="x" class="h-4 w-4" /> Batalkan Setoran
                            </button>
                        </form>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="card-header">
                    <p class="card-title">Alur Dana</p>
                </div>
                <div class="card-body space-y-2 text-xs text-slate-600">
                    <p>1. Petugas menagih tunai ke pelanggan &rarr; kas pegangan.</p>
                    <p>2. Petugas mengajukan setoran &rarr; status pending.</p>
                    <p>3. Admin verifikasi &rarr; saldo pindah ke kas utama.</p>
                    <p>4. Jika ditolak &rarr; dana kembali ke kas pegangan petugas.</p>
                </div>
            </div>
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="card-header">
            <p class="card-title">Rincian Transaksi dalam Setoran</p>
            <span class="text-xs text-slate-500">{{ $deposit->payments->count() }} transaksi</span>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[700px]">
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Tanggal Bayar</th>
                        <th class="table-th">Pelanggan</th>
                        <th class="table-th">Tagihan</th>
                        <th class="table-th text-right">Nominal</th>
                        <th class="table-th text-right">Komisi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($deposit->payments as $payment)
                        <tr class="table-row">
                            <td class="table-td text-xs">{{ tanggal_id($payment->paid_at, true) }}</td>
                            <td class="table-td">
                                <p class="text-sm font-bold text-slate-800">{{ $payment->invoice->customer->name }}</p>
                                <p class="text-[11px] text-slate-500">{{ $payment->invoice->customer->customer_code }}</p>
                            </td>
                            <td class="table-td text-xs">{{ $payment->invoice->invoice_number }}</td>
                            <td class="table-td text-right font-bold text-slate-800">{{ rupiah($payment->amount_paid) }}</td>
                            <td class="table-td text-right text-xs font-semibold text-accent-700">{{ rupiah($payment->commission_earned) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">
                                <x-empty title="Tidak ada transaksi" message="Setoran ini tidak memiliki transaksi terlampir." icon="wallet" />
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if ($deposit->payments->count())
                    <tfoot class="border-t border-slate-200 bg-slate-50/60">
                        <tr>
                            <td colspan="3" class="table-td text-right text-xs font-bold uppercase tracking-wide text-slate-500">Total</td>
                            <td class="table-td text-right font-extrabold text-slate-900">{{ rupiah($deposit->payments->sum('amount_paid')) }}</td>
                            <td class="table-td text-right font-bold text-accent-700">{{ rupiah($deposit->payments->sum('commission_earned')) }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
