@props([
    'label' => '',
    'value' => '',
    'hint' => null,
    'icon' => 'chart',
    'color' => 'brand',
    'href' => null,
])

@php
    $palette = match ($color) {
        'brand' => 'bg-brand-50 text-brand-600 ring-brand-100',
        'orange' => 'bg-accent-50 text-accent-600 ring-accent-100',
        'emerald' => 'bg-emerald-50 text-emerald-600 ring-emerald-100',
        'slate' => 'bg-slate-100 text-slate-600 ring-slate-200',
        default => 'bg-brand-50 text-brand-600 ring-brand-100',
    };
@endphp

<div {{ $attributes->merge(['class' => 'card relative overflow-hidden p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <div class="min-w-0">
            <p class="stat-label">{{ $label }}</p>
            <p class="stat-value truncate">{{ $value }}</p>
            @if ($hint)
                <p class="mt-1 text-xs font-medium text-slate-500">{{ $hint }}</p>
            @endif
        </div>
        <span class="grid h-11 w-11 shrink-0 place-items-center rounded-xl ring-1 {{ $palette }}">
            <x-icon :name="$icon" class="h-5 w-5" />
        </span>
    </div>

    @if ($href)
        <a href="{{ $href }}" class="absolute inset-0" aria-label="{{ $label }}"></a>
    @endif
</div>
