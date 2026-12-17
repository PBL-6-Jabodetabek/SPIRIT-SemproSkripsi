<?php

require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/BeritaAcaraSemproPdfGenerator.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class BeritaAcaraSkripsiPdfGenerator
{
    /**
     * Renders the Berita Acara Sidang Skripsi HTML document from `views/templates/berita-acara-skripsi.php`.
     *
     * Technical Sketch:
     * - Prefers `assets/img/logo-pnj.jpg` (zero `ext-gd` dependency in Dompdf), falling back to PNG only when `ext-gd` is loaded.
     * - Reuses `BeritaAcaraSemproPdfGenerator::formatIndonesianDate()` for consistent Indonesian weekday/month formatting.
     * - Populates student info, Program Studi strikethrough (`TI / TMD / TMJ *`), 4 pelaksana sidang rows,
     *   and dual signature footer with `Depok, <tanggal>` directly above `Ketua Sidang,`.
     *
     * @param array $baData Structured payload from `BeritaAcaraSkripsiModel::getBeritaAcaraDataForTask()`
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

        $dateParts = BeritaAcaraSemproPdfGenerator::formatIndonesianDate((string) ($baData['jadwal_tanggal'] ?? ''));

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

        $templatePath = dirname(__DIR__) . '/views/templates/berita-acara-skripsi.php';
        ob_start();
        extract($templateVars, EXTR_SKIP);
        require $templatePath;
        return (string) ob_get_clean();
    }

    /**
     * Converts rendered Berita Acara Sidang Skripsi HTML into binary A4 portrait PDF bytes using Dompdf.
     *
     * Technical Sketch:
     * - Security: locks `chroot` to project root, disables remote fetches (`isRemoteEnabled = false`),
     *   enables HTML5 parser, and sets default font to `Times-Roman`.
     *
     * @param array $baData Structured payload from `BeritaAcaraSkripsiModel::getBeritaAcaraDataForTask()`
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
     * Builds the standardized Berita Acara Sidang Skripsi PDF filename.
     *
     * Technical Sketch:
     * - Format: `Berita-Acara-Sidang-Skripsi-{Year}-{NIM}-{YYYYMMDDHHMMSS}.pdf`
     * - Timestamp uses `session_closed` in `Asia/Jakarta`, falling back to `now`.
     *
     * @param array $baData Structured payload from `BeritaAcaraSkripsiModel::getBeritaAcaraDataForTask()`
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

        return "Berita-Acara-Sidang-Skripsi-{$year}-{$nimClean}-{$stamp}.pdf";
    }

    /**
     * Streams the generated Berita Acara Sidang Skripsi PDF directly in the HTTP response without writing to disk or S3.
     *
     * Technical Sketch:
     * - Headers: `Content-Type: application/pdf`, `Content-Disposition` (`inline` or `attachment`),
     *   `Cache-Control: private, no-store, max-age=0`, `Pragma: no-cache`.
     *
     * @param array $baData Structured payload from `BeritaAcaraSkripsiModel::getBeritaAcaraDataForTask()`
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
