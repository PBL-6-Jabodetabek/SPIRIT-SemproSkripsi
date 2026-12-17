<?php

/** @var string $logoDataUri */
/** @var string $hariSidang */
/** @var string $tanggalSidang */
/** @var string $bulanSidang */
/** @var string $tahunSidang */
/** @var string $tanggalFull */
/** @var string $namaMahasiswa */
/** @var string $nimMahasiswa */
/** @var string $kodeProdi */
/** @var string $namaProdi */
/** @var string $judulSkripsi */
/** @var string $ketuaNama */
/** @var string $ketuaNip */
/** @var string $penguji2Nama */
/** @var string $penguji3Nama */
/** @var string $pembimbingNama */

$e = static fn($val): string => htmlspecialchars((string) ($val ?? ''), ENT_QUOTES, 'UTF-8');
$standardProdi = ['TI', 'TMD', 'TMJ', 'RKS'];
$prodiCodeUpper = strtoupper(trim((string) ($kodeProdi ?? '')));
$isStandardProdi = in_array($prodiCodeUpper, $standardProdi, true);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <title>Berita Acara Proposal Skripsi - <?= $e($nimMahasiswa) ?></title>
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 18mm 18mm 18mm;
        }

        body {
            font-family: "Times New Roman", Times, serif;
            font-size: 12pt;
            line-height: 1.45;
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
            margin: 6px 0 22px 0;
        }

        .doc-title {
            text-align: center;
            font-size: 13pt;
            font-weight: bold;
            text-decoration: underline;
            margin-bottom: 20px;
            letter-spacing: 0.2px;
        }

        .opening-text {
            text-align: left;
            margin: 0 0 20px 0;
            line-height: 1.85;
        }

        .dotted-inline {
            display: inline-block;
            border-bottom: 1px dotted #000000;
            padding: 0 6px;
            text-align: center;
            line-height: 1.15;
        }

        .w-hari {
            min-width: 96px;
        }

        .w-tgl {
            min-width: 54px;
        }

        .w-bln {
            min-width: 120px;
        }

        .w-thn {
            min-width: 72px;
        }

        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }

        .info-table td {
            vertical-align: top;
            padding: 5px 0;
        }

        .info-label {
            width: 195px;
        }

        .info-colon {
            width: 16px;
            text-align: left;
        }

        .strike {
            text-decoration: line-through;
            color: #444444;
        }

        .pelaksana-heading {
            margin: 0 0 12px 0;
        }

        .pelaksana-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 48px;
        }

        .pelaksana-table td {
            vertical-align: bottom;
            padding: 9px 0;
        }

        .pel-role {
            width: 168px;
            white-space: nowrap;
        }

        .pel-colon {
            width: 14px;
            text-align: left;
        }

        .pel-name {
            width: 245px;
            padding-right: 12px;
        }

        .pel-name-line {
            display: block;
            border-bottom: 1px dotted #000000;
            min-height: 16px;
            padding-bottom: 1px;
        }

        .pel-ttd-label {
            width: 84px;
            white-space: nowrap;
            padding-right: 4px;
        }

        .pel-ttd-line {
            border-bottom: 1px dotted #000000;
            height: 16px;
        }

        .depok-line {
            margin-bottom: 10px;
        }

        .depok-date {
            display: inline-block;
            border-bottom: 1px dotted #000000;
            min-width: 145px;
            text-align: center;
            padding: 0 6px;
            line-height: 1.15;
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

        .sig-col-right {
            padding-left: 72px;
        }

        .sig-spacer {
            height: 76px;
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

    <!-- JUDUL DOKUMEN -->
    <div class="doc-title">BERITA ACARA PROPOSAL SKRIPSI</div>

    <!-- KALIMAT PEMBUKA -->
    <p class="opening-text">
        Pada hari ini <span class="dotted-inline w-hari"><?= $e($hariSidang) ?></span>,
        tanggal <span class="dotted-inline w-tgl"><?= $e($tanggalSidang) ?></span>,
        bulan <span class="dotted-inline w-bln"><?= $e($bulanSidang) ?></span>,
        tahun <span class="dotted-inline w-thn"><?= $e($tahunSidang) ?></span>,
        telah diadakan penilaian proposal skripsi untuk saudara :
    </p>

    <!-- IDENTITAS MAHASISWA -->
    <table class="info-table">
        <tr>
            <td class="info-label">Nama mahasiswa</td>
            <td class="info-colon">:</td>
            <td><?= $e($namaMahasiswa) ?></td>
        </tr>
        <tr>
            <td class="info-label">Nomor Induk Mahasiswa</td>
            <td class="info-colon">:</td>
            <td><?= $e($nimMahasiswa) ?></td>
        </tr>
        <tr>
            <td class="info-label">Program Studi</td>
            <td class="info-colon">:</td>
            <td>
                <?php if ($isStandardProdi): ?>
                    <?php foreach ($standardProdi as $idx => $code): ?>
                        <?php if ($idx > 0): ?> / <?php endif; ?>
                        <?php if ($code === $prodiCodeUpper): ?>
                            <span><?= $e($code) ?></span>
                        <?php else: ?>
                            <span class="strike"><?= $e($code) ?></span>
                        <?php endif; ?>
                    <?php endforeach; ?> *
                <?php else: ?>
                    <?= $e($prodiCodeUpper !== '' ? $prodiCodeUpper : $namaProdi) ?>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <td class="info-label">Judul skripsi</td>
            <td class="info-colon">:</td>
            <td><?= $e($judulSkripsi) ?></td>
        </tr>
    </table>

    <!-- PELAKSANA -->
    <p class="pelaksana-heading">Bertindak sebagai pelaksana :</p>
    <table class="pelaksana-table">
        <tr>
            <td class="pel-role">1. Ketua / Penguji &ndash; 1</td>
            <td class="pel-colon">:</td>
            <td class="pel-name"><span class="pel-name-line"><?= $e($ketuaNama) ?></span></td>
            <td class="pel-ttd-label">Tanda tangan</td>
            <td><div class="pel-ttd-line"></div></td>
        </tr>
        <tr>
            <td class="pel-role">2. Penguji &ndash; 2</td>
            <td class="pel-colon">:</td>
            <td class="pel-name"><span class="pel-name-line"><?= $e($penguji2Nama) ?></span></td>
            <td class="pel-ttd-label">Tanda tangan</td>
            <td><div class="pel-ttd-line"></div></td>
        </tr>
        <tr>
            <td class="pel-role">3. Penguji &ndash; 3</td>
            <td class="pel-colon">:</td>
            <td class="pel-name"><span class="pel-name-line"><?= $e($penguji3Nama) ?></span></td>
            <td class="pel-ttd-label">Tanda tangan</td>
            <td><div class="pel-ttd-line"></div></td>
        </tr>
        <tr>
            <td class="pel-role">4. Pembimbing &ndash; 1</td>
            <td class="pel-colon">:</td>
            <td class="pel-name"><span class="pel-name-line"><?= $e($pembimbingNama) ?></span></td>
            <td class="pel-ttd-label">Tanda tangan</td>
            <td><div class="pel-ttd-line"></div></td>
        </tr>
    </table>

    <!-- TEMPAT, TANGGAL & TANDA TANGAN -->
    <table class="sig-table">
        <tr>
            <td class="sig-col">
                <div class="depok-line">&nbsp;</div>
                <div>Mahasiswa Ybs,</div>
                <div class="sig-spacer"></div>
                <div><span class="sig-name-line"><?= $e($namaMahasiswa) ?></span></div>
                <div>NIM. <?= $e($nimMahasiswa) ?></div>
            </td>
            <td class="sig-col sig-col-right">
                <div class="depok-line">Depok, <span class="depok-date"><?= $e($tanggalFull) ?></span></div>
                <div>Ketua Sidang,</div>
                <div class="sig-spacer"></div>
                <div><span class="sig-name-line"><?= $e($ketuaNama) ?></span></div>
                <div>NIP. <?= $e($ketuaNip) ?></div>
            </td>
        </tr>
    </table>
</body>

</html>
