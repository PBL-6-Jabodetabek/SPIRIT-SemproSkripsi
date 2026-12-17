<?php

require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class BeritaAcaraSemproPdfGenerator
{
    private const DAYS_ID = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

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
     * Formats an ISO date (`Y-m-d` or timestamp) into Indonesian weekday, day, month, year, and full date.
     *
     * Technical Sketch:
     * - Parses `$dateStr` via `DateTimeImmutable`.
     * - Maps ISO-8601 day-of-week (`1`..`7`) to Indonesian weekday (`Senin`..`Minggu`) and month (`1`..`12`) to Indonesian month name.
     *
     * @param string|null $dateStr Date string (`Y-m-d` or timestamp)
     * @return array{weekday: string, day: string, month: string, year: string, full: string}
     */
    public static function formatIndonesianDate(?string $dateStr): array
    {
        $raw = trim((string) ($dateStr ?? ''));
        if ($raw === '') {
            return ['weekday' => '', 'day' => '', 'month' => '', 'year' => '', 'full' => ''];
        }

        try {
            $dt = new DateTimeImmutable($raw);
        } catch (Throwable $e) {
            return ['weekday' => '', 'day' => '', 'month' => '', 'year' => '', 'full' => ''];
        }

        $weekdayNum = (int) $dt->format('N');
        $day = $dt->format('j');
        $monthNum = (int) $dt->format('n');
        $year = $dt->format('Y');

        $weekday = self::DAYS_ID[$weekdayNum] ?? '';
        $month = self::MONTHS_ID[$monthNum] ?? $dt->format('F');

        return [
            'weekday' => $weekday,
            'day'     => $day,
            'month'   => $month,
            'year'    => $year,
            'full'    => "{$day} {$month} {$year}",
        ];
    }

    /**
     * Renders the Berita Acara Proposal Skripsi (Form F3) HTML document from `views/templates/berita-acara-sempro.php`.
     *
     * Technical Sketch:
     * - Prefers `assets/img/logo-pnj.jpg` (zero `ext-gd` dependency in Dompdf), falling back to PNG only when `ext-gd` is loaded.
     * - Populates Indonesian date parts (`hari`, `tanggal`, `bulan`, `tahun`, `Depok, DD Bulan YYYY`), student info,
     *   Program Studi strikethrough selection (`TI / TMD / TMJ *`), 4 pelaksana rows (Ketua/Penguji-1, Penguji-2, Penguji-3, Pembimbing-1),
     *   and signature blocks (Mahasiswa Ybs + Ketua Sidang).
     *
     * @param array $baData Structured payload from `BeritaAcaraSemproModel::getBeritaAcaraDataForTask()`
     * @return string Rendered HTML string ready for Dompdf
     */
    public static function renderHtml(array $baData): string
    {
        $projectRoot = dirname(__DIR__);
        $logoJpg = $projectRoot . '/assets/img/logo-pnj.jpg';
        $logoDataUri = '';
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

        $dateParts = self::formatIndonesianDate((string) ($baData['jadwal_tanggal'] ?? ''));

        $templateVars = [
            'logoDataUri'    => $logoDataUri,
            'hariSidang'     => $dateParts['weekday'],
            'tanggalSidang'  => $dateParts['day'],
            'bulanSidang'    => $dateParts['month'],
            'tahunSidang'    => $dateParts['year'],
            'tanggalFull'    => $dateParts['full'],
            'namaMahasiswa'  => (string) ($baData['nama_mahasiswa'] ?? '-'),
            'nimMahasiswa'   => (string) ($baData['nim_mahasiswa'] ?? '-'),
            'kodeProdi'      => strtoupper(trim((string) ($baData['kode_prodi'] ?? ''))),
            'namaProdi'      => (string) ($baData['nama_prodi'] ?? '-'),
            'judulSkripsi'   => (string) ($baData['judul_skripsi'] ?? '-'),
            'ketuaNama'      => (string) ($baData['ketua_nama'] ?? ''),
            'ketuaNip'       => (string) ($baData['ketua_nip'] ?? ''),
            'penguji2Nama'   => (string) ($baData['penguji_2_nama'] ?? ''),
            'penguji3Nama'   => (string) ($baData['penguji_3_nama'] ?? ''),
            'pembimbingNama' => (string) ($baData['pembimbing_nama'] ?? ''),
        ];

        $templatePath = dirname(__DIR__) . '/views/templates/berita-acara-sempro.php';
        ob_start();
        extract($templateVars, EXTR_SKIP);
        require $templatePath;
        return (string) ob_get_clean();
    }

    /**
     * Converts rendered Berita Acara Sempro HTML into binary A4 portrait PDF bytes using Dompdf.
     *
     * Technical Sketch:
     * - Security: locks `chroot` to project root, disables remote fetches (`isRemoteEnabled = false`),
     *   enables HTML5 parser, and sets default font to `Times-Roman`.
     * - Paper: A4 portrait matching official PNJ Form F3 sizing.
     *
     * @param array $baData Structured payload from `BeritaAcaraSemproModel::getBeritaAcaraDataForTask()`
     * @return string Raw binary PDF payload (`%PDF-...`)
     */
    public static function renderPdfBytes(array $baData): string
    {
        $html = self::renderHtml($baData);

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
     * Builds the standardized Berita Acara Sempro PDF filename.
     *
     * Technical Sketch:
     * - Format: `Berita-Acara-Sempro-{Year}-{NIM}-{YYYYMMDDHHMMSS}.pdf`
     * - Timestamp uses `session_closed` in `Asia/Jakarta`, falling back to `now`.
     *
     * @param array $baData Structured payload from `BeritaAcaraSemproModel::getBeritaAcaraDataForTask()`
     * @return string Sanitized `.pdf` filename
     */
    public static function buildFilename(array $baData): string
    {
        $year = (int) ($baData['tahun'] ?? 0);
        if ($year <= 0) {
            $year = (int) date('Y');
        }

        $nimClean = preg_replace('/[^A-Za-z0-9_-]+/', '-', (string) ($baData['nim_mahasiswa'] ?? 'mahasiswa'));
        $nimClean = trim((string) $nimClean, '-') ?: 'mahasiswa';

        $tz = new DateTimeZone('Asia/Jakarta');
        $rawTs = trim((string) ($baData['session_closed'] ?? ''));
        try {
            $dt = $rawTs !== '' ? new DateTimeImmutable($rawTs, $tz) : new DateTimeImmutable('now', $tz);
            $dt = $dt->setTimezone($tz);
        } catch (Throwable $e) {
            $dt = new DateTimeImmutable('now', $tz);
        }
        $stamp = $dt->format('YmdHis');

        return "Berita-Acara-Sempro-{$year}-{$nimClean}-{$stamp}.pdf";
    }

    /**
     * Streams the generated Berita Acara Sempro PDF directly in the HTTP response without writing to disk or S3.
     *
     * Technical Sketch:
     * - Headers: `Content-Type: application/pdf`, `Content-Disposition` (`inline` or `attachment`),
     *   `Cache-Control: private, no-store, max-age=0`, `Pragma: no-cache`.
     *
     * @param array $baData Structured payload from `BeritaAcaraSemproModel::getBeritaAcaraDataForTask()`
     * @param bool $forceDownload `true` for `attachment`, `false` for inline browser PDF preview
     * @return void
     */
    public static function streamPdf(array $baData, bool $forceDownload = false): void
    {
        $pdfBytes = self::renderPdfBytes($baData);
        $filename = self::buildFilename($baData);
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
}
