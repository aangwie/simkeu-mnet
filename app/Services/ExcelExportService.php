<?php

namespace App\Services;

use App\Exports\ExportDefinition;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ExcelExportService
{
    private const BRAND = '991B1B';

    private const BRAND_LIGHT = 'FEE2E2';

    private const MONEY_FORMAT = '"Rp" #,##0';

    /**
     * Tulis definisi ekspor menjadi berkas .xlsx dan kembalikan sebagai unduhan.
     */
    public function download(ExportDefinition $definition): BinaryFileResponse
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle(mb_substr($definition->title, 0, 28));

        $lastColumnIndex = max(1, count($definition->columns));
        $lastColumn = Coordinate::stringFromColumnIndex($lastColumnIndex);

        /* -------------------------------------------------------------- */
        /* Judul, subjudul, dan ringkasan filter */
        /* -------------------------------------------------------------- */
        $sheet->mergeCells("A1:{$lastColumn}1");
        $sheet->setCellValue('A1', strtoupper($definition->title));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setARGB('FF'.self::BRAND);
        $sheet->getRowDimension(1)->setRowHeight(24);

        $sheet->mergeCells("A2:{$lastColumn}2");
        $sheet->setCellValue('A2', $definition->subtitle);
        $sheet->getStyle('A2')->getFont()->setItalic(true)->setSize(10)->getColor()->setARGB('FF475569');

        $metaLine = collect($definition->meta)
            ->map(fn ($value, $label) => $label.': '.$value)
            ->push('Dicetak: '.$definition->generatedAt())
            ->implode('   •   ');

        $sheet->mergeCells("A3:{$lastColumn}3");
        $sheet->setCellValue('A3', $metaLine);
        $sheet->getStyle('A3')->getFont()->setSize(9)->getColor()->setARGB('FF64748B');

        $sheet->getRowDimension(4)->setRowHeight(6);

        /* -------------------------------------------------------------- */
        /* Header tabel */
        /* -------------------------------------------------------------- */
        $headerRow = 5;
        $dataStartRow = $headerRow + 1;

        foreach ($definition->columns as $index => $column) {
            $cell = Coordinate::stringFromColumnIndex($index + 1).$headerRow;
            $sheet->setCellValue($cell, $column['label']);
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

        /* -------------------------------------------------------------- */
        /* Data */
        /* -------------------------------------------------------------- */
        $rowNumber = $dataStartRow;

        foreach ($definition->rows as $rowIndex => $row) {
            foreach ($definition->columns as $index => $column) {
                $cell = Coordinate::stringFromColumnIndex($index + 1).$rowNumber;
                $value = $row[$index] ?? null;

                if (($column['format'] ?? null) === 'money') {
                    $sheet->setCellValueExplicit($cell, (float) $value, DataType::TYPE_NUMERIC);
                    $sheet->getStyle($cell)->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
                } elseif (is_int($value) || is_float($value)) {
                    $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);
                    $sheet->getStyle($cell)->getNumberFormat()->setFormatCode('#,##0');
                } else {
                    $sheet->setCellValueExplicit($cell, (string) ($value ?? ''), DataType::TYPE_STRING);
                }

                $alignment = match ($column['align'] ?? 'left') {
                    'right' => Alignment::HORIZONTAL_RIGHT,
                    'center' => Alignment::HORIZONTAL_CENTER,
                    default => Alignment::HORIZONTAL_LEFT,
                };

                $sheet->getStyle($cell)->getAlignment()
                    ->setHorizontal($alignment)
                    ->setVertical(Alignment::VERTICAL_CENTER)
                    ->setWrapText(mb_strlen((string) $value) > 60);
            }

            $sheet->getRowDimension($rowNumber)->setRowHeight(18);

            if ($rowIndex % 2 === 1) {
                $sheet->getStyle("A{$rowNumber}:{$lastColumn}{$rowNumber}")
                    ->getFill()
                    ->setFillType(Fill::FILL_SOLID)
                    ->getStartColor()
                    ->setARGB('FFF8FAFC');
            }

            $rowNumber++;
        }

        $lastDataRow = max($dataStartRow, $rowNumber - 1);

        /* -------------------------------------------------------------- */
        /* Baris total */
        /* -------------------------------------------------------------- */
        if ($definition->hasTotals()) {
            $totalRow = $rowNumber;

            foreach ($definition->columns as $index => $column) {
                $cell = Coordinate::stringFromColumnIndex($index + 1).$totalRow;
                $value = $definition->totals[$index] ?? null;

                if ($index === 0 && ! array_key_exists(0, $definition->totals)) {
                    $sheet->setCellValue($cell, 'TOTAL');
                } elseif ($value !== null) {
                    if (($column['format'] ?? null) === 'money') {
                        $sheet->setCellValueExplicit($cell, (float) $value, DataType::TYPE_NUMERIC);
                        $sheet->getStyle($cell)->getNumberFormat()->setFormatCode(self::MONEY_FORMAT);
                    } else {
                        $sheet->setCellValueExplicit($cell, (float) $value, DataType::TYPE_NUMERIC);
                    }
                }
            }

            $totalRange = "A{$totalRow}:{$lastColumn}{$totalRow}";

            $sheet->getStyle($totalRange)->applyFromArray([
                'font' => ['bold' => true, 'size' => 10, 'color' => ['argb' => 'FF'.self::BRAND]],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => 'FF'.self::BRAND_LIGHT]],
                'borders' => [
                    'top' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['argb' => 'FF'.self::BRAND]],
                ],
            ]);

            foreach ($definition->columns as $index => $column) {
                $cell = Coordinate::stringFromColumnIndex($index + 1).$totalRow;
                $alignment = match ($column['align'] ?? 'left') {
                    'right' => Alignment::HORIZONTAL_RIGHT,
                    'center' => Alignment::HORIZONTAL_CENTER,
                    default => Alignment::HORIZONTAL_LEFT,
                };
                $sheet->getStyle($cell)->getAlignment()->setHorizontal($alignment);
            }

            $lastDataRow = $totalRow;
        }

        /* -------------------------------------------------------------- */
        /* Lebar kolom, filter, dan pengaturan cetak */
        /* -------------------------------------------------------------- */
        foreach ($definition->columns as $index => $column) {
            $letter = Coordinate::stringFromColumnIndex($index + 1);

            if (! empty($column['width'])) {
                $sheet->getColumnDimension($letter)->setWidth((float) $column['width']);

                continue;
            }

            $longest = mb_strlen($column['label']);

            foreach ($definition->rows as $row) {
                $longest = max($longest, mb_strlen((string) ($row[$index] ?? '')));
            }

            $sheet->getColumnDimension($letter)->setWidth(min(48, max(10, $longest + 3)));
        }

        $sheet->freezePane('A'.$dataStartRow);
        $sheet->setAutoFilter("A{$headerRow}:{$lastColumn}{$lastDataRow}");
        $sheet->setSelectedCell('A'.$dataStartRow);

        $this->configurePrint($sheet, $definition, $lastColumn, $lastDataRow);

        /* -------------------------------------------------------------- */
        /* Simpan ke berkas sementara */
        /* -------------------------------------------------------------- */
        $directory = storage_path('app/exports');

        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }

        $path = $directory.DIRECTORY_SEPARATOR.$definition->filename('xlsx');

        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return response()
            ->download($path, $definition->filename('xlsx'), [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            ])
            ->deleteFileAfterSend(true);
    }

    private function configurePrint(Worksheet $sheet, ExportDefinition $definition, string $lastColumn, int $lastRow): void
    {
        $sheet->getPageSetup()
            ->setOrientation($definition->orientation === 'portrait'
                ? PageSetup::ORIENTATION_PORTRAIT
                : PageSetup::ORIENTATION_LANDSCAPE)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(5, 5);
        $sheet->getPageMargins()->setTop(0.6)->setBottom(0.6)->setLeft(0.4)->setRight(0.4);

        $sheet->getHeaderFooter()
            ->setOddFooter('&L&8SIMKEU RT/RW Net&R&8Halaman &P dari &N');

        $sheet->getStyle("A1:{$lastColumn}{$lastRow}")->getFont()->setName('Calibri');
    }
}
