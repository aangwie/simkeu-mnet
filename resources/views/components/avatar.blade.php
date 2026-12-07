@props(['name' => 'User', 'size' => 'md', 'color' => 'brand'])

@php
    $words = preg_split('/\s+/', trim((string) $name)) ?: [];
    $initials = '';
    foreach (array_slice($words, 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
    $initials = $initials !== '' ? $initials : 'U';

    $sizes = match ($size) {
        'sm' => 'h-8 w-8 text-[11px]',
        'lg' => 'h-14 w-14 text-lg',
        default => 'h-10 w-10 text-xs',
    };

    $palette = match ($color) {
        'emerald' => 'bg-emerald-100 text-emerald-700',
        'orange' => 'bg-accent-100 text-accent-700',
        'slate' => 'bg-slate-200 text-slate-700',
        default => 'bg-brand-100 text-brand-700',
    };
@endphp

<span {{ $attributes->merge(['class' => 'inline-grid shrink-0 place-items-center rounded-full font-extrabold '.$sizes.' '.$palette]) }}
    title="{{ $name }}">
    {{ $initials }}
</span>
