@props(['title' => '', 'subtitle' => null, 'icon' => null])

<div {{ $attributes->merge(['class' => 'mb-5 flex flex-wrap items-end justify-between gap-3']) }}>
    <div class="flex items-center gap-3">
        @if ($icon)
            <span class="grid h-11 w-11 place-items-center rounded-xl bg-brand-50 text-brand-600 ring-1 ring-brand-100">
                <x-icon :name="$icon" class="h-5 w-5" />
            </span>
        @endif
        <div>
            <h1 class="text-lg font-extrabold tracking-tight text-slate-900 sm:text-xl">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-0.5 text-xs text-slate-500 sm:text-sm">{{ $subtitle }}</p>
            @endif
        </div>
    </div>

    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
