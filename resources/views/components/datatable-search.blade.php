@props(['placeholder' => 'Cari data...', 'name' => 'q', 'id' => null])

<div class="relative" data-datatable-search-wrap>
    <span class="pointer-events-none absolute inset-y-0 left-0 grid w-10 place-items-center text-slate-400">
        <x-icon name="search" class="h-4 w-4" />
    </span>

    <input type="text" id="{{ $id ?? $name }}" name="{{ $name }}" value="{{ request('q') }}" data-datatable-search
        placeholder="{{ $placeholder }}" autocomplete="off" spellcheck="false" inputmode="search"
        aria-label="{{ $placeholder }}" class="input pl-10 pr-10"
        onkeydown="if (event.key === 'Enter') { event.preventDefault(); }">

    <button type="button" data-datatable-clear
        class="absolute inset-y-0 right-0 grid w-10 place-items-center text-slate-400 transition hover:text-brand-600 {{ request('q') ? '' : 'hidden' }}"
        aria-label="Hapus pencarian">
        <x-icon name="x" class="h-4 w-4" />
    </button>

    <div data-datatable-suggestions
        class="absolute left-0 right-0 top-full z-30 mt-1 hidden max-h-64 overflow-y-auto rounded-xl border border-slate-200 bg-white py-1 shadow-xl shadow-slate-900/10"></div>
</div>
