@php
    $flashMessages = collect([
        'success' => session('success'),
        'error' => session('error'),
        'warning' => session('warning'),
        'info' => session('info'),
    ])->filter();

    $errorBag = $errors->any() ? $errors->all() : [];
@endphp

<div class="space-y-3">
    @foreach ($flashMessages as $type => $message)
        @php
            $styles = match ($type) {
                'success' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                'error' => 'border-brand-200 bg-brand-50 text-brand-800',
                'warning' => 'border-accent-200 bg-accent-50 text-accent-800',
                default => 'border-sky-200 bg-sky-50 text-sky-800',
            };
            $icon = match ($type) {
                'success' => 'check',
                'error' => 'warning',
                'warning' => 'warning',
                default => 'bell',
            };
        @endphp
        <div data-flash class="flex items-start gap-3 rounded-xl border px-4 py-3 text-sm font-medium shadow-sm {{ $styles }}">
            <x-icon :name="$icon" class="mt-0.5 h-4 w-4 shrink-0" />
            <p class="flex-1">{{ $message }}</p>
            <button type="button" onclick="this.closest('[data-flash]').remove()" class="rounded p-0.5 opacity-60 transition hover:opacity-100" aria-label="Tutup">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    @endforeach

    @if (count($errorBag))
        <div data-flash class="flex items-start gap-3 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800 shadow-sm">
            <x-icon name="warning" class="mt-0.5 h-4 w-4 shrink-0" />
            <div class="flex-1">
                <p class="font-bold">Terjadi kesalahan:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    @foreach ($errorBag as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" onclick="this.closest('[data-flash]').remove()" class="rounded p-0.5 opacity-60 transition hover:opacity-100" aria-label="Tutup">
                <x-icon name="x" class="h-4 w-4" />
            </button>
        </div>
    @endif
</div>
