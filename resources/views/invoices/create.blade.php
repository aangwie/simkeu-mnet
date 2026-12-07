@extends('layouts.app')

@section('title', 'Buat Tagihan')

@section('content')
    <x-page-header title="Buat Tagihan Manual" subtitle="Buat tagihan untuk satu pelanggan pada periode tertentu" icon="document">
        <x-slot:actions>
            <a href="{{ route('invoices.index') }}" class="btn-outline btn-sm">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    <div class="grid gap-4 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <p class="card-title">Formulir Tagihan</p>
            </div>
            <form method="POST" action="{{ route('invoices.store') }}" class="card-body space-y-4">
                @csrf

                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label" for="customer_id">Pelanggan <span class="text-brand-600">*</span></label>
                        <select id="customer_id" name="customer_id" required class="select">
                            <option value="">Pilih pelanggan...</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" @selected((string) old('customer_id', $selected) === (string) $customer->id)>
                                    {{ $customer->name }} — {{ $customer->customer_code }} ({{ rupiah($customer->monthly_fee) }})
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="label" for="billing_period">Periode Tagihan <span class="text-brand-600">*</span></label>
                        <input id="billing_period" type="month" name="billing_period" value="{{ old('billing_period', $period) }}" required class="input">
                    </div>

                    <div>
                        <label class="label" for="amount">Nominal Tagihan (Rp) <span class="text-brand-600">*</span></label>
                        <input id="amount" type="number" name="amount" min="1" step="1000" value="{{ old('amount', 150000) }}" required class="input">
                    </div>

                    <div>
                        <label class="label" for="due_date">Jatuh Tempo <span class="text-brand-600">*</span></label>
                        <input id="due_date" type="date" name="due_date" value="{{ old('due_date', now()->startOfMonth()->addDays(9)->toDateString()) }}" required class="input">
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    <a href="{{ route('invoices.index') }}" class="btn-outline btn-sm">Batal</a>
                    <button type="submit" class="btn-primary btn-sm">
                        <x-icon name="check" class="h-4 w-4" /> Simpan Tagihan
                    </button>
                </div>
            </form>
        </div>

        <div class="space-y-4">
            <div class="card">
                <div class="card-header">
                    <p class="card-title">Tips</p>
                </div>
                <div class="card-body space-y-3 text-xs text-slate-600">
                    <p>Nominal tagihan otomatis mengikuti biaya bulanan pelanggan jika Anda memilih pelanggan terlebih dahulu.</p>
                    <p>Gunakan menu <span class="font-bold text-slate-800">Tagihan Massal</span> di halaman tagihan untuk membuat tagihan semua pelanggan aktif sekaligus.</p>
                    <p>Satu pelanggan hanya dapat memiliki satu tagihan per periode.</p>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const customerSelect = document.getElementById('customer_id');
            const amountInput = document.getElementById('amount');

            const fees = @json($customers->mapWithKeys(fn ($customer) => [$customer->id => (float) $customer->monthly_fee]));

            customerSelect?.addEventListener('change', () => {
                const fee = fees[customerSelect.value];
                if (fee !== undefined && amountInput) {
                    amountInput.value = fee;
                }
            });
        });
    </script>
@endpush
