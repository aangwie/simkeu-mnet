<?php

namespace App\Exports;

/**
 * Nilai hasil olahan data yang siap diekspor ke PDF maupun Excel.
 */
final class ExportDefinition
{
    /**
     * @param  array<int, array{label:string, align?:string, format?:string, width?:int}>  $columns
     * @param  array<int, array<int, mixed>>  $rows
     * @param  array<int, mixed>  $totals  Baris total (indeks kolom => nilai)
     * @param  array<string, string>  $meta  Ringkasan filter yang ditampilkan pada dokumen
     */
    public function __construct(
        public string $key,
        public string $title,
        public string $subtitle,
        public array $columns,
        public array $rows,
        public array $totals = [],
        public array $meta = [],
        public string $orientation = 'landscape',
    ) {}

    /**
     * Nama file tanpa ekstensi, contoh: pelanggan-20261207-1045.
     */
    public function baseFilename(): string
    {
        return $this->key.'-'.now()->format('Ymd-His');
    }

    public function filename(string $extension): string
    {
        return $this->baseFilename().'.'.$extension;
    }

    public function generatedAt(): string
    {
        return now()->translatedFormat('d F Y H:i').' WIB';
    }

    public function hasTotals(): bool
    {
        return $this->totals !== [];
    }
}
