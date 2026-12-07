<?php

namespace App\Services;

use App\Exports\ExportDefinition;
use App\Models\Company;
use Barryvdh\DomPDF\Facade\Pdf;
use Symfony\Component\HttpFoundation\Response;

class PdfExportService
{
    /**
     * Render definisi ekspor menjadi PDF A4 (landscape/portrait) lalu unduh.
     */
    public function download(ExportDefinition $definition): Response
    {
        $pdf = Pdf::loadView('exports.pdf', [
            'definition' => $definition,
            'company' => Company::current(),
        ])
            ->setPaper('a4', $definition->orientation)
            ->setOption([
                'defaultFont' => 'DejaVu Sans',
                'isRemoteEnabled' => false,
                'isHtml5ParserEnabled' => true,
                'isPhpEnabled' => true,
                'dpi' => 130,
            ]);

        return $pdf->download($definition->filename('pdf'));
    }
}
