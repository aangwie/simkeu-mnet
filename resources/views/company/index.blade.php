@extends('layouts.app')

@section('title', 'Data Perusahaan')

@section('content')
    <x-page-header title="Data Perusahaan" subtitle="Identitas pemilik jaringan yang tampil pada aplikasi, favicon, dan dokumen cetak" icon="building">
        <x-slot:actions>
            <a href="{{ route('company.favicon') }}" target="_blank" rel="noopener" class="btn-outline btn-sm">
                <x-icon name="eye" class="h-4 w-4" /> Lihat Favicon
            </a>
        </x-slot:actions>
    </x-page-header>

    <form method="POST" action="{{ route('company.update') }}" enctype="multipart/form-data" class="grid gap-4 lg:grid-cols-3">
        @csrf

        {{-- Form data --}}
        <div class="card lg:col-span-2">
            <div class="card-header">
                <p class="card-title">Identitas Perusahaan</p>
                <x-badge :color="$company->exists ? 'emerald' : 'orange'" dot>
                    {{ $company->exists ? 'Tersimpan' : 'Belum disimpan' }}
                </x-badge>
            </div>

            <div class="card-body space-y-4">
                <div>
                    <label class="label" for="name">Nama Perusahaan <span class="text-brand-600">*</span></label>
                    <input id="name" name="name" value="{{ old('name', $company->name) }}" required
                        maxlength="150" class="input" placeholder="Contoh: PT Net Kita Jaya">
                </div>

                <div>
                    <label class="label" for="phone">Nomor Perusahaan</label>
                    <input id="phone" name="phone" value="{{ old('phone', $company->phone) }}" maxlength="50"
                        class="input" inputmode="tel" placeholder="Contoh: 021-5551234 / 0812-3456-7890">
                </div>

                <div>
                    <label class="label" for="address">Alamat</label>
                    <textarea id="address" name="address" rows="3" maxlength="500" class="input"
                        placeholder="Jalan, nomor, RT/RW, kelurahan, kecamatan, kota">{{ old('address', $company->address) }}</textarea>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                    <p class="text-xs font-bold uppercase tracking-wide text-slate-500">Logo Perusahaan</p>

                    <div class="mt-3">
                        <label class="label" for="logo">Unggah Logo</label>
                        <input id="logo" name="logo" type="file" accept="image/png,image/jpeg,image/webp"
                            class="input file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-brand-700">
                        <p class="mt-1 text-[11px] text-slate-500">
                            PNG, JPG, atau WEBP. Maksimal <span class="font-bold text-slate-700">500 KB</span>.
                            Disarankan berbentuk persegi (misal 512&times;512 px) agar favicon tampil rapi.
                        </p>
                    </div>

                    <div class="mt-3 rounded-lg bg-white p-3 text-[11px] text-slate-600 ring-1 ring-slate-200">
                        <p class="font-bold text-slate-700">Cara penyimpanan</p>
                        <p class="mt-1">Logo diubah menjadi <span class="font-mono">base64</span> dan disimpan langsung pada tabel
                            <span class="font-mono">companies</span> (kolom <span class="font-mono">logo_base64</span>), lalu
                            disajikan sebagai favicon seluruh halaman melalui rute <span class="font-mono">/favicon.ico</span>.</p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2 border-t border-slate-100 pt-4">
                    @if ($company->hasLogo())
                        <button type="submit" form="remove-logo-form" class="btn-danger btn-sm mr-auto"
                            data-confirm="Hapus logo perusahaan? Favicon akan kembali ke ikon bawaan.">
                            <x-icon name="trash" class="h-4 w-4" /> Hapus Logo
                        </button>
                    @endif

                    <a href="{{ route('dashboard') }}" class="btn-outline btn-sm">Batal</a>
                    <button type="submit" class="btn-primary btn-sm">
                        <x-icon name="check" class="h-4 w-4" /> Simpan Data
                    </button>
                </div>
            </div>
        </div>

        {{-- Pratinjau --}}
        <div class="space-y-4">
            <div class="card">
                <div class="card-header">
                    <p class="card-title">Pratinjau Logo</p>
                    @if ($company->hasLogo())
                        <x-badge color="emerald" dot>{{ $company->logoSizeLabel() }}</x-badge>
                    @endif
                </div>
                <div class="card-body">
                    <div class="flex flex-col items-center gap-3 rounded-xl bg-gradient-to-br from-brand-900 via-brand-800 to-brand-950 p-6">
                        @if ($company->hasLogo())
                            <img src="{{ route('company.logo') }}" alt="Logo {{ $company->name }}"
                                class="h-20 w-20 rounded-2xl bg-white object-contain p-1.5 shadow-lg ring-1 ring-white/30">
                        @else
                            <span class="grid h-20 w-20 place-items-center rounded-2xl bg-white/10 text-white ring-1 ring-white/25">
                                <x-icon name="building" class="h-9 w-9" />
                            </span>
                        @endif

                        <div class="text-center">
                            <p class="truncate text-sm font-extrabold text-white">{{ $company->name ?: 'Nama Perusahaan' }}</p>
                            <p class="mt-0.5 text-[11px] text-brand-200">{{ $company->phone ?: 'Nomor belum diisi' }}</p>
                        </div>
                    </div>

                    <dl class="mt-4 space-y-2.5 text-xs">
                        <div class="flex items-start justify-between gap-3">
                            <dt class="font-bold uppercase tracking-wide text-slate-500">Tipe file</dt>
                            <dd class="text-right font-mono font-semibold text-slate-800">{{ $company->logo_mime ?: '-' }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="font-bold uppercase tracking-wide text-slate-500">Ukuran</dt>
                            <dd class="text-right font-semibold text-slate-800">{{ $company->logoSizeLabel() }}</dd>
                        </div>
                        <div class="flex items-start justify-between gap-3">
                            <dt class="font-bold uppercase tracking-wide text-slate-500">Terakhir diubah</dt>
                            <dd class="text-right font-semibold text-slate-800">
                                {{ $company->exists && $company->updated_at ? tanggal_id($company->updated_at, true) : '-' }}
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="card">
                <div class="card-header">
                    <p class="card-title">Pratinjau Favicon</p>
                </div>
                <div class="card-body space-y-3">
                    <div class="flex items-center gap-3">
                        <img src="{{ route('company.favicon') }}" alt="Favicon" class="h-8 w-8 rounded-md ring-1 ring-slate-200">
                        <img src="{{ route('company.favicon') }}" alt="Favicon" class="h-5 w-5 rounded ring-1 ring-slate-200">
                        <img src="{{ route('company.favicon') }}" alt="Favicon" class="h-4 w-4 rounded-sm ring-1 ring-slate-200">
                        <span class="ml-auto text-[11px] font-semibold text-slate-500">16 / 20 / 32 px</span>
                    </div>
                    <p class="text-[11px] leading-relaxed text-slate-500">
                        Favicon diperbarui otomatis di seluruh halaman. Bila tampilan tab browser belum berubah,
                        lakukan hard refresh (<span class="font-mono">Ctrl + F5</span>).
                    </p>
                </div>
            </div>

            <div class="rounded-2xl border border-accent-200 bg-accent-50 p-4 text-xs text-accent-800">
                <p class="flex items-center gap-2 font-bold"><x-icon name="warning" class="h-4 w-4" /> Catatan</p>
                <p class="mt-1.5">Nama perusahaan dipakai pada judul halaman, sidebar, halaman login, dan kop dokumen PDF.
                    Perubahan langsung berlaku setelah disimpan.</p>
            </div>
        </div>
    </form>

    <form id="remove-logo-form" method="POST" action="{{ route('company.logo.destroy') }}" class="hidden">
        @csrf
        @method('DELETE')
    </form>
@endsection
