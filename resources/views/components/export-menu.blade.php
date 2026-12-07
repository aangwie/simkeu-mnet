@props(['dataset', 'label' => 'Ekspor', 'compact' => false])

@php
    $query = collect(request()->query())->except('page')->all();
    $pdfUrl = route('exports.download', array_merge($query, ['dataset' => $dataset, 'format' => 'pdf']));
    $excelUrl = route('exports.download', array_merge($query, ['dataset' => $dataset, 'format' => 'xlsx']));
@endphp

<div class="relative" data-dropdown>
    <button type="button" data-dropdown-trigger
        class="{{ $compact ? 'btn-outline btn-sm' : 'btn-outline btn-sm' }}"
        title="Unduh data sesuai filter aktif">
        <x-icon name="download" class="h-4 w-4" />
        <span class="hidden sm:inline">{{ $label }}</span>
        <x-icon name="chevron-down" class="h-3.5 w-3.5 opacity-60" />
    </button>

    <div data-dropdown-menu
        class="absolute right-0 z-40 mt-2 hidden w-52 overflow-hidden rounded-xl border border-slate-200 bg-white py-1 shadow-xl shadow-slate-900/10">
        <p class="px-3 pb-1 pt-2 text-[10px] font-bold uppercase tracking-wider text-slate-400">Unduh laporan</p>

        <a href="{{ $pdfUrl }}" target="_blank" rel="noopener"
            class="flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-brand-50 hover:text-brand-800">
            <span class="grid h-7 w-7 place-items-center rounded-lg bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                <x-icon name="document" class="h-3.5 w-3.5" />
            </span>
            <span class="flex-1">
                Cetak PDF
                <span class="block text-[10px] font-medium text-slate-400">A4 siap cetak</span>
            </span>
        </a>

        <a href="{{ $excelUrl }}"
            class="flex items-center gap-2.5 px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-emerald-50 hover:text-emerald-800">
            <span class="grid h-7 w-7 place-items-center rounded-lg bg-emerald-50 text-emerald-600 ring-1 ring-emerald-100">
                <x-icon name="chart" class="h-3.5 w-3.5" />
            </span>
            <span class="flex-1">
                Unduh Excel
                <span class="block text-[10px] font-medium text-slate-400">.xlsx dengan total</span>
            </span>
        </a>
    </div>
</div>
