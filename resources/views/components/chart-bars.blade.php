@props(['series' => [], 'showExpense' => true, 'height' => 'h-44 sm:h-52'])

@php
    $max = collect($series)->flatMap(fn ($row) => $showExpense ? [$row['income'], $row['expense']] : [$row['income']])->max();
    $max = max(1, (float) $max);
    $totalIncome = collect($series)->sum('income');
    $totalExpense = $showExpense ? collect($series)->sum('expense') : 0;
@endphp

<div {{ $attributes }}>
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 text-xs">
        <div class="flex items-center gap-4">
            <span class="inline-flex items-center gap-1.5 font-semibold text-slate-600">
                <span class="h-2.5 w-2.5 rounded-sm bg-brand-600"></span> Masuk
            </span>
            @if ($showExpense)
                <span class="inline-flex items-center gap-1.5 font-semibold text-slate-600">
                    <span class="h-2.5 w-2.5 rounded-sm bg-accent-500"></span> Keluar
                </span>
            @endif
        </div>
        <span class="font-bold text-slate-500">
            {{ rupiah_short($totalIncome) }}@if ($showExpense) <span class="text-slate-300">/</span> {{ rupiah_short($totalExpense) }}@endif
        </span>
    </div>

    <div class="flex {{ $height }} items-end gap-2 sm:gap-3">
        @foreach ($series as $row)
            @php
                $incomeHeight = max(3, ($row['income'] / $max) * 100);
                $expenseHeight = max(3, (($row['expense'] ?? 0) / $max) * 100);
            @endphp
            <div class="flex h-full flex-1 flex-col justify-end gap-1">
                <div class="flex h-full items-end justify-center gap-1">
                    <div class="group relative w-full max-w-3 rounded-t-md bg-gradient-to-t from-brand-600 to-brand-400 transition hover:from-brand-700 hover:to-brand-500"
                        style="height: {{ $incomeHeight }}%" title="Masuk {{ rupiah($row['income']) }}"></div>
                    @if ($showExpense)
                        <div class="group relative w-full max-w-3 rounded-t-md bg-gradient-to-t from-accent-500 to-accent-300 transition hover:from-accent-600 hover:to-accent-400"
                            style="height: {{ $expenseHeight }}%" title="Keluar {{ rupiah($row['expense']) }}"></div>
                    @endif
                </div>
                <p class="truncate text-center text-[10px] font-semibold uppercase tracking-wide text-slate-400 sm:text-[11px]">
                    {{ $row['label'] }}
                </p>
            </div>
        @endforeach
    </div>
</div>
