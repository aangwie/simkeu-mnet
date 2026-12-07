@php
    $isEdit = isset($collector);
    $action = $isEdit ? route('collectors.update', $collector) : route('collectors.store');
@endphp

<div class="grid gap-4 lg:grid-cols-3">
    <div class="card lg:col-span-2">
        <div class="card-header">
            <p class="card-title">{{ $isEdit ? 'Ubah Data Petugas' : 'Formulir Petugas Baru' }}</p>
        </div>

        <form method="POST" action="{{ $action }}" class="card-body space-y-5">
            @csrf
            @if ($isEdit)
                @method('PUT')
            @endif

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="name">Nama Lengkap <span class="text-brand-600">*</span></label>
                    <input id="name" name="name" value="{{ old('name', $collector->name ?? '') }}" required class="input" placeholder="Nama petugas">
                </div>
                <div>
                    <label class="label" for="email">Email Login <span class="text-brand-600">*</span></label>
                    <input id="email" type="email" name="email" value="{{ old('email', $collector->email ?? '') }}" required class="input" placeholder="petugas@simkeu.test">
                </div>
                <div class="sm:col-span-2">
                    <label class="label" for="password">
                        Kata Sandi {{ $isEdit ? '(kosongkan bila tidak diubah)' : '*' }}
                    </label>
                    <input id="password" type="password" name="password" {{ $isEdit ? '' : 'required' }} class="input" placeholder="Minimal 6 karakter" autocomplete="new-password">
                </div>
            </div>

            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Skema Honor</p>

                <div class="mt-3 grid gap-4 sm:grid-cols-3">
                    <div>
                        <label class="label" for="commission_type">Tipe Komisi <span class="text-brand-600">*</span></label>
                        <select id="commission_type" name="commission_type" required class="select">
                            <option value="fixed" @selected(old('commission_type', $collector->commission_type ?? 'fixed') === 'fixed')>Nominal tetap / nota</option>
                            <option value="percentage" @selected(old('commission_type', $collector->commission_type ?? 'fixed') === 'percentage')>Persentase dari nota</option>
                        </select>
                    </div>
                    <div>
                        <label class="label" for="commission_value">Nilai Komisi <span class="text-brand-600">*</span></label>
                        <input id="commission_value" type="number" name="commission_value" min="0" step="0.01"
                            value="{{ old('commission_value', $collector->commission_value ?? 5000) }}" required class="input">
                        <p class="mt-1 text-[11px] text-slate-500">Rp per nota atau persen (%) sesuai tipe.</p>
                    </div>
                    <div>
                        <label class="label" for="fixed_allowance">Tunjangan Tetap (Rp)</label>
                        <input id="fixed_allowance" type="number" name="fixed_allowance" min="0" step="1000"
                            value="{{ old('fixed_allowance', $collector->fixed_allowance ?? 0) }}" class="input">
                    </div>
                </div>

                <div class="mt-3">
                    <label class="label" for="allowance_notes">Rincian Tunjangan</label>
                    <textarea id="allowance_notes" name="allowance_notes" rows="2" class="input"
                        placeholder="Contoh: BBM Rp 100.000, Kuota internet Rp 50.000">{{ old('allowance_notes', $collector->allowance_notes ?? '') }}</textarea>
                </div>
            </div>

            <div class="grid gap-3 sm:grid-cols-2">
                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3">
                    <input type="hidden" name="can_claim_expense" value="0">
                    <input type="checkbox" name="can_claim_expense" value="1" @checked(old('can_claim_expense', $collector->can_claim_expense ?? false))
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>
                        <span class="block text-xs font-bold text-slate-800">Boleh mengajukan klaim pengeluaran</span>
                        <span class="block text-[11px] text-slate-500">Bensin, konsumsi, dan biaya lapangan lainnya.</span>
                    </span>
                </label>

                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $collector->is_active ?? true))
                        class="mt-0.5 h-4 w-4 rounded border-slate-300 text-brand-600 focus:ring-brand-500">
                    <span>
                        <span class="block text-xs font-bold text-slate-800">Akun aktif</span>
                        <span class="block text-[11px] text-slate-500">Akun nonaktif tidak dapat login ke sistem.</span>
                    </span>
                </label>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                <a href="{{ route('collectors.index') }}" class="btn-outline btn-sm">Batal</a>
                <button type="submit" class="btn-primary btn-sm">
                    <x-icon name="check" class="h-4 w-4" /> {{ $isEdit ? 'Simpan Perubahan' : 'Buat Akun Petugas' }}
                </button>
            </div>
        </form>
    </div>

    <div class="space-y-4">
        <div class="card">
            <div class="card-header">
                <p class="card-title">Simulasi Honor</p>
            </div>
            <div class="card-body space-y-2 text-xs text-slate-600">
                <p><span class="font-bold text-slate-800">Skema A (nominal tetap):</span> 20 nota tunai &times; Rp 5.000 = Rp 100.000.</p>
                <p><span class="font-bold text-slate-800">Skema B (persentase):</span> 5% &times; Rp 3.000.000 total tunai = Rp 150.000.</p>
                <p>Total hak = komisi + tunjangan tetap + bonus/denda.</p>
                <p class="rounded-lg bg-slate-50 p-2.5">Komisi hanya berlaku untuk pembayaran tunai yang ditagih petugas. Transfer langsung ke admin tidak menghasilkan komisi.</p>
            </div>
        </div>
    </div>
</div>
