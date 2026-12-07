@extends('layouts.app')

@section('title', 'Rekap Petugas')

@section('content')
    <x-page-header title="Rekap Petugas" subtitle="Kinerja penagihan dan hak honor setiap petugas" icon="sparkles">
        <x-slot:actions>
            <x-export-menu dataset="collectors" />
            <form method="GET" class="flex items-center gap-2">
                <input type="month" name="period" value="{{ $period }}" class="input input-sm w-40" onchange="this.form.submit()">
            </form>
            <a href="{{ route('payroll.index', ['period' => $period]) }}" class="btn-outline btn-sm">Honor</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($rows as $row)
            @php
                $recap = $row['recap'];
                $collector = $row['collector'];
                $total = $recap['commission'] + $recap['allowance'];
            @endphp
            <div class="card overflow-hidden">
                <div class="border-b border-slate-100 bg-gradient-to-br from-brand-50 to-white p-4">
                    <div class="flex items-center gap-3">
                        <x-avatar :name="$collector->name" size="lg" color="orange" />
                        <div class="min-w-0">
                            <p class="truncate text-sm font-extrabold text-slate-900">{{ $collector->name }}</p>
                            <p class="truncate text-[11px] text-slate-500">{{ $collector->email }}</p>
                            <p class="mt-1 text-[11px] font-semibold text-slate-600">Periode {{ periode_id($period . '-01') }}</p>
                        </div>
                    </div>
                </div>

                <div class="p-4">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <p class="stat-label">Nota Tunai</p>
                            <p class="mt-0.5 text-base font-extrabold text-slate-900">{{ $recap['cash_transactions'] }}</p>
                        </div>
                        <div>
                            <p class="stat-label">Tunai Tertagih</p>
                            <p class="mt-0.5 text-sm font-extrabold text-slate-900">{{ rupiah($recap['cash_total']) }}</p>
                        </div>
                        <div>
                            <p class="stat-label">Komisi</p>
                            <p class="mt-0.5 text-sm font-extrabold text-accent-700">{{ rupiah($recap['commission']) }}</p>
                        </div>
                        <div>
                            <p class="stat-label">Tunjangan</p>
                            <p class="mt-0.5 text-sm font-extrabold text-emerald-700">{{ rupiah($recap['allowance']) }}</p>
                        </div>
                    </div>

                    <div class="mt-3 rounded-xl bg-brand-50 p-3">
                        <p class="text-[10px] font-bold uppercase tracking-wide text-brand-700">Total hak</p>
                        <p class="text-lg font-extrabold text-brand-700">{{ rupiah($total) }}</p>
                    </div>

                    <div class="mt-3">
                        <div class="flex items-center justify-between text-[11px] font-semibold text-slate-600">
                            <span>Pelanggan belum bayar</span>
                            <span>{{ $recap['unpaid_customers'] }} / {{ $recap['target_customers'] }}</span>
                        </div>
                        <x-progress class="mt-1.5" :value="$recap['target_customers'] - $recap['unpaid_customers']" :max="max(1, $recap['target_customers'])" color="emerald" />
                    </div>
                </div>

                <div class="flex items-center gap-2 border-t border-slate-100 p-4">
                    <a href="{{ route('payroll.index', ['period' => $period]) }}" class="btn-outline btn-sm flex-1">Lihat Honor</a>
                    <a href="{{ route('customers.index', ['collector' => $collector->id]) }}" class="btn-ghost btn-sm">Pelanggan</a>
                </div>
            </div>
        @empty
            <div class="card md:col-span-2 xl:col-span-3">
                <x-empty title="Belum ada data" message="Rekap akan muncul setelah petugas memiliki penagihan." icon="users" />
            </div>
        @endforelse
    </div>
@endsection
