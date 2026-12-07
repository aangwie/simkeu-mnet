<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Impor data pelanggan dari berkas Excel (.xlsx/.xls) beserta pembuatan
 * template resmi yang bisa diunduh pengguna.
 */
class CustomerImportService
{
    private const BRAND = '991B1B';

    /**
     * Kolom template: kunci internal => [judul, lebar].
     *
     * @var array<string, array{label:string, width:int}>
     */
    public const COLUMNS = [
        'name' => ['label' => 'Nama Pelanggan', 'width' => 30],
        'customer_code' => ['label' => 'Kode Pelanggan', 'width' => 18],
        'phone' => ['label' => 'No. Telepon', 'width' => 18],
        'address' => ['label' => 'Alamat', 'width' => 38],
        'area' => ['label' => 'Wilayah', 'width' => 18],
        'monthly_fee' => ['label' => 'Biaya Bulanan', 'width' => 16],
        'status' => ['label' => 'Status', 'width' => 14],
        'collector_email' => ['label' => 'Email Petugas', 'width' => 28],
    ];

    /**
     * Impor baris pelanggan. Baris yang tidak valid akan dilewati dan
     * dilaporkan pada daftar kesalahan tanpa membatalkan baris lainnya.
     *
     * @return array{imported:int, skipped:int, errors:array<int, string>}
     */
    public function import(UploadedFile $file): array
    {
        $spreadsheet = $this->load($file);
        $sheet = $spreadsheet->getActiveSheet();

        $highestRow = $sheet->getHighestDataRow();
        $highestColumnIndex = Coordinate::columnIndexFromString($sheet->getHighestDataColumn());

        if ($highestRow > 5000) {
            $spreadsheet->disconnectWorksheets();

            throw ValidationException::withMessages([
                'file' => 'Berkas terlalu besar. Maksimal 5.000 baris per impor.',
            ]);
        }

        $rows = $sheet->rangeToArray(
            'A1:'.Coordinate::stringFromColumnIndex($highestColumnIndex).$highestRow,
            null,
            true,
            true,
            false,
        );

        $spreadsheet->disconnectWorksheets();

        $rows = array_values(array_filter($rows, fn ($row) => $this->rowHasValue($row)));

        if ($rows === []) {
            return ['imported' => 0, 'skipped' => 0, 'errors' => ['Berkas tidak berisi data.']];
        }

        // Cari baris judul kolom; template resmi memiliki baris judul di atas
        // header sehingga pencarian tidak boleh berasumsi header di baris 1.
        $headerIndex = null;
        $mapping = [];

        foreach (array_slice($rows, 0, 25, true) as $index => $row) {
            $candidate = $this->mapHeaders($row);

            if (isset($candidate['name']) && count($candidate) >= 2) {
                $headerIndex = $index;
                $mapping = $candidate;

                break;
            }
        }

        if ($headerIndex === null) {
            throw ValidationException::withMessages([
                'file' => 'Format tidak dikenali. Gunakan template impor pelanggan (kolom "Nama Pelanggan" wajib ada).',
            ]);
        }

        $imported = 0;
        $skipped = 0;
        $errors = [];
        $usedCodes = [];

        foreach (array_slice($rows, $headerIndex + 1, null, true) as $index => $row) {
            $excelRow = $index + 1;

            if (! $this->rowHasValue($row)) {
                continue;
            }

            $data = $this->normalizeRow($row, $mapping);

            if ($data['name'] === '') {
                $skipped++;
                $errors[] = "Baris {$excelRow}: nama pelanggan wajib diisi.";

                continue;
            }

            if (mb_strlen($data['name']) > 255) {
                $skipped++;
                $errors[] = "Baris {$excelRow}: nama pelanggan terlalu panjang (maksimal 255 karakter).";

                continue;
            }

            $status = $this->normalizeStatus($data['status']);

            if ($status === null) {
                $skipped++;
                $errors[] = "Baris {$excelRow}: status \"{$data['status']}\" tidak dikenal (gunakan Aktif, Isolir, atau Nonaktif).";

                continue;
            }

            $collectorId = null;

            if ($data['collector_email'] !== '') {
                $collector = User::query()
                    ->where('email', $data['collector_email'])
                    ->where('role', User::ROLE_PETUGAS)
                    ->first();

                if (! $collector) {
                    $skipped++;
                    $errors[] = "Baris {$excelRow}: petugas dengan email \"{$data['collector_email']}\" tidak ditemukan.";

                    continue;
                }

                $collectorId = $collector->id;
            }

            $code = $data['customer_code'];

            if ($code === '') {
                $code = $this->generateCode($usedCodes);
            } elseif (Customer::query()->where('customer_code', $code)->exists()
                || in_array($code, $usedCodes, true)) {
                $skipped++;
                $errors[] = "Baris {$excelRow}: kode pelanggan \"{$code}\" sudah dipakai.";

                continue;
            }

            Customer::create([
                'customer_code' => $code,
                'name' => $data['name'],
                'phone' => $data['phone'] !== '' ? $data['phone'] : null,
                'address' => $data['address'] !== '' ? $data['address'] : null,
                'area' => $data['area'] !== '' ? $data['area'] : null,
                'assigned_collector_id' => $collectorId,
                'monthly_fee' => $this->parseMoney($data['monthly_fee']),
                'status' => $status,
            ]);

            $usedCodes[] = $code;
            $imported++;
        }

        return compact('imported', 'skipped', 'errors');
    }

    /**
     * Bangun berkas template .xlsx dan kembalikan sebagai unduhan.
     */
    public function template(): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Pelanggan');

        $lastColumn = Coordinate::stringFromColumnIndex(count(self::COLUMNS));

        /* Judul dan petunjuk singkat */
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A1', 'TEMPLATE IMPOR DATA PELANGGAN');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF'.self::BRAND);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->setCellValue('A2', 'Isi data mulai baris 4. Jangan mengubah judul kolom. Kolom Nama Pelanggan wajib diisi.');
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setARGB('FF475569');

        $sheet->getRowDimension(3)->setRowHeight(6);

        /* Header tabel */
        $headerRow = 4;
        $dataRow = $headerRow + 1;

        foreach (array_values(self::COLUMNS) as $index => $column) {
            $cell = Coordinate::stringFromColumnIndex($index + 1).$headerRow;
            $sheet->setCellValue($cell, $column['label']);
            $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($index + 1))
                ->setWidth($column['width']);
        }

        $headerRange = "A{$headerRow}:{$lastColumn}{$headerRow}";

        $sheet->getStyle($headerRange)->applyFromArray([
            'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF'.self::BRAND]],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical' => Alignment::VERTICAL_CENTER,
                'wrapText' => true,
            ],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FFB91C1C']]],
        ]);
        $sheet->getRowDimension($headerRow)->setRowHeight(30);

        /* Baris contoh */
        $example = [
            'Budi Santoso',
            '',
            '081234567890',
            'Jl. Melati No. 10',
            'Blok A',
            150000,
            'Aktif',
            '',
        ];

        foreach ($example as $index => $value) {
            $cell = Coordinate::stringFromColumnIndex($index + 1).$dataRow;

            if (is_int($value) || is_float($value)) {
                $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);
                $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('"Rp" #,##0');
            } else {
                $sheet->setCellValueExplicit($cell, (string) $value, DataType::TYPE_STRING);
            }

            $sheet->getStyle($cell)->getFont()->setItalic(true)->getColor()->setARGB('FF94A3B8');
        }

        $sheet->getStyle("A{$dataRow}:{$lastColumn}{$dataRow}")->getAlignment()
            ->setVertical(Alignment::VERTICAL_CENTER);

        /* Validasi daftar status */
        $statusColumn = Coordinate::stringFromColumnIndex(array_search('status', array_keys(self::COLUMNS), true) + 1);
        $validation = $sheet->getDataValidation($statusColumn.$dataRow.':'.$statusColumn.'1000');
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowDropDown(true);
        $validation->setFormula1('"Aktif,Isolir,Nonaktif"');

        $sheet->freezePane('A'.$dataRow);
        $sheet->setAutoFilter("A{$headerRow}:{$lastColumn}{$dataRow}");
        $sheet->setSelectedCell('A'.$dataRow);

        /* Lembar petunjuk */
        $guide = $spreadsheet->createSheet();
        $guide->setTitle('Petunjuk');
        $guide->setCellValue('A1', 'PETUNJUK IMPOR PELANGGAN');
        $guide->getStyle('A1')->getFont()->setBold(true)->setSize(13)->getColor()->setARGB('FF'.self::BRAND);
        $guide->getColumnDimension('A')->setWidth(28);
        $guide->getColumnDimension('B')->setWidth(70);

        $instructions = [
            ['Nama Pelanggan', 'Wajib diisi. Maksimal 255 karakter.'],
            ['Kode Pelanggan', 'Opsional. Jika kosong, sistem membuat kode otomatis (PLG-0001, dst).'],
            ['No. Telepon', 'Opsional. Maksimal 20 karakter.'],
            ['Alamat', 'Opsional. Maksimal 1.000 karakter.'],
            ['Wilayah', 'Opsional. Contoh: Blok A.'],
            ['Biaya Bulanan', 'Wajib berupa angka. Contoh: 150000 (tanpa pemisah ribuan).'],
            ['Status', 'Pilih salah satu: Aktif, Isolir, atau Nonaktif. Kosong dianggap Aktif.'],
            ['Email Petugas', 'Opsional. Harus email petugas yang sudah terdaftar.'],
            ['Baris ganda', 'Baris dengan kode pelanggan yang sudah dipakai akan dilewati.'],
        ];

        $row = 3;

        foreach ($instructions as $instruction) {
            $guide->setCellValue('A'.$row, $instruction[0]);
            $guide->setCellValue('B'.$row, $instruction[1]);
            $guide->getStyle('A'.$row)->getFont()->setBold(true);
            $guide->getStyle("A{$row}:B{$row}")->getAlignment()->setVertical(Alignment::VERTICAL_TOP)->setWrapText(true);
            $row++;
        }

        /* Simpan ke berkas sementara */
        $directory = storage_path('app/imports');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $filename = 'template-impor-pelanggan.xlsx';
        $path = $directory.DIRECTORY_SEPARATOR.$filename;

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return response()
            ->download($path, $filename, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    private function load(UploadedFile $file): Spreadsheet
    {
        try {
            return IOFactory::load($file->getRealPath());
        } catch (\Throwable $exception) {
            throw ValidationException::withMessages([
                'file' => 'Berkas tidak dapat dibaca. Pastikan file berupa Excel (.xlsx/.xls) yang valid.',
            ]);
        }
    }

    /**
     * @param  array<int, mixed>  $row
     */
    private function rowHasValue(array $row): bool
    {
        foreach ($row as $value) {
            if ($value !== null && trim((string) $value) !== '') {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, mixed>  $header
     * @return array<string, int>
     */
    private function mapHeaders(array $header): array
    {
        $aliases = [
            'name' => ['nama pelanggan', 'nama', 'nama lengkap'],
            'customer_code' => ['kode pelanggan', 'kode', 'kode pppoe', 'pppoe'],
            'phone' => ['no telepon', 'no telp', 'telepon', 'telp', 'phone', 'whatsapp', 'wa'],
            'address' => ['alamat', 'address'],
            'area' => ['wilayah', 'area', 'blok'],
            'monthly_fee' => ['biaya bulanan', 'biaya per bulan', 'biaya', 'tarif', 'iuran'],
            'status' => ['status'],
            'collector_email' => ['email petugas', 'petugas', 'email kolektor', 'kolektor'],
        ];

        $mapping = [];

        foreach ($header as $index => $label) {
            $normalized = strtolower(trim((string) $label));
            $normalized = preg_replace('/[.\/]+/', ' ', $normalized);
            $normalized = preg_replace('/\s+/', ' ', (string) $normalized);

            foreach ($aliases as $key => $options) {
                if (in_array($normalized, $options, true)) {
                    $mapping[$key] = $index;

                    break;
                }
            }
        }

        return $mapping;
    }

    /**
     * @param  array<int, mixed>  $row
     * @param  array<string, int>  $mapping
     * @return array<string, string>
     */
    private function normalizeRow(array $row, array $mapping): array
    {
        $data = [];

        foreach (array_keys(self::COLUMNS) as $key) {
            $index = $mapping[$key] ?? null;
            $data[$key] = $index === null ? '' : trim((string) ($row[$index] ?? ''));
        }

        return $data;
    }

    private function normalizeStatus(string $status): ?string
    {
        $normalized = strtolower(trim($status));

        return match ($normalized) {
            '', 'aktif', 'active' => 'active',
            'isolir', 'isolated' => 'isolated',
            'nonaktif', 'non aktif', 'tidak aktif', 'inactive' => 'inactive',
            default => null,
        };
    }

    private function parseMoney(string $value): float
    {
        $value = trim($value);

        if ($value === '') {
            return 0.0;
        }

        $value = preg_replace('/[^0-9.,-]/', '', $value);

        // Format Indonesia: titik ribuan, koma desimal.
        if (str_contains($value, ',')) {
            return (float) str_replace(',', '.', str_replace('.', '', $value));
        }

        // Titik murni sebagai pemisah ribuan, contoh 150.000.
        if (preg_match('/^\d{1,3}(\.\d{3})+$/', $value)) {
            return (float) str_replace('.', '', $value);
        }

        return (float) $value;
    }

    /**
     * @param  array<int, string>  $usedCodes
     */
    private function generateCode(array $usedCodes): string
    {
        $sequence = Customer::query()->count() + 1;

        do {
            $code = 'PLG-'.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT);
            $sequence++;
        } while (Customer::query()->where('customer_code', $code)->exists()
            || in_array($code, $usedCodes, true));

        return $code;
    }
}
