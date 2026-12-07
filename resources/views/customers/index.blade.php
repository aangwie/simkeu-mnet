@extends('layouts.app')

@section('title', 'Data Pelanggan')

@section('content')
    <x-page-header title="Data Pelanggan" :subtitle="auth()->user()->isPetugas() ? 'Daftar pelanggan di wilayah tugas Anda' : 'Kelola pelanggan, paket, dan wilayah penagihan'" icon="users">
        <x-slot:actions>
            <x-export-menu dataset="customers" />
            @if (auth()->user()->isAdmin())
                <button type="button" data-import-toggle="customer-import-panel" class="btn-outline btn-sm">
                    <x-icon name="upload" class="h-4 w-4" /> <span class="hidden sm:inline">Impor Pelanggan</span><span class="sm:hidden">Impor</span>
                </button>
                <a href="{{ route('customers.create') }}" class="btn-primary btn-sm">
                    <x-icon name="plus" class="h-4 w-4" /> Tambah Pelanggan
                </a>
            @endif
        </x-slot:actions>
    </x-page-header>

    @if (auth()->user()->isAdmin())
        <div id="customer-import-panel" class="card mb-4 {{ $errors->has('file') ? '' : 'hidden' }}">
            <div class="card-header flex-col items-stretch gap-3 sm:flex-row sm:items-center">
                <div class="min-w-0">
                    <p class="card-title">Impor Data Pelanggan</p>
                    <p class="mt-0.5 text-[11px] text-slate-500">Unggah berkas Excel sesuai template. Baris yang tidak valid akan dilewati dan dilaporkan.</p>
                </div>
                <a href="{{ route('customers.import.template') }}" class="btn-outline btn-sm shrink-0">
                    <x-icon name="download" class="h-4 w-4" /> Unduh Template .xlsx
                </a>
            </div>

            <form method="POST" action="{{ route('customers.import') }}" enctype="multipart/form-data" class="card-body space-y-3">
                @csrf
                <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto] sm:items-end">
                    <div>
                        <label class="label" for="import_file">Berkas Excel</label>
                        <input id="import_file" name="file" type="file" required accept=".xlsx,.xls"
                            class="input cursor-pointer file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-1.5 file:text-xs file:font-bold file:text-brand-700 hover:file:bg-brand-100">
                    </div>
                    <button type="submit" class="btn-primary btn-sm">
                        <x-icon name="upload" class="h-4 w-4" /> Impor Sekarang
                    </button>
                </div>
                <p class="text-[11px] text-slate-500">
                    Kolom: Nama Pelanggan, Kode Pelanggan, No. Telepon, Alamat, Wilayah, Biaya Bulanan, Status, Email Petugas.
                    Kode kosong akan dibuat otomatis. Ukuran maksimal 5 MB.
                </p>
            </form>
        </div>
    @endif

    <div class="card mb-4">
        <form method="GET" class="grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-5">
            <div class="lg:col-span-2">
                <label class="label" for="q">Cari</label>
                <x-datatable-search id="q" placeholder="Nama, kode, telepon, alamat..." />
            </div>

            <div>
                <label class="label" for="status">Status</label>
                <select id="status" name="status" class="select">
                    <option value="">Semua status</option>
                    @foreach (['active' => 'Aktif', 'isolated' => 'Isolir', 'inactive' => 'Nonaktif'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="label" for="area">Wilayah</label>
                <select id="area" name="area" class="select">
                    <option value="">Semua wilayah</option>
                    @foreach ($areas as $area)
                        <option value="{{ $area }}" @selected(request('area') === $area)>{{ $area }}</option>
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

            <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-5">
                <button type="submit" class="btn-primary btn-sm">
                    <x-icon name="search" class="h-4 w-4" /> Terapkan Filter
                </button>
                <a href="{{ route('customers.index') }}" class="btn-ghost btn-sm">Reset</a>
                <span class="ml-auto self-center text-xs text-slate-500">{{ $customers->total() }} pelanggan ditemukan</span>
            </div>
        </form>
    </div>

    <div class="card overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-slate-100 px-4 py-3">
            <p class="text-xs font-bold text-slate-600">Daftar Pelanggan</p>
            <x-datatable-status />
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[820px]" data-datatable>
                <thead class="bg-slate-50/80">
                    <tr>
                        <th class="table-th">Pelanggan</th>
                        <th class="table-th">Wilayah</th>
                        <th class="table-th">Petugas</th>
                        <th class="table-th text-right">Biaya / Bulan</th>
                        <th class="table-th text-center">Status</th>
                        <th class="table-th text-right">Piutang</th>
                        <th class="table-th text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody data-datatable-body>
                    @forelse ($customers as $customer)
                        <tr class="table-row">
                            <td class="table-td">
                                <div class="flex items-center gap-2.5">
                                    <x-avatar :name="$customer->name" size="sm" />
                                    <div class="min-w-0">
                                        <a href="{{ route('customers.show', $customer) }}" class="block truncate text-sm font-bold text-slate-800 hover:text-brand-700">{{ $customer->name }}</a>
                                        <p class="truncate text-[11px] text-slate-500">{{ $customer->customer_code }} &middot; {{ $customer->phone ?: 'Tanpa telepon' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="table-td text-xs">{{ $customer->area ?: '-' }}</td>
                            <td class="table-td text-xs">{{ $customer->collector?->name ?? '-' }}</td>
                            <td class="table-td text-right font-semibold">{{ rupiah($customer->monthly_fee) }}</td>
                            <td class="table-td text-center">
                                <x-badge :color="$customer->status_color" dot>{{ $customer->status_label }}</x-badge>
                            </td>
                            <td class="table-td text-right">
                                @if ($customer->unpaid_amount > 0)
                                    <span class="font-bold text-brand-700">{{ rupiah($customer->unpaid_amount) }}</span>
                                    <p class="text-[11px] text-slate-500">{{ $customer->unpaid_count }} tagihan</p>
                                @else
                                    <span class="text-xs font-semibold text-emerald-600">Lunas</span>
                                @endif
                            </td>
                            <td class="table-td">
                                <div class="flex items-center justify-end gap-1">
                                    <a href="{{ route('customers.show', $customer) }}" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700" title="Detail">
                                        <x-icon name="eye" class="h-4 w-4" />
                                    </a>
                                    @if (auth()->user()->isAdmin())
                                        <a href="{{ route('customers.edit', $customer) }}" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100 hover:text-slate-700" title="Ubah">
                                            <x-icon name="pencil" class="h-4 w-4" />
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <x-empty title="Pelanggan tidak ditemukan" message="Ubah filter pencarian atau tambahkan pelanggan baru." icon="users">
                                    @if (auth()->user()->isAdmin())
                                        <a href="{{ route('customers.create') }}" class="btn-primary btn-sm">Tambah Pelanggan</a>
                                    @endif
                                </x-empty>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div data-datatable-pagination>
            {{ $customers->links() }}
        </div>
    </div>
@endsection
