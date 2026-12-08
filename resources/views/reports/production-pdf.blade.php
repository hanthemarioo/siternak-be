<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>{{ $title }}</title>
    <style>
        @page {
            size: A4 landscape;
            margin: 12mm 10mm 14mm 10mm;
            @bottom-right {
                content: "Halaman " counter(page) " dari " counter(pages);
                font-family: "DejaVu Sans", Arial, sans-serif;
                font-size: 7pt;
                color: #6b7280;
            }
            @bottom-left {
                content: "Dicetak oleh Sistem Informasi SiTernak";
                font-family: "DejaVu Sans", Arial, sans-serif;
                font-size: 7pt;
                color: #6b7280;
            }
        }

        body {
            font-family: "DejaVu Sans", Arial, sans-serif;
            color: #1f2937;
            font-size: 8pt;
            margin: 0;
            padding: 0;
        }

        .header-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
            border-bottom: 2px solid #f97316;
            padding-bottom: 6px;
        }

        .header-table td {
            vertical-align: bottom;
            padding-bottom: 6px;
        }

        .brand {
            font-size: 14pt;
            font-weight: bold;
            color: #152b28;
            margin: 0;
        }

        .brand-accent {
            color: #f97316;
        }

        .report-title {
            font-size: 10pt;
            font-weight: bold;
            color: #374151;
            margin: 2px 0 0 0;
        }

        .print-date {
            text-align: right;
            font-size: 7.5pt;
            color: #6b7280;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
            background-color: #f9fafb;
            border: 1px solid #e5e7eb;
        }

        .meta-table td {
            padding: 4px 8px;
            font-size: 7.5pt;
            border-right: 1px solid #e5e7eb;
        }

        .meta-table td:last-child {
            border-right: none;
        }

        .meta-label {
            color: #6b7280;
            font-size: 6.5pt;
            text-transform: uppercase;
            display: block;
        }

        .meta-value {
            font-weight: bold;
            color: #111827;
        }

        .data-table {
            width: 100%;
            border-collapse: collapse;
        }

        .data-table thead {
            display: table-header-group;
        }

        .data-table tr {
            page-break-inside: avoid;
        }

        .data-table th {
            background-color: #152b28;
            color: #ffffff;
            font-weight: bold;
            text-align: center;
            border: 1px solid #152b28;
            padding: {{ $isWide ? '4px 2px' : '5px 3px' }};
            font-size: {{ $isWide ? '6pt' : '6.8pt' }};
            line-height: 1.2;
        }

        .data-table td {
            border: 1px solid #d1d5db;
            padding: {{ $isWide ? '3px 2px' : '3.5px 3px' }};
            font-size: {{ $isWide ? '6pt' : '6.8pt' }};
            line-height: 1.25;
            vertical-align: top;
            word-wrap: break-word;
        }

        .data-table tbody tr:nth-child(even) {
            background-color: #f9fafb;
        }

        .text-left {
            text-align: left;
        }

        .text-center {
            text-align: center;
            white-space: nowrap;
        }

        .text-right {
            text-align: right;
            white-space: nowrap;
        }

        .empty-state {
            text-align: center;
            padding: 16px;
            color: #6b7280;
        }
    </style>
</head>
<body>
    <table class="header-table">
        <tr>
            <td>
                <div class="brand">Si<span class="brand-accent">Ternak</span></div>
                <div class="report-title">{{ $title }}</div>
            </td>
            <td class="print-date">
                Tanggal Cetak: {{ $printedAt }}<br>
                Total Data: {{ count($rows) }} hari
            </td>
        </tr>
    </table>

    @if (!empty($meta))
        <table class="meta-table">
            <tr>
                @if (!empty($meta['farm']))
                    <td>
                        <span class="meta-label">Farm</span>
                        <span class="meta-value">{{ $meta['farm'] }}</span>
                    </td>
                @endif
                @if (!empty($meta['flock']))
                    <td>
                        <span class="meta-label">Flock</span>
                        <span class="meta-value">{{ $meta['flock'] }}</span>
                    </td>
                @endif
                @if (!empty($meta['coop']))
                    <td>
                        <span class="meta-label">Kandang</span>
                        <span class="meta-value">{{ $meta['coop'] }}</span>
                    </td>
                @endif
                @if (!empty($meta['period']))
                    <td>
                        <span class="meta-label">Periode</span>
                        <span class="meta-value">{{ $meta['period'] }}</span>
                    </td>
                @endif
            </tr>
        </table>
    @endif

    <table class="data-table">
        <thead>
            <tr>
                <th>No</th>
                @foreach ($columns as $label)
                    <th>{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $index => $row)
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    @foreach ($columns as $key => $label)
                        @php
                            $val = $row[$key] ?? null;
                            $isEmpty = $val === null || $val === '';
                            $isText = in_array($key, ['feed_name', 'medicine_vitamin', 'vaccine', 'notes'], true);
                            $isCenter = in_array($key, ['date', 'age_week', 'age_day'], true);
                            $alignClass = $isText ? 'text-left' : ($isCenter ? 'text-center' : 'text-right');
                        @endphp
                        <td class="{{ $alignClass }}">
                            {{ $isEmpty ? '-' : $val }}
                        </td>
                    @endforeach
                </tr>
            @empty
                <tr>
                    <td colspan="{{ count($columns) + 1 }}" class="empty-state">
                        Tidak ada data laporan untuk filter yang dipilih.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
