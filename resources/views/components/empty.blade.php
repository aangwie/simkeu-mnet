@props(['title' => 'Belum ada data', 'message' => null, 'icon' => 'folder'])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center gap-3 px-6 py-12 text-center']) }}>
    <span class="grid h-14 w-14 place-items-center rounded-2xl bg-slate-100 text-slate-400">
        <x-icon :name="$icon" class="h-6 w-6" />
    </span>
    <div>
        <p class="text-sm font-bold text-slate-700">{{ $title }}</p>
        @if ($message)
            <p class="mt-1 max-w-sm text-xs text-slate-500">{{ $message }}</p>
        @endif
    </div>
    @isset($slot)
        @if (trim($slot) !== '')
            <div class="mt-1">{{ $slot }}</div>
        @endif
    @endisset
</div>
