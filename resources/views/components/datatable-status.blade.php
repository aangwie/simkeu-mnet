<div {{ $attributes->merge(['class' => 'flex items-center gap-2 text-[11px] font-semibold text-slate-500']) }}>
    <span data-datatable-loading class="hidden items-center gap-1.5 text-brand-600">
        <span class="h-3 w-3 animate-spin rounded-full border-2 border-brand-200 border-t-brand-600"></span>
        Memuat...
    </span>
    <span data-datatable-count></span>
</div>
