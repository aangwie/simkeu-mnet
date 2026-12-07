@props(['value' => 0, 'max' => 100, 'color' => 'brand', 'showLabel' => false])

@php
    $percentage = $max > 0 ? min(100, max(0, ($value / $max) * 100)) : 0;
    $bar = match ($color) {
        'emerald' => 'bg-emerald-500',
        'orange' => 'bg-accent-500',
        'red' => 'bg-brand-500',
        default => 'bg-brand-500',
    };
@endphp

<div {{ $attributes }}>
    <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
        <div class="h-full rounded-full {{ $bar }} transition-all duration-500" style="width: {{ $percentage }}%"></div>
    </div>
    @if ($showLabel)
        <p class="mt-1 text-[11px] font-semibold text-slate-500">{{ number_format($percentage, 1, ',', '.') }}%</p>
    @endif
</div>
