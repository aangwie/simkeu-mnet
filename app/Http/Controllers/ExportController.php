<?php

namespace App\Http\Controllers;

use App\Services\ExcelExportService;
use App\Services\ExportService;
use App\Services\PdfExportService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ExportController extends Controller
{
    public function __construct(
        private readonly ExportService $exports,
        private readonly ExcelExportService $excel,
        private readonly PdfExportService $pdf,
    ) {}

    /**
     * Unduh data daftar (sesuai filter aktif) dalam format PDF atau Excel.
     */
    public function download(Request $request, string $dataset, string $format): Response|BinaryFileResponse
    {
        abort_unless(in_array($format, ['pdf', 'xlsx'], true), 404);

        $user = $request->user();

        abort_unless($this->exports->isAllowed($dataset, $user), 403, 'Anda tidak berhak mengekspor data ini.');

        $definition = $this->exports->build($dataset, $request, $user);

        return $format === 'xlsx'
            ? $this->excel->download($definition)
            : $this->pdf->download($definition);
    }
}
