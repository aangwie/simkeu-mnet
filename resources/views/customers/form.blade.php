@php
    $isEdit = isset($customer);
    $action = $isEdit ? route('customers.update', $customer) : route('customers.store');
@endphp

<div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="card-header">
            <p class="card-title">{{ $isEdit ? 'Ubah Data Pelanggan' : 'Formulir Pelanggan Baru' }}</p>
        </div>

        <form method="POST" action="{{ $action }}" class="card-body space-y-4">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="name">Nama Pelanggan <span class="text-brand-600">*</span></label>
                    <input id="name" name="name" value="{{ old('name', $customer->name ?? '') }}" required class="input" placeholder="Nama lengkap pelanggan">
                </div>

                <div>
                    <label class="label" for="customer_code">Kode Pelanggan / PPPoE</label>
                    <input id="customer_code" name="customer_code" value="{{ old('customer_code', $customer->customer_code ?? '') }}" class="input"
                        placeholder="Kosongkan untuk otomatis (PLG-0001)">
                </div>

                <div>
                    <label class="label" for="phone">Nomor Telepon / WhatsApp</label>
                    <input id="phone" name="phone" value="{{ old('phone', $customer->phone ?? '') }}" class="input" placeholder="08xxxxxxxxxx" inputmode="tel">
                </div>

                <div>
                    <label class="label" for="area">Wilayah / Blok / RT-RW</label>
                    <input id="area" name="area" value="{{ old('area', $customer->area ?? '') }}" class="input" placeholder="Contoh: Blok A - RW 01" list="area-options">
                    <datalist id="area-options">
                        @foreach (['Blok A - RW 01', 'Blok B - RW 01', 'Blok C - RW 02', 'Blok D - RW 02'] as $area)
                            <option value="{{ $area }}"></option>
                        @endforeach
                    </datalist>
                </div>

                <div>
                    <label class="label" for="assigned_collector_id">Petugas Penagihan</label>
                    <select id="assigned_collector_id" name="assigned_collector_id" class="select">
                        <option value="">Belum ditentukan</option>
                        @foreach ($collectors as $collector)
                            <option value="{{ $collector->id }}" @selected((string) old('assigned_collector_id', $customer->assigned_collector_id ?? '') === (string) $collector->id)>
                                {{ $collector->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="monthly_fee">Biaya Bulanan (Rp) <span class="text-brand-600">*</span></label>
                    <input id="monthly_fee" name="monthly_fee" type="number" min="0" step="1000"
                        value="{{ old('monthly_fee', $customer->monthly_fee ?? 150000) }}" required class="input">
                </div>

                <div>
                    <label class="label" for="status">Status Langganan <span class="text-brand-600">*</span></label>
                    <select id="status" name="status" class="select">
                        @foreach (['active' => 'Aktif', 'isolated' => 'Isolir (tertunda bayar)', 'inactive' => 'Nonaktif'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $customer->status ?? 'active') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="label" for="address">Alamat Lengkap</label>
                    <input id="address" name="address" value="{{ old('address', $customer->address ?? '') }}" class="input" placeholder="Jalan, nomor rumah, patokan">
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ $isEdit ? route('customers.show', $customer) : route('customers.index') }}" class="btn-outline btn-sm">Batal</a>
                <button type="submit" class="btn-primary btn-sm">
                    <x-icon name="check" class="h-4 w-4" />
                    {{ $isEdit ? 'Simpan Perubahan' : 'Simpan Pelanggan' }}
                </button>
            </div>
        </form>
    </div>

    <div class="space-y-4">
        <div class="card">
            <div class="card-header">
                <p class="card-title">Panduan Singkat</p>
            </div>
            <div class="card-body space-y-3 text-xs text-slate-600">
                <p><span class="font-bold text-slate-800">Kode pelanggan</span> dipakai sebagai ID pelanggan / user PPPoE. Jika dikosongkan sistem membuat otomatis.</p>
                <p><span class="font-bold text-slate-800">Wilayah</span> membantu petugas memfilter daftar pelanggan dan menentukan rute penagihan.</p>
                <p><span class="font-bold text-slate-800">Biaya bulanan</span> menjadi nilai default saat membuat tagihan massal.</p>
                <p><span class="font-bold text-slate-800">Status isolir</span> menandai pelanggan yang layanannya ditangguhkan karena tunggakan.</p>
            </div>
        </div>

        <div class="rounded-2xl border border-accent-200 bg-accent-50 p-4 text-xs text-accent-800">
            <p class="flex items-center gap-2 font-bold">
                <x-icon name="warning" class="h-4 w-4" /> Perhatian
            </p>
            <p class="mt-1.5">Menghapus pelanggan akan menghapus seluruh tagihan dan riwayat pembayarannya. Gunakan status nonaktif bila hanya ingin menghentikan layanan.</p>
        </div>
    </div>
</div>
