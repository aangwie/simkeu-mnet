<?php

use App\Models\Company;
use Carbon\Carbon;
use Illuminate\Support\Carbon as SupportCarbon;

if (! function_exists('rupiah')) {
    /**
     * Format angka menjadi rupiah, contoh: Rp 1.500.000.
     */
    function rupiah(float|int|string|null $amount, bool $withPrefix = true): string
    {
        $value = (float) ($amount ?? 0);
        $formatted = number_format($value, 0, ',', '.');

        return $withPrefix ? 'Rp '.$formatted : $formatted;
    }
}

if (! function_exists('rupiah_short')) {
    /**
     * Format ringkas untuk kartu statistik, contoh: Rp 1,5 jt.
     */
    function rupiah_short(float|int|string|null $amount): string
    {
        $value = (float) ($amount ?? 0);
        $abs = abs($value);

        return match (true) {
            $abs >= 1_000_000_000 => 'Rp '.number_format($value / 1_000_000_000, 1, ',', '.').' M',
            $abs >= 1_000_000 => 'Rp '.number_format($value / 1_000_000, 1, ',', '.').' jt',
            $abs >= 1_000 => 'Rp '.number_format($value / 1_000, 0, ',', '.').' rb',
            default => 'Rp '.number_format($value, 0, ',', '.'),
        };
    }
}

if (! function_exists('periode_id')) {
    /**
     * Nama periode dalam bahasa Indonesia, contoh: Desember 2026.
     */
    function periode_id(string|Carbon|SupportCarbon|null $date): string
    {
        if (! $date) {
            return '-';
        }

        $carbon = $date instanceof Carbon || $date instanceof SupportCarbon
            ? $date
            : Carbon::parse($date);

        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
        ];

        return $months[(int) $carbon->month].' '.$carbon->year;
    }
}

if (! function_exists('tanggal_id')) {
    /**
     * Tanggal singkat bahasa Indonesia, contoh: 07 Des 2026.
     */
    function tanggal_id(string|Carbon|SupportCarbon|null $date, bool $withTime = false): string
    {
        if (! $date) {
            return '-';
        }

        $carbon = $date instanceof Carbon || $date instanceof SupportCarbon
            ? $date
            : Carbon::parse($date);

        $months = [
            1 => 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun',
            'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
        ];

        $result = $carbon->format('d').' '.$months[(int) $carbon->month].' '.$carbon->format('Y');

        return $withTime ? $result.' '.$carbon->format('H:i') : $result;
    }
}

if (! function_exists('month_options')) {
    /**
     * Daftar opsi periode bulan (YYYY-MM) untuk filter laporan.
     *
     * @return array<string, string>
     */
    function month_options(int $back = 12, int $forward = 0): array
    {
        $options = [];
        $cursor = now()->startOfMonth()->subMonths($back);

        for ($i = 0; $i <= $back + $forward; $i++) {
            $options[$cursor->format('Y-m')] = periode_id($cursor);
            $cursor->addMonth();
        }

        return array_reverse($options, true);
    }
}

if (! function_exists('percent')) {
    function percent(float|int $part, float|int $total): float
    {
        return $total > 0 ? round(($part / $total) * 100, 1) : 0.0;
    }
}

if (! function_exists('company')) {
    /**
     * Profil perusahaan aktif (nama, alamat, telepon, logo base64).
     */
    function company(): Company
    {
        return Company::current();
    }
}

if (! function_exists('company_name')) {
    /**
     * Nama perusahaan untuk judul halaman & dokumen.
     */
    function company_name(): string
    {
        $name = company()->name;

        return $name !== '' ? $name : (string) config('app.name', 'SIMKEU RT/RW Net');
    }
}

if (! function_exists('company_favicon_url')) {
    /**
     * URL favicon dinamis yang mengikuti logo perusahaan.
     */
    function company_favicon_url(): string
    {
        return route('company.favicon');
    }
}
