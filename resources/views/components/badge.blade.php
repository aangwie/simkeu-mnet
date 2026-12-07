@props(['color' => 'slate', 'dot' => false])

@php
    $classes = match ($color) {
        'emerald' => 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200',
        'orange' => 'bg-accent-50 text-accent-700 ring-1 ring-accent-200',
        'red' => 'bg-brand-50 text-brand-700 ring-1 ring-brand-200',
        'blue' => 'bg-sky-50 text-sky-700 ring-1 ring-sky-200',
        'slate' => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
        default => 'bg-slate-100 text-slate-600 ring-1 ring-slate-200',
    };

    $dotColor = match ($color) {
        'emerald' => 'bg-emerald-500',
        'orange' => 'bg-accent-500',
        'red' => 'bg-brand-500',
        'blue' => 'bg-sky-500',
        default => 'bg-slate-400',
    };
@endphp

<span {{ $attributes->merge(['class' => 'badge '.$classes]) }}>
    @if ($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dotColor }}"></span>
    @endif
    {{ $slot }}
</span>
