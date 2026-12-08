<?php

namespace App\Services\Reports;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use ZipArchive;

class ReportExportService
{
    public function xlsx(
        array $rows,
        array $columns,
        string $fileName,
        string $title = 'Laporan Produksi',
        array $meta = []
    ): string {
        abort_if(!class_exists(ZipArchive::class), 500, 'ZipArchive extension is required for XLSX export.');

        $path = storage_path('app/' . Str::uuid() . '-' . $fileName . '.xlsx');
        $zip = new ZipArchive();
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('[Content_Types].xml', $this->contentTypes());
        $zip->addFromString('_rels/.rels', $this->rootRels());
        $zip->addFromString('xl/workbook.xml', $this->workbook());
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRels());
        $zip->addFromString('xl/styles.xml', $this->styles());
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->worksheet($rows, $columns, $title, $meta));
        $zip->close();

        return $path;
    }

    public function pdf(array $rows, array $columns, string $title, array $meta = []): string
    {
        $path = storage_path('app/' . Str::uuid() . '-' . Str::slug($title) . '.pdf');

        $pdf = Pdf::loadView('reports.production-pdf', [
            'title' => $title,
            'columns' => $columns,
            'rows' => $rows,
            'meta' => $meta,
            'isWide' => count($columns) > 18,
            'printedAt' => now()->format('d M Y H:i'),
        ])->setPaper('a4', 'landscape');

        $pdf->save($path);

        return $path;
    }

    private function worksheet(array $rows, array $columns, string $title, array $meta): string
    {
        $headers = array_merge(['No'], array_values($columns));
        $colWidths = $this->calculateColumnWidths($rows, $columns);

        $colsXml = '<cols>';
        foreach ($colWidths as $idx => $width) {
            $colNum = $idx + 1;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $metaParts = [];
        if (!empty($meta['farm'])) {
            $metaParts[] = 'Farm: ' . $meta['farm'];
        }
        if (!empty($meta['flock'])) {
            $metaParts[] = 'Flock: ' . $meta['flock'];
        }
        if (!empty($meta['coop'])) {
            $metaParts[] = 'Kandang: ' . $meta['coop'];
        }
        if (!empty($meta['period'])) {
            $metaParts[] = 'Periode: ' . $meta['period'];
        }
        $metaParts[] = 'Dicetak: ' . now()->format('d M Y H:i');

        $sheetRows = [
            $this->styledTextRow(1, ['SiTernak — ' . $title], 1, 24),
            $this->styledTextRow(2, [implode('   |   ', $metaParts)], 2, 18),
            '<row r="3"/>',
            $this->styledTextRow(4, $headers, 3, 26),
        ];

        $keys = array_keys($columns);
        foreach ($rows as $index => $row) {
            $rowNumber = $index + 5;
            $isEven = $index % 2 === 1;
            $cells = $this->numberCell($this->columnName(1) . $rowNumber, $index + 1, $isEven ? 7 : 6);

            foreach ($keys as $colIndex => $key) {
                $cellRef = $this->columnName($colIndex + 2) . $rowNumber;
                $val = $row[$key] ?? null;

                if ($val === null || $val === '') {
                    $cells .= $this->textCell($cellRef, '-', $isEven ? 7 : 6);
                } elseif (is_int($val) || is_float($val) || (is_numeric($val) && $key !== 'date')) {
                    $cells .= $this->numberCell($cellRef, $val, $isEven ? 9 : 8);
                } elseif (in_array($key, ['date', 'age_week', 'age_day'], true)) {
                    $cells .= $this->textCell($cellRef, $val, $isEven ? 7 : 6);
                } else {
                    $cells .= $this->textCell($cellRef, $val, $isEven ? 5 : 4);
                }
            }

            $sheetRows[] = '<row r="' . $rowNumber . '" ht="18" customHeight="1">' . $cells . '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="4" topLeftCell="A5" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . $colsXml
            . '<sheetData>' . implode('', $sheetRows) . '</sheetData>'
            . '</worksheet>';
    }

    private function calculateColumnWidths(array $rows, array $columns): array
    {
        $widths = [max(6, strlen((string) count($rows)) + 3)];

        foreach ($columns as $key => $label) {
            $maxLen = mb_strlen((string) $label);

            foreach ($rows as $row) {
                $val = $row[$key] ?? '-';
                $len = mb_strlen((string) ($val === '' ? '-' : $val));
                if ($len > $maxLen) {
                    $maxLen = $len;
                }
            }

            $widths[] = min(40, max(10, $maxLen + 4));
        }

        return $widths;
    }

    private function styledTextRow(int $rowIndex, array $values, int $styleIndex, int $height): string
    {
        $cells = '';

        foreach ($values as $columnIndex => $value) {
            $cellRef = $this->columnName($columnIndex + 1) . $rowIndex;
            $cells .= $this->textCell($cellRef, $value, $styleIndex);
        }

        return '<row r="' . $rowIndex . '" ht="' . $height . '" customHeight="1">' . $cells . '</row>';
    }

    private function textCell(string $cellRef, mixed $value, int $styleIndex): string
    {
        return '<c r="' . $cellRef . '" s="' . $styleIndex . '" t="inlineStr"><is><t>'
            . $this->xml($value)
            . '</t></is></c>';
    }

    private function numberCell(string $cellRef, int|float|string $value, int $styleIndex): string
    {
        return '<c r="' . $cellRef . '" s="' . $styleIndex . '"><v>' . $value . '</v></c>';
    }

    private function columnName(int $index): string
    {
        $name = '';

        while ($index > 0) {
            $index--;
            $name = chr(65 + ($index % 26)) . $name;
            $index = intdiv($index, 26);
        }

        return $name;
    }

    private function styles(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="4">'
            . '<font><sz val="10"/><color rgb="FF1F2937"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="13"/><color rgb="FF152B28"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '<font><sz val="9"/><color rgb="FF4B5563"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="5">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF152B28"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFF9FAFB"/></patternFill></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFFFF7ED"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="3">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFD1D5DB"/></left>'
            . '<right style="thin"><color rgb="FFD1D5DB"/></right>'
            . '<top style="thin"><color rgb="FFD1D5DB"/></top>'
            . '<bottom style="thin"><color rgb="FFD1D5DB"/></bottom>'
            . '</border>'
            . '<border>'
            . '<left style="thin"><color rgb="FF152B28"/></left>'
            . '<right style="thin"><color rgb="FF152B28"/></right>'
            . '<top style="thin"><color rgb="FF152B28"/></top>'
            . '<bottom style="thin"><color rgb="FF152B28"/></bottom>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="10">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="3" fillId="4" borderId="0" xfId="0" applyFont="1" applyFill="1" applyAlignment="1"><alignment vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="2" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '<xf numFmtId="0" fontId="0" fillId="3" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="center"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    private function contentTypes(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';
    }

    private function rootRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    private function workbook(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="Report" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>';
    }

    private function workbookRels(): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';
    }

    private function xml(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }
}
