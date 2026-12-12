<?php

/** @var string $logoDataUri */
/** @var string $nomorSurat */
/** @var string $namaMahasiswa */
/** @var string $nimMahasiswa */
/** @var string $judulSkripsi */
/** @var bool $isLulus */
/** @var bool $isRevisi */
/** @var string $nilaiBox1 */
/** @var string $nilaiBox2 */
/** @var string $revisiDay */
/** @var string $revisiMonth */
/** @var string $revisiYear */
/** @var string $revisiDaysLabel */
/** @var string $tanggalSidangFull */
/** @var string $namaKetuaSidang */
/** @var string $nipKetuaSidang */
/** @var string $tahunPedoman */

$e = static fn($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Surat Keputusan Sidang Skripsi - <?= $e($nimMahasiswa) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 14mm 18mm 16mm 18mm;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 11.5pt;
            line-height: 1.35;
            color: #000000;
            margin: 0;
            padding: 0;
        }

        .kop-table {
            width: 100%;
            border-collapse: collapse;
        }

        .kop-logo-cell {
            width: 134px;
            vertical-align: middle;
            text-align: center;
            padding-right: 10px;
        }

        .kop-logo {
            width: 124px;
            height: auto;
        }

        .kop-text-cell {
            vertical-align: middle;
            text-align: center;
            line-height: 1.2;
        }

        .kop-ministry {
            font-size: 11.5pt;
            font-weight: normal;
            letter-spacing: 0.2px;
        }

        .kop-inst {
            font-size: 11.5pt;
            font-weight: normal;
        }

        .kop-dept {
            font-size: 12pt;
            font-weight: bold;
        }

        .kop-addr {
            font-size: 10pt;
            font-weight: normal;
        }

        .kop-rule {
            border: 0;
            border-top: 3px solid #000000;
            margin: 6px 0 12px 0;
        }

        .title-block {
            text-align: center;
            margin-bottom: 10px;
        }

        .title-line {
            font-size: 12pt;
            font-weight: bold;
            text-decoration: underline;
            line-height: 1.25;
        }

        .nomor-line {
            font-size: 11pt;
            font-weight: bold;
            margin-top: 3px;
        }

        .tentang-block {
            text-align: center;
            margin: 10px 0 12px 0;
            line-height: 1.3;
        }

        .tentang-label {
            font-size: 11pt;
        }

        .tentang-sub {
            font-size: 11pt;
            font-weight: bold;
            color: #333333;
        }

        .meta-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .meta-table td {
            vertical-align: top;
            padding: 2px 0;
        }

        .meta-label {
            width: 96px;
        }

        .meta-colon {
            width: 16px;
            text-align: center;
        }

        .memutuskan {
            text-align: center;
            font-size: 12.5pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin: 10px 0 10px 0;
        }

        .decision-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }

        .decision-table td {
            vertical-align: top;
            padding: 3px 0;
        }

        .dec-label {
            width: 150px;
        }

        .dec-colon {
            width: 18px;
            text-align: center;
        }

        .nilai-box-1 {
            display: inline-block;
            border: 1px solid #000000;
            min-width: 105px;
            padding: 4px 10px;
            font-weight: bold;
            font-size: 11.5pt;
            margin-bottom: 6px;
        }

        .nilai-box-2 {
            border: 1px solid #000000;
            width: 88%;
            padding: 4px 10px;
            font-weight: bold;
            font-size: 11pt;
        }

        .strike {
            text-decoration: line-through;
            font-weight: normal;
            color: #444444;
        }

        .req-heading {
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 4px;
        }

        .req-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 34px;
            text-align: justify;
        }

        .req-table td {
            vertical-align: top;
            padding: 2px 0;
        }

        .req-num {
            width: 24px;
        }

        .dotted-fill {
            border-bottom: 1px dotted #000000;
            padding: 0 4px;
            font-weight: bold;
        }

        .establish-table {
            border-collapse: collapse;
            margin-bottom: 10px;
        }

        .establish-table td {
            padding: 1px 0;
        }

        .est-label {
            width: 110px;
        }

        .est-colon {
            width: 14px;
        }

        .sig-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
        }

        .sig-col {
            width: 50%;
            vertical-align: top;
        }

        .sig-spacer {
            height: 58px;
        }

        .sig-name-line {
            display: inline-block;
            min-width: 195px;
            border-bottom: 1px solid #000000;
            padding-bottom: 2px;
            margin-bottom: 2px;
        }
    </style>
</head>

<body>
    <!-- KOP SURAT PNJ -->
    <table class="kop-table">
        <tr>
            <td class="kop-logo-cell">
                <?php if ($logoDataUri !== ''): ?>
                    <img src="<?= $e($logoDataUri) ?>" alt="Logo Politeknik Negeri Jakarta" class="kop-logo">
                <?php endif; ?>
            </td>
            <td class="kop-text-cell">
                <div class="kop-ministry">KEMENTERIAN PENDIDIKAN TINGGI, SAINS, DAN TEKNOLOGI</div>
                <div class="kop-inst">POLITEKNIK NEGERI JAKARTA</div>
                <div class="kop-dept">JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER</div>
                <div class="kop-addr">Jl. Prof.DR.G.A. Siwabesy, Kampus UI, Depok 16425</div>
                <div class="kop-addr">Telp. (021) 91274097, Fax (021) 7863531</div>
                <div class="kop-addr">Laman : http://www.pnj.ac.id, e-mail: tik@pnj.ac.id</div>
            </td>
        </tr>
    </table>
    <hr class="kop-rule">

    <!-- JUDUL & NOMOR SURAT -->
    <div class="title-block">
        <div class="title-line">SURAT KEPUTUSAN SIDANG SKRIPSI</div>
        <div class="title-line">JURUSAN TEKNIK INFORMATIKA DAN KOMPUTER</div>
        <div class="title-line">POLITEKNIK NEGERI JAKARTA</div>
        <div class="nomor-line">Nomor : <?= $e($nomorSurat) ?></div>
    </div>

    <div class="tentang-block">
        <div class="tentang-label">Tentang</div>
        <div class="tentang-sub">Alat/Program Aplikasi Sidang Skripsi</div>
    </div>

    <!-- MENGINGAT & MENIMBANG -->
    <table class="meta-table">
        <tr>
            <td class="meta-label">Mengingat</td>
            <td class="meta-colon">:</td>
            <td>
                - Peraturan Akademik Politeknik Negeri Jakarta Tahun 2019<br>
                - Pedoman skripsi Jurusan Teknik Informatika dan Komputer Tahun <?= $e($tahunPedoman ?? date('Y')) ?>
            </td>
        </tr>
        <tr>
            <td class="meta-label" style="padding-top: 6px;">Menimbang</td>
            <td class="meta-colon" style="padding-top: 6px;">:</td>
            <td style="padding-top: 6px;">
                - Batas kelulusan minimal dalam penilaian<br>
                - Alat/Program Aplikasi/ Produk evaluasi penguji dan pembimbing
            </td>
        </tr>
    </table>

    <!-- MEMUTUSKAN -->
    <div class="memutuskan">MEMUTUSKAN</div>

    <table class="decision-table">
        <tr>
            <td class="dec-label">Nama Mahasiswa</td>
            <td class="dec-colon">:</td>
            <td><?= $e($namaMahasiswa) ?></td>
        </tr>
        <tr>
            <td class="dec-label">NIM</td>
            <td class="dec-colon">:</td>
            <td><?= $e($nimMahasiswa) ?></td>
        </tr>
        <tr>
            <td class="dec-label">Judul skripsi</td>
            <td class="dec-colon">:</td>
            <td><?= $e($judulSkripsi) ?></td>
        </tr>
        <tr>
            <td class="dec-label" style="padding-top: 6px;">Dinyatakan</td>
            <td class="dec-colon" style="padding-top: 6px;">:</td>
            <td style="padding-top: 6px; font-weight: bold;">
                <?php if ($isLulus): ?>
                    <span>Lulus</span> / <span class="strike">Tidak Lulus</span> *
                <?php else: ?>
                    <span class="strike">Lulus</span> / <span>Tidak Lulus</span> *
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="dec-label" style="padding-top: 8px;">Dengan Nilai</td>
            <td class="dec-colon" style="padding-top: 8px;">:</td>
            <td style="padding-top: 8px;">
                <div class="nilai-box-1"><?= $e($nilaiBox1) ?></div>
                <div class="nilai-box-2"><?= $e($nilaiBox2) ?></div>
            </td>
        </tr>
    </table>

    <!-- PERSYARATAN KELULUSAN -->
    <div class="req-heading">Persyaratan Kelulusan :</div>
    <table class="req-table">
        <tr>
            <td class="req-num">1)</td>
            <td>
                Merevisi Alat/Program Aplikasi dan atau laporan skripsi sesuai Form F8 dan harus dipenuhi paling lambat pada
                tanggal <span class="dotted-fill"><?= $e($revisiDay) ?></span>,
                bulan <span class="dotted-fill"><?= $e($revisiMonth) ?></span>,
                tahun <span class="dotted-fill"><?= $e($revisiYear) ?></span>,
                yaitu <strong><?= $e($revisiDaysLabel) ?> hari kerja</strong> setelah tanggal pelaksanaan sidang.
            </td>
        </tr>
        <tr>
            <td class="req-num" style="padding-top: 4px;">2)</td>
            <td style="padding-top: 4px;">
                Jika revisi tidak dipenuhi sampai batas waktu pada poin (1), putusan ini dinyatakan <strong>batal</strong> dan teruji harus mengikuti sidang ulang pada periode sidang yang ditentukan.
            </td>
        </tr>
    </table>

    <!-- PENETAPAN & TANDA TANGAN -->
    <table class="establish-table">
        <tr>
            <td class="est-label">Ditetapkan di</td>
            <td class="est-colon">:</td>
            <td>Depok</td>
        </tr>
        <tr>
            <td class="est-label">Pada Tanggal</td>
            <td class="est-colon">:</td>
            <td><?= $e($tanggalSidangFull) ?></td>
        </tr>
    </table>

    <table class="sig-table">
        <tr>
            <td class="sig-col">
                <div>Persetujuan Teruji,</div>
                <div class="sig-spacer"></div>
                <div><span class="sig-name-line"><?= $e($namaMahasiswa) ?></span></div>
                <div>NIM. <?= $e($nimMahasiswa) ?></div>
            </td>
            <td class="sig-col" style="padding-left: 60px;">
                <div>Ketua Sidang,</div>
                <div class="sig-spacer"></div>
                <div><span class="sig-name-line"><?= $e($namaKetuaSidang) ?></span></div>
                <div>NIP. <?= $e($nipKetuaSidang) ?></div>
            </td>
        </tr>
    </table>
</body>

</html>