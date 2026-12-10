<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class SkPdfGenerator
{
    private const MONTHS_ID = [
        1  => 'Januari',
        2  => 'Februari',
        3  => 'Maret',
        4  => 'April',
        5  => 'Mei',
        6  => 'Juni',
        7  => 'Juli',
        8  => 'Agustus',
        9  => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    /**
     * Converts a numeric defense score (0-100+) into formal Indonesian words (`Terbilang`).
     *
     * Technical Sketch:
     * - Rounds input to 2 decimal places (`round($number, 2)`), strips trailing fractional zeroes.
     * - Converts integer part via recursive Indonesian place-value rules (`Satu`..`Seribu`, `Belas`, `Puluh`, `Ratus`).
     * - Appends decimal digits individually after `"Koma"` (e.g., `86.5` -> `"Delapan Puluh Enam Koma Lima"`, `86.25` -> `"Delapan Puluh Enam Koma Dua Lima"`).
     *
     * @param float $number Numeric score value (typically 0.00 to 100.00)
     * @return string Formal Indonesian `Terbilang` text in Title Case
     */
    public static function toIndonesianTerbilang(float $number): string
    {
        $rounded = round(max(0.0, $number), 2);
        $formatted = rtrim(rtrim(number_format($rounded, 2, '.', ''), '0'), '.');
        $parts = explode('.', $formatted);
        $intPart = (int) ($parts[0] ?? 0);
        $decPart = $parts[1] ?? '';

        $words = self::terbilangInt($intPart);
        if ($decPart !== '') {
            $digitWords = ['Nol', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan'];
            $decWords = ['Koma'];
            foreach (str_split($decPart) as $ch) {
                $idx = (int) $ch;
                $decWords[] = $digitWords[$idx] ?? 'Nol';
            }
            $words .= ' ' . implode(' ', $decWords);
        }

        return trim(preg_replace('/\s+/', ' ', $words) ?? '');
    }

    /**
     * Formats an ISO date (`Y-m-d` or timestamp) into Indonesian calendar components.
     *
     * Technical Sketch:
     * - Parses `$dateStr` via `DateTimeImmutable`.
     * - Returns day (zero-padded or natural integer string), Indonesian month name, 4-digit year, and `"DD Bulan YYYY"`.
     *
     * @param string|null $dateStr Date string (`Y-m-d`)
     * @return array{day: string, month: string, year: string, full: string}
     */
    public static function formatIndonesianDate(?string $dateStr): array
    {
        $raw = trim((string) ($dateStr ?? ''));
        if ($raw === '') {
            return ['day' => '-', 'month' => '-', 'year' => '-', 'full' => '-'];
        }

        try {
            $dt = new DateTimeImmutable($raw);
        } catch (Throwable $e) {
            return ['day' => '-', 'month' => '-', 'year' => '-', 'full' => '-'];
        }

        $day = $dt->format('j');
        $monthNum = (int) $dt->format('n');
        $month = self::MONTHS_ID[$monthNum] ?? $dt->format('F');
        $year = $dt->format('Y');

        return [
            'day'   => $day,
            'month' => $month,
            'year'  => $year,
            'full'  => "{$day} {$month} {$year}",
        ];
    }

    /**
     * Renders the SK Sidang Skripsi HTML document from `views/templates/sk-sidang-skripsi.php`.
     *
     * Technical Sketch:
     * - Embeds `assets/img/logo.png` as a base64 `data:image/png;base64,...` URI so Dompdf needs zero remote HTTP fetches.
     * - Formats `Dinyatakan` (`is_lulus`), `Dengan Nilai` Box 1 (`<NS> (<Huruf Mutu>)`), Box 2 (`Terbilang`),
     *   and `Persyaratan Kelulusan` point 1 (`10 hari kerja` with `batas_revisi` when `Lulus dengan Revisi`, `0 hari kerja` when `Lulus` without revision, `- hari kerja` when `Tidak Lulus`).
     *
     * @param array $skData Structured SK metadata from `SuratKeputusanModel::getSkDataForTask()`
     * @return string Rendered HTML string ready for Dompdf
     */
    public static function renderHtml(array $skData): string
    {
        $projectRoot = dirname(__DIR__);
        $logoJpg = $projectRoot . '/assets/img/logo-pnj.jpg';
        $logoDataUri = '';
        // Dompdf embeds JPEG streams directly without ext-gd; PNG fallback requires ext-gd
        if (is_file($logoJpg)) {
            $logoDataUri = str_replace('\\', '/', $logoJpg);
        } elseif (extension_loaded('gd')) {
            foreach ([$projectRoot . '/assets/img/Logo PNJ.png', $projectRoot . '/assets/img/logo.png'] as $candidate) {
                if (is_file($candidate)) {
                    $logoDataUri = str_replace('\\', '/', $candidate);
                    break;
                }
            }
        }

        $nsNum = (float) ($skData['ns'] ?? 0);
        $nsFormatted = abs($nsNum - round($nsNum)) < 0.0001
            ? (string) (int) round($nsNum)
            : rtrim(rtrim(number_format($nsNum, 2, '.', ''), '0'), '.');
        $hurufMutu = trim((string) ($skData['huruf_mutu'] ?? '-'));

        $isLulus = !empty($skData['is_lulus']);
        $isRevisi = $isLulus && !empty($skData['is_revisi']);

        $revisiDate = !empty($skData['batas_revisi'])
            ? self::formatIndonesianDate((string) $skData['batas_revisi'])
            : ['day' => '-', 'month' => '-', 'year' => '-', 'full' => '-'];
        $revisiDaysLabel = $isRevisi ? '10' : ($isLulus ? '0' : '-');

        $jadwalDate = self::formatIndonesianDate((string) ($skData['jadwal_tanggal'] ?? ''));

        $templateVars = [
            'logoDataUri'       => $logoDataUri,
            'nomorSurat'        => (string) ($skData['nomor_surat'] ?? '-'),
            'namaMahasiswa'     => (string) ($skData['nama_mahasiswa'] ?? '-'),
            'nimMahasiswa'      => (string) ($skData['nim_mahasiswa'] ?? '-'),
            'judulSkripsi'      => (string) ($skData['judul_skripsi'] ?? '-'),
            'isLulus'           => $isLulus,
            'isRevisi'          => $isRevisi,
            'nilaiBox1'         => $nsFormatted,
            'nilaiBox2'         => self::toIndonesianTerbilang($nsNum),
            'revisiDay'         => $revisiDate['day'],
            'revisiMonth'       => $revisiDate['month'],
            'revisiYear'        => $revisiDate['year'],
            'revisiDaysLabel'   => $revisiDaysLabel,
            'tanggalSidangFull' => $jadwalDate['full'],
            'namaKetuaSidang'   => (string) ($skData['ketua_nama'] ?? '-'),
            'nipKetuaSidang'    => (string) ($skData['ketua_nip'] ?? '-'),
            'tahunPedoman'      => (string) ($skData['tahun_pedoman'] ?? $skData['tahun'] ?? date('Y')),
        ];

        $templatePath = dirname(__DIR__) . '/views/templates/sk-sidang-skripsi.php';
        ob_start();
        extract($templateVars, EXTR_SKIP);
        require $templatePath;
        return (string) ob_get_clean();
    }

    /**
     * Converts rendered SK HTML into binary A4 portrait PDF bytes using Dompdf.
     *
     * Technical Sketch:
     * - Security: disables remote asset loading (`isRemoteEnabled = false`), enables HTML5 parser, and locks default font to `Times-Roman`.
     * - Paper: A4 portrait matching official PNJ SK document sizing.
     *
     * @param array $skData Structured SK metadata from `SuratKeputusanModel::getSkDataForTask()`
     * @return string Raw binary PDF payload (`%PDF-...`)
     */
    public static function renderPdfBytes(array $skData): string
    {
        $html = self::renderHtml($skData);

        $options = new Options();
        $options->set('chroot', dirname(__DIR__));
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'Times-Roman');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    /**
     * Builds the standardized SK Sidang Skripsi PDF filename.
     *
     * Technical Sketch:
     * - Format: `{No_Surat}-SK-Sidang-Skripsi-{Year}-{NIM}-{YYYYMMDDHHMMSS}.pdf`
     * - Example: `001-SK-Sidang-Skripsi-2027-2507411004-20270124110524.pdf`
     * - Timestamp uses `session_closed` (when Ketua Penguji published the final result), falling back to `issued_at` then `now` in `Asia/Jakarta`.
     *
     * @param array $skData Structured SK metadata from `SuratKeputusanModel::getSkDataForTask()`
     * @return string Sanitized `.pdf` filename
     */
    public static function buildFilename(array $skData): string
    {
        $noUrut = (int) ($skData['nomor_urut'] ?? 0);
        if ($noUrut <= 0 && !empty($skData['nomor_surat']) && preg_match('/^(\d+)/', (string) $skData['nomor_surat'], $m)) {
            $noUrut = (int) $m[1];
        }
        $noSuratPart = sprintf('%03d', max(1, $noUrut));

        $year = (int) ($skData['tahun'] ?? 0);
        if ($year <= 0) {
            $year = (int) date('Y');
        }

        $nimClean = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($skData['nim_mahasiswa'] ?? 'mahasiswa'));
        $nimClean = trim((string) $nimClean, '-') ?: 'mahasiswa';

        $tz = new DateTimeZone('Asia/Jakarta');
        $rawTs = trim((string) ($skData['session_closed'] ?? ''));
        if ($rawTs === '') {
            $rawTs = trim((string) ($skData['issued_at'] ?? ''));
        }
        try {
            $dt = $rawTs !== '' ? new DateTimeImmutable($rawTs, $tz) : new DateTimeImmutable('now', $tz);
            $dt = $dt->setTimezone($tz);
        } catch (Throwable $e) {
            $dt = new DateTimeImmutable('now', $tz);
        }
        $stamp = $dt->format('YmdHis');

        return "{$noSuratPart}-SK-Sidang-Skripsi-{$year}-{$nimClean}-{$stamp}.pdf";
    }

    /**
     * Streams the generated SK Sidang Skripsi PDF directly in the HTTP response without saving to disk or S3.
     *
     * Technical Sketch:
     * - Headers: `Content-Type: application/pdf`, `Content-Disposition` (`inline` preview or `attachment` download),
     *   `Cache-Control: private, no-store, max-age=0` to prevent shared proxy caching of student records.
     * - Filename: `{No_Surat}-SK-Sidang-Skripsi-{Year}-{NIM}-{YYYYMMDDHHMMSS}.pdf`.
     *
     * @param array $skData Structured SK metadata from `SuratKeputusanModel::getSkDataForTask()`
     * @param bool $forceDownload `true` for `attachment`, `false` for inline browser PDF preview
     * @return void
     */
    public static function streamSkPdf(array $skData, bool $forceDownload = false): void
    {
        $pdfBytes = self::renderPdfBytes($skData);
        $filename = self::buildFilename($skData);
        $disposition = $forceDownload ? 'attachment' : 'inline';

        if (!headers_sent()) {
            header('Content-Type: application/pdf');
            header('Content-Disposition: ' . $disposition . '; filename="' . $filename . '"');
            header('Content-Length: ' . strlen($pdfBytes));
            header('Cache-Control: private, no-store, max-age=0');
            header('Pragma: no-cache');
        }

        echo $pdfBytes;
    }

    private static function terbilangInt(int $n): string
    {
        $satuan = ['', 'Satu', 'Dua', 'Tiga', 'Empat', 'Lima', 'Enam', 'Tujuh', 'Delapan', 'Sembilan', 'Sepuluh', 'Sebelas'];
        if ($n === 0) {
            return 'Nol';
        }
        if ($n < 12) {
            return $satuan[$n];
        }
        if ($n < 20) {
            return self::terbilangInt($n - 10) . ' Belas';
        }
        if ($n < 100) {
            $rem = $n % 10;
            return self::terbilangInt((int) floor($n / 10)) . ' Puluh' . ($rem > 0 ? ' ' . self::terbilangInt($rem) : '');
        }
        if ($n < 200) {
            $rem = $n - 100;
            return 'Seratus' . ($rem > 0 ? ' ' . self::terbilangInt($rem) : '');
        }
        if ($n < 1000) {
            $rem = $n % 100;
            return self::terbilangInt((int) floor($n / 100)) . ' Ratus' . ($rem > 0 ? ' ' . self::terbilangInt($rem) : '');
        }
        if ($n < 2000) {
            $rem = $n - 1000;
            return 'Seribu' . ($rem > 0 ? ' ' . self::terbilangInt($rem) : '');
        }
        if ($n < 1000000) {
            $rem = $n % 1000;
            return self::terbilangInt((int) floor($n / 1000)) . ' Ribu' . ($rem > 0 ? ' ' . self::terbilangInt($rem) : '');
        }
        return (string) $n;
    }
}
