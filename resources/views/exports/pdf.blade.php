<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="utf-8">
    <title>{{ $definition->title }}</title>
    <style>
        @page {
            margin: 90px 26px 50px 26px;
        }

        * {
            box-sizing: border-box;
        }

        body {
            font-family: 'DejaVu Sans', Arial, sans-serif;
            font-size: 8.5px;
            color: #1e293b;
            margin: 0;
        }

        header {
            position: fixed;
            top: -68px;
            left: 0;
            right: 0;
            height: 58px;
            border-bottom: 2px solid #991b1b;
            padding-bottom: 6px;
        }

        .brand {
            font-size: 12px;
            font-weight: bold;
            color: #991b1b;
            letter-spacing: .4px;
        }

        .brand .logo {
            float: left;
            height: 34px;
            width: 34px;
            object-fit: contain;
            margin-right: 8px;
            border-radius: 5px;
        }

        .brand-name {
            display: block;
            padding-top: 2px;
        }

        .brand small {
            display: block;
            font-size: 7.5px;
            font-weight: normal;
            color: #64748b;
            letter-spacing: 0;
        }

        .doc-title {
            position: absolute;
            top: 0;
            right: 0;
            text-align: right;
            font-size: 11px;
            font-weight: bold;
            color: #0f172a;
        }

        .doc-title small {
            display: block;
            font-size: 7.5px;
            font-weight: normal;
            color: #64748b;
        }

        footer {
            position: fixed;
            bottom: -34px;
            left: 0;
            right: 0;
            height: 22px;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
            font-size: 7px;
            color: #94a3b8;
        }

        footer .right {
            float: right;
        }

        .subtitle {
            font-size: 9px;
            color: #475569;
            margin: 0 0 6px;
        }

        .meta {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }

        .meta td {
            padding: 3px 6px;
            font-size: 7.5px;
            color: #475569;
            border-right: 1px solid #e2e8f0;
        }

        .meta td:last-child {
            border-right: none;
        }

        .meta strong {
            color: #991b1b;
        }

        table.data {
            width: 100%;
            border-collapse: collapse;
        }

        table.data thead th {
            background: #991b1b;
            color: #ffffff;
            font-size: 7.5px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: .2px;
            padding: 5px 4px;
            border: 1px solid #7f1d1d;
            text-align: left;
        }

        table.data tbody td {
            padding: 3.5px 4px;
            border-bottom: 1px solid #eef2f6;
            border-left: 1px solid #eef2f6;
            border-right: 1px solid #eef2f6;
            vertical-align: top;
        }

        table.data tbody tr:nth-child(even) td {
            background: #f8fafc;
        }

        table.data tfoot td {
            padding: 5px 4px;
            font-weight: bold;
            color: #991b1b;
            background: #fee2e2;
            border-top: 2px solid #991b1b;
            border-left: 1px solid #fecaca;
            border-right: 1px solid #fecaca;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .empty {
            padding: 24px;
            text-align: center;
            color: #94a3b8;
            font-style: italic;
        }

        .summary {
            margin-top: 10px;
            font-size: 7.5px;
            color: #64748b;
        }
    </style>
</head>

<body>
    <header>
        <div class="brand">
            @if (! empty($company) && $company->hasLogo())
                <img src="{{ $company->logoDataUri() }}" alt="" class="logo">
            @endif
            <span class="brand-name">
                {{ ! empty($company) ? $company->name : config('app.name') }}
                <small>
                    {{ ! empty($company) && $company->address ? $company->address : 'Sistem Pencatatan Keuangan Jaringan Lingkungan' }}
                    @if (! empty($company) && $company->phone)
                        &middot; {{ $company->phone }}
                    @endif
                </small>
            </span>
        </div>
        <div class="doc-title">
            {{ strtoupper($definition->title) }}
            <small>{{ $definition->subtitle }}</small>
        </div>
    </header>

    <footer>
        <span>Dicetak {{ $definition->generatedAt() }} &middot; {{ ! empty($company) ? $company->name : config('app.name') }}</span>
        <span class="right">Halaman <span class="pagenum"></span></span>
    </footer>

    @if (count($definition->meta))
        <table class="meta">
            <tr>
                @foreach ($definition->meta as $label => $value)
                    <td><strong>{{ $label }}:</strong> {{ $value }}</td>
                @endforeach
            </tr>
        </table>
    @endif

    <table class="data">
        <thead>
            <tr>
                @foreach ($definition->columns as $column)
                    @php
                        $align = match ($column['align'] ?? 'left') {
                            'right' => 'right',
                            'center' => 'center',
                            default => 'left',
                        };
                    @endphp
                    <th class="{{ $align }}">{{ $column['label'] }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($definition->rows as $row)
                <tr>
                    @foreach ($definition->columns as $index => $column)
                        @php
                            $value = $row[$index] ?? '';
                            $align = match ($column['align'] ?? 'left') {
                                'right' => 'right',
                                'center' => 'center',
                                default => 'left',
                            };
                            if (($column['format'] ?? null) === 'money') {
                                $value = rupiah($value);
                            }
                        @endphp
                        <td class="{{ $align }}">{{ $value }}</td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($definition->columns) }}" class="empty">Tidak ada data pada filter yang dipilih.</td>
                </tr>
            @endforelse
        </tbody>
        @if ($definition->hasTotals() && count($definition->rows))
            <tfoot>
                <tr>
                    @foreach ($definition->columns as $index => $column)
                        @php
                            $align = match ($column['align'] ?? 'left') {
                                'right' => 'right',
                                'center' => 'center',
                                default => 'left',
                            };
                            $value = $definition->totals[$index] ?? null;
                            if ($index === 0 && ! array_key_exists(0, $definition->totals)) {
                                $value = 'TOTAL';
                            } elseif ($value !== null) {
                                $value = ($column['format'] ?? null) === 'money'
                                    ? rupiah($value)
                                    : number_format((float) $value, 0, ',', '.');
                            }
                        @endphp
                        <td class="{{ $align }}">{{ $value }}</td>
                    @endforeach
                </tr>
            </tfoot>
        @endif
    </table>

    <p class="summary">
        Jumlah baris: {{ count($definition->rows) }} &middot; Dokumen ini dihasilkan otomatis oleh sistem
        {{ ! empty($company) ? $company->name : config('app.name') }}. Nilai dalam Rupiah (Rp).
    </p>

    <script type="text/php">
        if (isset($pdf)) {
            $text = "Hal. {PAGE_NUM} / {PAGE_COUNT}";
            $font = $fontMetrics->getFont('DejaVu Sans', 'normal');
            $size = 7;
            $width = $fontMetrics->getTextWidth($text, $font, $size);
            $pdf->page_text(($pdf->get_width() - $width) / 2, $pdf->get_height() - 20, $text, $font, $size, [0.58, 0.64, 0.70]);
        }
    </script>
</body>

</html>
