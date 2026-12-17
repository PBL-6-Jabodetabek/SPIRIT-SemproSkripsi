<?php

class XlsxExporter
{
    public const SEMPRO_EXPORT_HEADERS = [
        'No.',
        'NIM',
        'Tahun Ajaran',
        'Nama',
        'Program Studi',
        'Dosen Pembimbing',
        'Judul',
        'Status Kelulusan',
        'Nilai Total',
        'Lokasi',
        'Jadwal',
        'Dosen Penguji 1',
        'Dosen Penguji 2',
        'Dosen Penguji 3',
    ];

    /**
     * Formats an academic year and semester pair into `YYYY/YYYY Semester` (e.g., `2026/2027 Genap`).
     *
     * Technical Sketch:
     * - Converts integer/numeric starting years (e.g., `2026`) into `2026/2027`.
     * - Preserves pre-formatted slash ranges (e.g., `2026/2027`) as-is.
     * - Appends Title-Cased semester (`Ganjil` / `Genap`) separated by a single space, or returns `'-'` when year is empty.
     *
     * @param mixed $tahun Academic starting year (`int|string|null`, e.g. `2026` or `'2026/2027'`)
     * @param string|null $semester Academic semester (`'ganjil'` or `'genap'`)
     * @return string Formatted academic year label or `'-'`
     */
    public static function formatTahunAjaran(mixed $tahun, ?string $semester = null): string
    {
        $tahunStr = trim((string) ($tahun ?? ''));
        if ($tahunStr === '') {
            return '-';
        }

        if (str_contains($tahunStr, '/')) {
            $yearLabel = $tahunStr;
        } elseif (is_numeric($tahunStr) && (int) $tahunStr > 0) {
            $startYear = (int) $tahunStr;
            $yearLabel = $startYear . '/' . ($startYear + 1);
        } else {
            $yearLabel = $tahunStr;
        }

        $semClean = trim((string) ($semester ?? ''));
        if ($semClean !== '') {
            $yearLabel .= ' ' . ucfirst(strtolower($semClean));
        }

        return $yearLabel;
    }

    /**
     * Converts normalized Sempro export records into ordered 14-column row arrays.
     *
     * Technical Sketch:
     * - Prepends sequential 1-based row number (`No.`) as an integer cell, followed by `NIM` and `Tahun Ajaran`.
     * - Maps associative export rows from `AdminHasilPenilaianSempro::getExportRows()` or
     *   `AdminPenilaianSemproModel::getExportRows()` into positional cells matching `SEMPRO_EXPORT_HEADERS`.
     * - Preserves numeric `float` values on `Nilai Total` when graded, or emits `'-'` when `null`.
     *
     * @param array<int, array<string, mixed>> $records Export rows with standardized keys (`nim`, `tahun_ajaran`, `nama`, `prodi`, `pembimbing`, `judul`, `status_kelulusan`, `nilai_total`, `lokasi`, `jadwal`, `penguji_1`, `penguji_2`, `penguji_3`)
     * @return array<int, array<int, string|int|float>> Positional rows ready for `buildXlsxBytes()`
     */
    public static function buildSemproExportRows(array $records): array
    {
        $rows = [];
        $no = 1;
        foreach ($records as $record) {
            $nilaiTotal = $record['nilai_total'] ?? null;
            $nilaiCell = ($nilaiTotal !== null && $nilaiTotal !== '' && is_numeric($nilaiTotal))
                ? round((float) $nilaiTotal, 2)
                : '-';

            $rows[] = [
                $no++,
                self::normalizeTextCell($record['nim'] ?? '-'),
                self::normalizeTextCell($record['tahun_ajaran'] ?? '-'),
                self::normalizeTextCell($record['nama'] ?? '-'),
                self::normalizeTextCell($record['prodi'] ?? '-'),
                self::normalizeTextCell($record['pembimbing'] ?? '-'),
                self::normalizeTextCell($record['judul'] ?? '-'),
                self::normalizeTextCell($record['status_kelulusan'] ?? '-'),
                $nilaiCell,
                self::normalizeTextCell($record['lokasi'] ?? '-'),
                self::normalizeTextCell($record['jadwal'] ?? '-'),
                self::normalizeTextCell($record['penguji_1'] ?? '-'),
                self::normalizeTextCell($record['penguji_2'] ?? '-'),
                self::normalizeTextCell($record['penguji_3'] ?? '-'),
            ];
        }

        return $rows;
    }

    /**
     * Builds the standardized Sempro Excel export filename.
     *
     * Technical Sketch:
     * - Format: `Rekapitulasi_Hasil_Sempro_{Tahun Ajaran}_YYYYMMDD_HHMMSS.xlsx`
     * - Resolves `{Tahun Ajaran}` from distinct `tahun_ajaran` values across `$records`:
     *   - 1 unique year (e.g. `2026/2027 Genap`): sanitized to `2026-2027_Genap`.
     *   - 0 or >1 unique years: falls back to `Semua_Tahun_Ajaran`.
     * - Timestamp uses `Asia/Jakarta` (`Ymd_His`).
     *
     * @param array<int, array<string, mixed>> $records Export rows containing optional `tahun_ajaran`
     * @param DateTimeInterface|null $now Optional clock override for deterministic unit testing
     * @return string Sanitized `.xlsx` download filename
     */
    public static function buildSemproFilename(array $records, ?DateTimeInterface $now = null): string
    {
        return self::buildRekapFilename('Rekapitulasi_Hasil_Sempro', $records, $now);
    }

    /**
     * Builds the standardized Skripsi Excel export filename.
     *
     * Technical Sketch:
     * - Format: `Rekapitulasi_Hasil_Skripsi_{Tahun Ajaran}_YYYYMMDD_HHMMSS.xlsx`
     * - Resolves `{Tahun Ajaran}` from distinct `tahun_ajaran` values across `$records`
     *   (`2026-2027_Genap` when single unique year, else `Semua_Tahun_Ajaran`).
     *
     * @param array<int, array<string, mixed>> $records Export rows containing optional `tahun_ajaran`
     * @param DateTimeInterface|null $now Optional clock override for deterministic unit testing
     * @return string Sanitized `.xlsx` download filename
     */
    public static function buildSkripsiFilename(array $records, ?DateTimeInterface $now = null): string
    {
        return self::buildRekapFilename('Rekapitulasi_Hasil_Skripsi', $records, $now);
    }

    /**
     * Shared filename builder for Sempro & Skripsi Excel exports.
     *
     * @param string $prefix Filename prefix without trailing underscore
     * @param array<int, array<string, mixed>> $records Export rows containing optional `tahun_ajaran`
     * @param DateTimeInterface|null $now Optional clock override
     * @return string Sanitized `.xlsx` filename
     */
    private static function buildRekapFilename(string $prefix, array $records, ?DateTimeInterface $now = null): string
    {
        $years = [];
        foreach ($records as $record) {
            $ta = trim((string) ($record['tahun_ajaran'] ?? ''));
            if ($ta !== '' && $ta !== '-') {
                $years[$ta] = true;
            }
        }

        if (count($years) === 1) {
            $singleYear = (string) array_key_first($years);
            $taPart = str_replace('/', '-', $singleYear);
            $taPart = preg_replace('/\s+/', '_', $taPart) ?? $taPart;
            $taPart = preg_replace('/[^A-Za-z0-9_-]+/', '', $taPart) ?? $taPart;
            $taPart = trim($taPart, '_-') ?: 'Semua_Tahun_Ajaran';
        } else {
            $taPart = 'Semua_Tahun_Ajaran';
        }

        $tz = new DateTimeZone('Asia/Jakarta');
        $dt = $now !== null
            ? (new DateTimeImmutable($now->format(DateTimeInterface::ATOM)))->setTimezone($tz)
            : new DateTimeImmutable('now', $tz);

        return $prefix . '_' . $taPart . '_' . $dt->format('Ymd_His') . '.xlsx';
    }

    /**
     * Builds a binary OOXML `.xlsx` spreadsheet in memory without external ZIP extensions.
     *
     * Technical Sketch:
     * - OOXML Package: generates `[Content_Types].xml`, `_rels/.rels`, `xl/workbook.xml`,
     *   `xl/_rels/workbook.xml.rels`, `xl/styles.xml`, and `xl/worksheets/sheet1.xml`.
     * - Styling & Layout:
     *     - Style `1`: bold white header text on `#0F766E` solid fill with thin borders & frozen top row (`ySplit="1"`).
     *     - Style `2`: numeric score cell (`0.00` format, right-aligned, top-aligned).
     *     - Style `3`: explicit text cell (`@` format, wrapText, top-aligned) preserving leading zeroes (e.g., NIM).
     *     - Style `4`: integer cell (`0` format, center-aligned, top-aligned) for row numbering (`No.`).
     *     - AutoFilter spans `A1:{lastCol}{lastRow}` and column widths auto-fit between 6/12 and 48 chars.
     * - Archive Packaging: packages XML parts via pure-PHP ZIP builder (`gzdeflate` method 8 when available, STORE method 0 fallback).
     *
     * @param string $sheetName Worksheet tab title (automatically sanitized and truncated to 31 characters)
     * @param array<int, string> $headers Column header labels
     * @param array<int, array<int, string|int|float|null>> $rows Positional row values
     * @param array{textColumns?: array<int, int>} $options Optional export settings (`textColumns` forces `@` text style even for numeric strings)
     * @return string Raw `.xlsx` ZIP binary bytes (`PK\x03\x04...`)
     */
    public static function buildXlsxBytes(string $sheetName, array $headers, array $rows, array $options = []): string
    {
        $cleanSheetName = self::sanitizeSheetName($sheetName);
        $textColumns = array_flip(array_map('intval', $options['textColumns'] ?? []));

        $colCount = max(1, count($headers));
        $colWidths = [];
        foreach ($headers as $colIdx => $header) {
            $minWidth = trim((string) $header) === 'No.' ? 6 : 12;
            $len = self::textDisplayLength((string) $header) + 4;
            $colWidths[$colIdx] = min(48, max($minWidth, $len));
        }

        foreach ($rows as $row) {
            foreach ($headers as $colIdx => $_) {
                $val = $row[$colIdx] ?? '';
                if (is_int($val)) {
                    $len = strlen((string) $val) + 3;
                } elseif (is_float($val)) {
                    $len = strlen(number_format($val, 2, '.', '')) + 3;
                } else {
                    $len = self::textDisplayLength((string) $val) + 3;
                }
                $colWidths[$colIdx] = min(48, max($colWidths[$colIdx], $len));
            }
        }

        $colsXml = '<cols>';
        for ($i = 0; $i < $colCount; $i++) {
            $colNum = $i + 1;
            $width = $colWidths[$i] ?? 14;
            $colsXml .= '<col min="' . $colNum . '" max="' . $colNum . '" width="' . $width . '" customWidth="1"/>';
        }
        $colsXml .= '</cols>';

        $sheetRowsXml = '';

        // Row 1: Header
        $sheetRowsXml .= '<row r="1" ht="24" customHeight="1">';
        foreach ($headers as $colIdx => $header) {
            $ref = self::columnLetter($colIdx) . '1';
            $escaped = self::escapeXml((string) $header);
            $sheetRowsXml .= '<c r="' . $ref . '" s="1" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
        }
        $sheetRowsXml .= '</row>';

        // Data rows
        $rowNum = 2;
        foreach ($rows as $row) {
            $sheetRowsXml .= '<row r="' . $rowNum . '">';
            for ($colIdx = 0; $colIdx < $colCount; $colIdx++) {
                $ref = self::columnLetter($colIdx) . $rowNum;
                $val = $row[$colIdx] ?? '-';
                $forceText = isset($textColumns[$colIdx]);

                if (!$forceText && is_int($val)) {
                    $sheetRowsXml .= '<c r="' . $ref . '" s="4"><v>' . $val . '</v></c>';
                } elseif (!$forceText && is_float($val) && is_finite($val)) {
                    $sheetRowsXml .= '<c r="' . $ref . '" s="2"><v>' . $val . '</v></c>';
                } else {
                    $escaped = self::escapeXml((string) $val);
                    $sheetRowsXml .= '<c r="' . $ref . '" s="3" t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
                }
            }
            $sheetRowsXml .= '</row>';
            $rowNum++;
        }

        $lastColLetter = self::columnLetter($colCount - 1);
        $lastRow = max(1, count($rows) + 1);

        $worksheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0">'
            . '<pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/>'
            . '</sheetView></sheetViews>'
            . '<sheetFormatPr defaultRowHeight="18"/>'
            . $colsXml
            . '<sheetData>' . $sheetRowsXml . '</sheetData>'
            . '<autoFilter ref="A1:' . $lastColLetter . $lastRow . '"/>'
            . '</worksheet>';

        $contentTypesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>';

        $rootRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';

        $workbookXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>'
            . '<sheet name="' . self::escapeXml($cleanSheetName) . '" sheetId="1" r:id="rId1"/>'
            . '</sheets>'
            . '</workbook>';

        $workbookRelsXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>';

        $stylesXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>' . "\n"
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="1"><numFmt numFmtId="164" formatCode="0.00"/></numFmts>'
            . '<fonts count="2">'
            . '<font><sz val="10"/><color rgb="FF1E293B"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="3">'
            . '<fill><patternFill patternType="none"/></fill>'
            . '<fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF0F766E"/><bgColor indexed="64"/></patternFill></fill>'
            . '</fills>'
            . '<borders count="2">'
            . '<border><left/><right/><top/><bottom/><diagonal/></border>'
            . '<border>'
            . '<left style="thin"><color rgb="FFCBD5E1"/></left>'
            . '<right style="thin"><color rgb="FFCBD5E1"/></right>'
            . '<top style="thin"><color rgb="FFCBD5E1"/></top>'
            . '<bottom style="thin"><color rgb="FFCBD5E1"/></bottom>'
            . '<diagonal/>'
            . '</border>'
            . '</borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="5">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
            . '<xf numFmtId="164" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="right" vertical="top"/></xf>'
            . '<xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="left" vertical="top" wrapText="1"/></xf>'
            . '<xf numFmtId="1" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top"/></xf>'
            . '</cellXfs>'
            . '</styleSheet>';

        return self::buildZip([
            '[Content_Types].xml'        => $contentTypesXml,
            '_rels/.rels'                => $rootRelsXml,
            'xl/workbook.xml'            => $workbookXml,
            'xl/_rels/workbook.xml.rels' => $workbookRelsXml,
            'xl/styles.xml'              => $stylesXml,
            'xl/worksheets/sheet1.xml'   => $worksheetXml,
        ]);
    }

    /**
     * Streams `.xlsx` bytes to the browser as a downloadable Excel file attachment.
     *
     * Technical Sketch:
     * - Flushes active output buffers before sending HTTP headers so binary ZIP output is never corrupted.
     * - Sets OOXML spreadsheet MIME type and sanitized `Content-Disposition: attachment` filename.
     *
     * @param string $xlsxBytes Raw `.xlsx` binary string returned by `buildXlsxBytes()`
     * @param string $filename Desired download filename (automatically suffixed with `.xlsx` if omitted)
     * @return void Writes HTTP headers and binary body to output
     */
    public static function streamDownload(string $xlsxBytes, string $filename): void
    {
        $safeName = preg_replace('/[^A-Za-z0-9._-]+/', '-', trim($filename));
        $safeName = trim((string) $safeName, '-.') ?: 'export';
        if (!str_ends_with(strtolower($safeName), '.xlsx')) {
            $safeName .= '.xlsx';
        }

        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $safeName . '"');
        header('Content-Length: ' . strlen($xlsxBytes));
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');

        echo $xlsxBytes;
    }

    /**
     * Packages an associative map of archive paths to file contents into a standard ZIP binary.
     *
     * @param array<string, string> $files Map of relative ZIP entry path => raw content bytes
     * @return string Valid PKZIP binary stream
     */
    private static function buildZip(array $files): string
    {
        $localData = '';
        $centralDir = '';
        $offset = 0;
        $entryCount = 0;
        $canDeflate = function_exists('gzdeflate');

        $dosTime = self::currentDosTime();
        $dosDate = self::currentDosDate();

        foreach ($files as $path => $content) {
            $path = str_replace('\\', '/', $path);
            $uncompressedSize = strlen($content);
            $crc = crc32($content);

            if ($canDeflate) {
                $compressed = gzdeflate($content, 6);
                if ($compressed !== false) {
                    $method = 8;
                    $payload = $compressed;
                } else {
                    $method = 0;
                    $payload = $content;
                }
            } else {
                $method = 0;
                $payload = $content;
            }

            $compressedSize = strlen($payload);
            $nameLen = strlen($path);

            $localHeader = pack(
                'VvvvvvVVVvv',
                0x04034b50,
                20,
                0x0800,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLen,
                0
            ) . $path;

            $centralHeader = pack(
                'VvvvvvvVVVvvvvvVV',
                0x02014b50,
                20,
                20,
                0x0800,
                $method,
                $dosTime,
                $dosDate,
                $crc,
                $compressedSize,
                $uncompressedSize,
                $nameLen,
                0,
                0,
                0,
                0,
                0,
                $offset
            ) . $path;

            $localData .= $localHeader . $payload;
            $centralDir .= $centralHeader;
            $offset += strlen($localHeader) + $compressedSize;
            $entryCount++;
        }

        $eocd = pack(
            'VvvvvVVv',
            0x06054b50,
            0,
            0,
            $entryCount,
            $entryCount,
            strlen($centralDir),
            $offset,
            0
        );

        return $localData . $centralDir . $eocd;
    }

    private static function columnLetter(int $zeroBasedIndex): string
    {
        $index = $zeroBasedIndex;
        $letter = '';
        while ($index >= 0) {
            $letter = chr(65 + ($index % 26)) . $letter;
            $index = intdiv($index, 26) - 1;
        }
        return $letter;
    }

    private static function sanitizeSheetName(string $name): string
    {
        $clean = str_replace(['[', ']', ':', '*', '?', '/', '\\'], ' ', trim($name));
        $clean = preg_replace('/\s+/', ' ', $clean) ?? '';
        $clean = trim($clean, " '");
        if ($clean === '') {
            return 'Data';
        }
        if (function_exists('mb_substr')) {
            return mb_substr($clean, 0, 31, 'UTF-8');
        }
        return substr($clean, 0, 31);
    }

    private static function escapeXml(string $value): string
    {
        // Strip control characters prohibited in XML 1.0
        $clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', '', $value) ?? '';
        return htmlspecialchars($clean, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private static function normalizeTextCell(mixed $value): string
    {
        $text = trim((string) $value);
        return $text !== '' ? $text : '-';
    }

    private static function textDisplayLength(string $value): int
    {
        $lines = preg_split('/\r\n|\r|\n/', $value) ?: [$value];
        $max = 0;
        foreach ($lines as $line) {
            $len = function_exists('mb_strlen') ? mb_strlen($line, 'UTF-8') : strlen($line);
            if ($len > $max) {
                $max = $len;
            }
        }
        return $max;
    }

    private static function currentDosTime(): int
    {
        $now = getdate();
        return (($now['hours'] ?? 0) << 11) | (($now['minutes'] ?? 0) << 5) | (int) (($now['seconds'] ?? 0) / 2);
    }

    private static function currentDosDate(): int
    {
        $now = getdate();
        $year = max(1980, (int) ($now['year'] ?? 2026));
        return (($year - 1980) << 9) | (($now['mon'] ?? 1) << 5) | ($now['mday'] ?? 1);
    }
}
