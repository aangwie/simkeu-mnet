@extends('layouts.app')

@section('title', 'Catat Pembayaran')

@section('content')
    <x-page-header title="Catat Pembayaran" subtitle="Pilih tagihan lalu masukkan nominal pembayaran" icon="wallet">
        <x-slot:actions>
            <a href="{{ route('payments.index') }}" class="btn-outline btn-sm">Riwayat Pembayaran</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-5">
        {{-- Form pembayaran --}}
        <div class="lg:order-2 lg:col-span-2">
            <div class="card lg:sticky lg:top-20">
                <div class="card-header">
                    <p class="card-title">Formulir Pembayaran</p>
                </div>

                @if ($selectedInvoice)
                    <form method="POST" action="{{ route('payments.store') }}" enctype="multipart/form-data" class="card-body space-y-4">
                        @csrf
                        <input type="hidden" name="invoice_id" value="{{ $selectedInvoice->id }}">

                        <div class="rounded-xl bg-slate-50 p-4">
                            <p class="text-[11px] font-bold uppercase tracking-wide text-slate-500">Tagihan terpilih</p>
                            <p class="mt-1 text-sm font-extrabold text-slate-900">{{ $selectedInvoice->customer->name }}</p>
                            <p class="text-xs text-slate-500">{{ $selectedInvoice->invoice_number }} &middot; {{ $selectedInvoice->period_label }}</p>
                            <div class="mt-3 grid grid-cols-2 gap-2 text-xs">
                                <div>
                                    <p class="text-slate-500">Total tagihan</p>
                                    <p class="font-bold text-slate-800">{{ rupiah($selectedInvoice->amount) }}</p>
                                </div>
                                <div>
                                    <p class="text-slate-500">Sisa tagihan</p>
                                    <p class="font-extrabold text-brand-700">{{ rupiah($selectedInvoice->remaining_amount) }}</p>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="label" for="payment_method">Metode Pembayaran <span class="text-brand-600">*</span></label>
                            <select id="payment_method" name="payment_method" required class="select">
                                @if (auth()->user()->isPetugas())
                                    <option value="cash_collector" @selected(old('payment_method', 'cash_collector') === 'cash_collector')>Tunai via Petugas (kas pegangan)</option>
                                @else
                                    <option value="transfer_admin" @selected(old('payment_method', 'transfer_admin') === 'transfer_admin')>Transfer ke Admin (kas utama)</option>
                                    <option value="cash_admin" @selected(old('payment_method') === 'cash_admin')>Tunai ke Admin (kas utama)</option>
                                @endif
                            </select>
                        </div>

                        <div>
                            <label class="label" for="amount_paid">Nominal Dibayar (Rp) <span class="text-brand-600">*</span></label>
                            <input id="amount_paid" type="number" name="amount_paid" min="1" step="1000" required
                                value="{{ old('amount_paid', (int) $selectedInvoice->remaining_amount) }}" class="input">
                            <p class="mt-1 text-[11px] text-slate-500">Maksimal {{ rupiah($selectedInvoice->remaining_amount) }}.</p>
                        </div>

                        <div>
                            <label class="label" for="paid_at">Tanggal & Waktu Bayar</label>
                            <input id="paid_at" type="datetime-local" name="paid_at" value="{{ old('paid_at', now()->format('Y-m-d\TH:i')) }}" class="input">
                        </div>

                        <div>
                            <label class="label" for="proof">Bukti Transfer (opsional)</label>
                            <input id="proof" type="file" name="proof" accept="image/*" class="input file:mr-3 file:rounded-lg file:border-0 file:bg-slate-100 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-slate-600">
                            <p class="mt-1 text-[11px] text-slate-500">JPG, PNG, atau WEBP maksimal 2 MB.</p>
                        </div>

                        <div class="rounded-xl border border-accent-200 bg-accent-50 p-3 text-[11px] text-accent-800">
                            @if (auth()->user()->isPetugas())
                                Pembayaran tunai akan menambah kas pegangan Anda dan komisi otomatis dihitung sesuai skema honor.
                            @else
                                Pembayaran transfer atau tunai ke admin langsung menambah kas utama. Pembayaran tunai lewat petugas dicatat oleh petugas masing-masing.
                            @endif
                        </div>

                        <button type="submit" class="btn-primary w-full">
                            <x-icon name="check" class="h-4 w-4" /> Simpan Pembayaran
                        </button>
                    </form>
                @else
                    <x-empty title="Belum ada tagihan dipilih" message="Pilih salah satu tagihan di daftar sebelah untuk mulai mencatat pembayaran." icon="document" />
                @endif
            </div>
        </div>

        {{-- Daftar tagihan --}}
        <div class="lg:order-1 lg:col-span-3">
            <div class="card">
                <div class="card-header">
                    <div>
                        <p class="card-title">Tagihan Belum Lunas</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $invoices->count() }} tagihan ditampilkan</p>
                    </div>
                    <form method="GET" class="flex items-center gap-2">
                        @if ($selectedInvoice)
                            <input type="hidden" name="invoice" value="{{ $selectedInvoice->id }}">
                        @endif
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 grid w-9 place-items-center text-slate-400">
                                <x-icon name="search" class="h-4 w-4" />
                            </span>
                            <input name="q" value="{{ request('q') }}" placeholder="Cari pelanggan..." class="input input-sm w-44 pl-9 sm:w-56">
                        </div>
                        <button type="submit" class="btn-outline btn-sm">Cari</button>
                    </form>
                </div>

                <div class="max-h-[70vh] divide-y divide-slate-100 overflow-y-auto">
                    @forelse ($invoices as $invoice)
                        @php $isSelected = $selectedInvoice && $selectedInvoice->id === $invoice->id; @endphp
                        <a href="{{ route('payments.create', ['invoice' => $invoice->id, 'q' => request('q')]) }}"
                            class="flex items-center gap-3 px-5 py-3 transition {{ $isSelected ? 'bg-brand-50/70 ring-1 ring-inset ring-brand-200' : 'hover:bg-slate-50' }}">
                            <x-avatar :name="$invoice->customer->name" size="sm" :color="$isSelected ? 'brand' : 'slate'" />
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-bold text-slate-800">{{ $invoice->customer->name }}</p>
                                <p class="truncate text-[11px] text-slate-500">
                                    {{ $invoice->invoice_number }} &middot; {{ $invoice->period_label }} &middot; JT {{ tanggal_id($invoice->due_date) }}
                                </p>
                            </div>
                            <div class="text-right">
                                <p class="text-sm font-extrabold text-brand-700">{{ rupiah($invoice->remaining_amount) }}</p>
                                @if ($invoice->is_overdue)
                                    <x-badge color="red" class="mt-1">Terlambat</x-badge>
                                @else
                                    <x-badge color="orange" class="mt-1">Belum bayar</x-badge>
                                @endif
                            </div>
                            <x-icon name="chevron-right" class="h-4 w-4 shrink-0 text-slate-300" />
                        </a>
                    @empty
                        <x-empty title="Tidak ada tagihan" message="Semua tagihan sudah lunas atau tidak ada yang cocok dengan pencarian." icon="check" />
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endsection
