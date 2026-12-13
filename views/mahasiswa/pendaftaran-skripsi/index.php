<?php
$page = 'skripsi';
$title = 'Pendaftaran Sidang Skripsi - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/mahasiswa/skripsi/pendaftaran'), '/');
require_once __DIR__ . '/../../layout/header.php';

$ta = is_array($tugasAkhir ?? null) ? $tugasAkhir : null;
$memberList = is_array($members ?? null) ? $members : [];
$me = is_array($currentMember ?? null) ? $currentMember : null;
$window = is_array($windowStatus ?? null) ? $windowStatus : ['is_open' => true, 'message' => null];
$isWindowOpen = !empty($window['is_open']);

$isKelompok = $ta !== null && !empty($ta['kelompok_id']) && count($memberList) > 1;

$statusBimbinganCukup = (bool) ($me['bimbingan_cukup'] ?? false);
$jumlahBimbingan = (int) ($me['jumlah_bimbingan'] ?? 0);
$minBimbingan = (int) ($me['min_bimbingan'] ?? 10);
$jumlahPenolakan = (int) ($me['jumlah_penolakan'] ?? 0);
$jumlahPenolakanDosen = (int) ($me['jumlah_penolakan_dosen'] ?? 0);
$jumlahPenolakanPenguji = (int) ($me['jumlah_penolakan_penguji'] ?? 0);
$pernahDitolak = (bool) ($me['pernah_ditolak'] ?? ($jumlahPenolakan > 0));

$certSummary = is_array($me['sertifikat_summary'] ?? null) ? $me['sertifikat_summary'] : [
    'total'          => 0,
    'has_minimum'    => false,
    'valid_count'    => 0,
    'rejected_count' => 0,
    'pending_count'  => 0,
    'is_valid'       => false,
    'status_label'   => 'Belum Ada Sertifikat',
];
$certList = is_array($me['sertifikat_list'] ?? null) ? $me['sertifikat_list'] : [];

$statusPersetujuanDosen = (string) ($me['status_persetujuan_dosen'] ?? 'belum_diajukan');
$sudahDaftar = (bool) ($me['sudah_daftar'] ?? false);
$siapDaftar = (bool) ($me['siap_daftar'] ?? false);

$jadwal = is_array($jadwalSkripsi ?? null) ? $jadwalSkripsi : null;
$sudahAdaJadwal = $jadwal !== null;

$jadwalTanggalLabel = '-';
$jadwalWaktuLabel = '-';
$jadwalStatusLabel = 'Terjadwal';
$jadwalStatusClass = 'border-purple-200 bg-purple-50 text-purple-700';
$jadwalIsDaring = false;
$jadwalLink = '';
$jadwalHasValidLink = false;

if ($sudahAdaJadwal) {
    $tz = new DateTimeZone('Asia/Jakarta');
    $curNow = new DateTimeImmutable('now', $tz);
    $dObj = DateTimeImmutable::createFromFormat('!Y-m-d', (string) ($jadwal['tanggal'] ?? ''), $tz);
    $dtEndObj = DateTimeImmutable::createFromFormat('!Y-m-d H:i', (string) ($jadwal['tanggal'] ?? '') . ' ' . (string) ($jadwal['waktu_selesai'] ?? '00:00'), $tz);

    $days = [1 => 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
    $months = [1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];

    if ($dObj) {
        $jadwalTanggalLabel = $days[(int) $dObj->format('N')] . ', ' . (int) $dObj->format('j') . ' ' . $months[(int) $dObj->format('n')] . ' ' . $dObj->format('Y');
    } else {
        $jadwalTanggalLabel = (string) ($jadwal['tanggal'] ?? '-');
    }

    $jadwalWaktuLabel = str_replace(':', '.', (string) ($jadwal['waktu_mulai'] ?? '-')) . ' – ' . str_replace(':', '.', (string) ($jadwal['waktu_selesai'] ?? '-')) . ' WIB';

    $isUpcoming = $dtEndObj instanceof DateTimeImmutable && $dtEndObj >= $curNow;
    $jadwalStatusLabel = $isUpcoming ? 'Akan Datang' : 'Selesai';
    $jadwalStatusClass = $isUpcoming ? 'border-primary/20 bg-primary/5 text-primary' : 'border-slate-200 bg-slate-100 text-slate-700';

    $jadwalIsDaring = strtolower((string) ($jadwal['jenis_pelaksanaan'] ?? '')) === 'daring';
    $jadwalLink = trim((string) ($jadwal['lokasi_link'] ?? ''));
    $parsedScheme = strtolower((string) parse_url($jadwalLink, PHP_URL_SCHEME));
    $jadwalHasValidLink = filter_var($jadwalLink, FILTER_VALIDATE_URL) && in_array($parsedScheme, ['http', 'https'], true);
}

$dosenNama = trim((string) ($ta['dosen_nama'] ?? ''));
if ($dosenNama !== '') {
    $gDepan = trim((string) ($ta['gelar_depan'] ?? ''));
    $gBelakang = trim((string) ($ta['gelar_belakang'] ?? ''));
    $dosenNama = ($gDepan !== '' ? $gDepan . ' ' : '') . $dosenNama . ($gBelakang !== '' ? ', ' . $gBelakang : '');
} else {
    $dosenNama = 'Belum Ditentukan';
}

$tahunAkademikLabel = trim((string) ($ta['tahun_akademik_tahun'] ?? ''));
if ($tahunAkademikLabel !== '') {
    $sem = ucfirst((string) ($ta['tahun_akademik_semester'] ?? ''));
    $tahunAkademikLabel .= ($sem !== '' ? ' ' . $sem : '');
} else {
    $tahunAkademikLabel = '-';
}

// Progres alur langkah
$stepValue = 1;
if ($statusBimbinganCukup) {
    $stepValue = 2;
}
if ($statusBimbinganCukup && !empty($certSummary['is_valid'])) {
    $stepValue = 3;
}
if ($statusBimbinganCukup && !empty($certSummary['is_valid']) && $statusPersetujuanDosen === 'disetujui') {
    $stepValue = 4;
}

$progressWidthClass = match ($stepValue) {
    2       => 'w-2/4',
    3       => 'w-3/4',
    4       => 'w-full',
    default => 'w-1/4',
};

// Header badge status
$headerBadgeText = 'Tahap persiapan bimbingan & berkas';
$headerBadgeClass = 'border-slate-200 bg-slate-50 text-slate-600';

if ($sudahAdaJadwal) {
    $headerBadgeText = 'Jadwal Sidang Ditentukan';
    $headerBadgeClass = 'border-purple-200 bg-purple-50 text-purple-700';
} elseif ($sudahDaftar) {
    $headerBadgeText = 'Sudah Mendaftar Sidang Skripsi';
    $headerBadgeClass = 'border-blue-200 bg-blue-50 text-blue-800';
} elseif ($siapDaftar) {
    $headerBadgeText = 'Siap Daftar Sidang Skripsi';
    $headerBadgeClass = 'border-emerald-200 bg-emerald-50 text-emerald-700';
} elseif ($statusPersetujuanDosen === 'menunggu') {
    $headerBadgeText = 'Menunggu Persetujuan Pembimbing';
    $headerBadgeClass = 'border-blue-200 bg-blue-50 text-blue-800';
} elseif ($statusPersetujuanDosen === 'ditolak') {
    $headerBadgeText = 'Pengajuan Ditolak Pembimbing';
    $headerBadgeClass = 'border-red-200 bg-red-50 text-red-800';
} elseif ($pernahDitolak) {
    $headerBadgeText = 'Pernah Ada Penolakan Sebelumnya';
    $headerBadgeClass = 'border-amber-200 bg-amber-50 text-amber-800';
}
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Flash Alerts -->
    <?php if (!empty($success)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            <p><?= htmlspecialchars((string) $success, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            <p><?= htmlspecialchars((string) $error, ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    <?php endif; ?>

    <?php if ($ta !== null && !$isWindowOpen && !empty($window['message'])): ?>
        <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900" role="status">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.72-1.36 3.486 0l6.518 11.59C19.02 16.04 18.045 18 16.518 18H3.482c-1.527 0-2.502-1.96-1.743-3.311l6.518-11.59zM11 14a1 1 0 11-2 0 1 1 0 012 0zm-1-2a1 1 0 01-1-1V8a1 1 0 112 0v3a1 1 0 01-1 1z" clip-rule="evenodd"/></svg>
            <p><?= htmlspecialchars((string) $window['message'], ENT_QUOTES, 'UTF-8') ?></p>
        </div>
    <?php endif; ?>

    <!-- Header dan Informasi Judul Skripsi -->
    <header class="space-y-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Pendaftaran Sidang Skripsi</h1>
            <p class="mt-1 text-sm text-slate-500">Penuhi syarat minimum bimbingan skripsi, verifikasi sertifikat akademik/kompetensi, dan dapatkan persetujuan pembimbing sebelum mendaftar sidang skripsi.</p>
        </div>

        <?php if ($ta !== null): ?>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="skripsi-title">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p id="skripsi-title" class="text-xs font-semibold uppercase tracking-wider text-slate-500">Topik / Judul Skripsi</p>
                        <h2 class="mt-2 text-base font-bold leading-relaxed text-slate-800 sm:text-lg">
                            <?= htmlspecialchars((string) ($ta['judul'] ?? 'Judul skripsi belum tersedia'), ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <p class="mt-2 text-sm text-slate-500">
                            Topik: <?= htmlspecialchars((string) ($ta['topik_judul'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                            · Tahun Akademik <?= htmlspecialchars($tahunAkademikLabel, ENT_QUOTES, 'UTF-8') ?>
                            · Pembimbing: <?= htmlspecialchars($dosenNama, ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    </div>
                    <span class="inline-flex shrink-0 items-center gap-2 self-start rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $headerBadgeClass ?>">
                        <?= htmlspecialchars($headerBadgeText, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
            </section>
        <?php endif; ?>
    </header>

    <?php if ($ta === null): ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <h2 class="text-base font-bold text-slate-800">Tugas Akhir Aktif Belum Ditemukan</h2>
            <p class="mt-2 text-sm text-slate-500">Anda belum memiliki tugas akhir aktif pada tahap skripsi. Silakan hubungi koordinator atau selesaikan tahapan proposal terlebih dahulu.</p>
        </section>
    <?php else: ?>

        <?php if ($sudahAdaJadwal): ?>
            <!-- Card Jadwal Sidang Skripsi Mahasiswa -->
            <section class="overflow-hidden rounded-2xl border-2 border-primary/30 bg-white shadow-sm" aria-labelledby="jadwal-skripsi-title">
                <div class="flex flex-col gap-3 border-b border-slate-100 bg-primary/5 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-primary/20 bg-white px-2.5 py-1 text-xs font-bold text-primary">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            Jadwal Sidang Skripsi Anda
                        </span>
                        <span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $jadwalStatusClass ?>">
                            <?= htmlspecialchars($jadwalStatusLabel, ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </div>
                    <p class="text-xs font-medium text-slate-500">
                        Jadwal resmi telah ditetapkan oleh admin
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 p-5 sm:grid-cols-3 sm:p-6">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal</p>
                        <p class="mt-1.5 text-sm font-bold text-slate-800"><?= htmlspecialchars($jadwalTanggalLabel, ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Waktu</p>
                        <p class="mt-1.5 text-sm font-bold tabular-nums text-slate-800"><?= htmlspecialchars($jadwalWaktuLabel, ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500"><?= $jadwalIsDaring ? 'Link Pelaksanaan' : 'Lokasi Pelaksanaan' ?></p>
                        <div class="mt-1.5 text-sm font-semibold text-slate-800">
                            <?php if ($jadwalIsDaring && $jadwalHasValidLink): ?>
                                <a href="<?= htmlspecialchars($jadwalLink, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="break-all text-primary underline decoration-primary/40 underline-offset-4 hover:text-primaryhover">
                                    Buka Tautan Sidang Daring
                                </a>
                            <?php elseif ($jadwalIsDaring): ?>
                                <span><?= htmlspecialchars($jadwalLink !== '' ? $jadwalLink : 'Daring (tautan belum tersedia)', ENT_QUOTES, 'UTF-8') ?></span>
                            <?php else: ?>
                                <span><?= htmlspecialchars((string) (($jadwal['gedung'] ?? '') . ' - ' . ($jadwal['ruangan'] ?? '')), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php $pengujiList = is_array($jadwal['penguji'] ?? null) ? $jadwal['penguji'] : []; ?>
                <?php if (!empty($pengujiList)): ?>
                    <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-4 sm:px-6">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dewan Penguji Sidang</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <?php foreach ($pengujiList as $penguji): ?>
                                <?php
                                $pNama = trim((string) ($penguji['nama_lengkap'] ?? ''));
                                $pDepan = trim((string) ($penguji['gelar_depan'] ?? ''));
                                $pBelakang = trim((string) ($penguji['gelar_belakang'] ?? ''));
                                $pFull = ($pDepan !== '' ? $pDepan . ' ' : '') . $pNama . ($pBelakang !== '' ? ', ' . $pBelakang : '');
                                $peranRaw = strtolower(trim((string) ($penguji['peran'] ?? '')));
                                $peranLabel = str_contains($peranRaw, 'ketua') ? 'Ketua Penguji' : 'Anggota Penguji';
                                ?>
                                <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700 shadow-xs">
                                    <span class="font-bold text-slate-800"><?= htmlspecialchars($pFull, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-slate-400">·</span>
                                    <span class="text-slate-500"><?= htmlspecialchars($peranLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </section>
        <?php endif; ?>

        <!-- Layout 2 Kolom: Kiri Persyaratan, Kanan Panel Aksi -->
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
            <!-- Kolom Kiri: 4 Langkah Persyaratan Sidang Skripsi -->
            <section class="space-y-6 lg:col-span-2" aria-labelledby="syarat-skripsi-title">
                <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="border-b border-slate-100 pb-4">
                        <h2 id="syarat-skripsi-title" class="text-base font-bold text-slate-800">Tahapan & Persyaratan Pendaftaran Sidang Skripsi</h2>
                        <p class="mt-1 text-sm text-slate-500">Penuhi seluruh persyaratan berurutan di bawah ini agar tombol pendaftaran dapat dibuka.</p>
                    </div>

                    <ol class="mt-5 space-y-4">
                        <!-- Step 1: Bimbingan Skripsi -->
                        <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= $statusBimbinganCukup ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?> text-sm font-bold" aria-hidden="true">1</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-slate-800">Bimbingan Skripsi</p>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $statusBimbinganCukup ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?>">
                                        <?= $jumlahBimbingan ?> / <?= $minBimbingan ?> Bimbingan
                                    </span>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    Status bimbingan skripsi: <strong class="<?= $statusBimbinganCukup ? 'text-emerald-700' : 'text-amber-700' ?>"><?= $statusBimbinganCukup ? 'Memenuhi Syarat' : 'Belum Memenuhi Syarat' ?></strong>.
                                    Minimum <?= $minBimbingan ?> kali bimbingan yang telah diterima dosen pembimbing.
                                </p>
                                <?php if ($pernahDitolak): ?>
                                    <p class="mt-1.5 text-xs font-medium text-amber-800">
                                        Terdapat <?= $jumlahPenolakan ?> penolakan sebelumnya (<?= $jumlahPenolakanDosen ?>x pembimbing, <?= $jumlahPenolakanPenguji ?>x penguji). Syarat minimum bimbingan bertambah menjadi <?= $minBimbingan ?> kali.
                                    </p>
                                <?php endif; ?>
                                <div class="mt-2">
                                    <a href="<?= BASE_URL ?>/mahasiswa/skripsi/bimbingan" class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline">
                                        Lihat Riwayat Bimbingan Skripsi →
                                    </a>
                                </div>
                            </div>
                        </li>

                        <!-- Step 2: Pengecekan Minimum 1 Sertifikat (Pengganti Upload Draft Proposal) -->
                        <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= !empty($certSummary['is_valid']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?> text-sm font-bold" aria-hidden="true">2</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-slate-800">Pengecekan Sertifikat Mahasiswa</p>
                                </div>
                                <p class="mt-1 text-xs text-slate-500">
                                    Persyaratan: Mahasiswa wajib mengunggah minimum 1 berkas sertifikat akademik/kompetensi pada profil mahasiswa.
                                </p>

                                <?php if (!empty($certList)): ?>
                                    <div class="mt-3 space-y-2">
                                        <p class="text-xs font-semibold text-slate-700">Daftar Sertifikat Terunggah (<?= count($certList) ?> berkas):</p>
                                        <div class="space-y-1.5">
                                            <?php foreach ($certList as $cert): ?>
                                                <?php
                                                $certStatus = $cert['status'] ?? 'menunggu';
                                                $certBadge = match ($certStatus) {
                                                    'valid'       => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                                                    'tidak_valid' => 'border-red-200 bg-red-50 text-red-700',
                                                    default       => 'border-amber-200 bg-amber-50 text-amber-800',
                                                };
                                                $certStatusText = match ($certStatus) {
                                                    'valid'       => 'Valid (Diterima Admin)',
                                                    'tidak_valid' => 'Tidak Valid (Ditolak Admin)',
                                                    default       => 'Menunggu Validasi Admin',
                                                };
                                                ?>
                                                <div class="flex flex-col gap-1 rounded-lg border border-slate-100 bg-slate-50 p-2.5 sm:flex-row sm:items-center sm:justify-between">
                                                    <div class="min-w-0 flex-1">
                                                        <p class="truncate text-xs font-semibold text-slate-800" title="<?= htmlspecialchars($cert['name'] ?? 'Sertifikat', ENT_QUOTES, 'UTF-8') ?>">
                                                            <?= htmlspecialchars($cert['name'] ?? 'Sertifikat', ENT_QUOTES, 'UTF-8') ?>
                                                        </p>
                                                        <?php if (!empty($cert['catatan'])): ?>
                                                            <p class="mt-0.5 text-xs text-red-600">
                                                                Catatan Admin: <?= htmlspecialchars($cert['catatan'], ENT_QUOTES, 'UTF-8') ?>
                                                            </p>
                                                        <?php endif; ?>
                                                    </div>
                                                    <div class="flex items-center gap-2 self-start sm:self-center">
                                                        <span class="inline-flex rounded-md border px-2 py-0.5 text-xs font-semibold <?= $certBadge ?>">
                                                            <?= $certStatusText ?>
                                                        </span>
                                                        <?php if (!empty($cert['url'])): ?>
                                                            <a href="<?= htmlspecialchars((string) $cert['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-md border border-slate-200 bg-white px-2 py-0.5 text-xs font-semibold text-primary hover:bg-slate-50">
                                                                Lihat File
                                                            </a>
                                                        <?php endif; ?>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <div class="mt-2 rounded-lg border border-red-200 bg-red-50 p-3 text-xs text-red-700">
                                        <p class="font-semibold">Belum ada sertifikat yang diunggah.</p>
                                        <p class="mt-0.5">Unggah minimal 1 berkas sertifikat akademik/kompetensi langsung pada kolom unggah di bawah sebelum mendaftar sidang skripsi.</p>
                                    </div>
                                <?php endif; ?>

                                <?php if (!$sudahAdaJadwal && !$sudahDaftar): ?>
                                    <form id="form-skripsi-sertifikat" action="<?= BASE_URL ?>/profil/sertifikat/upload" method="POST" enctype="multipart/form-data" class="mt-4 space-y-2.5 border-t border-slate-100 pt-4">
                                        <?= Auth::csrfField() ?>
                                        <input type="hidden" name="return_to" value="pendaftaran_skripsi">
                                        <span class="block text-xs font-semibold text-slate-700">Unggah Sertifikat Baru</span>
                                        <label id="skripsi-sertifikat-dropzone" for="skripsi-sertifikat-input"
                                               class="group relative flex cursor-pointer flex-col items-center justify-center gap-2.5 rounded-xl border-2 border-slate-200 bg-slate-50/70 px-5 py-5 text-center transition-all hover:border-primary/50 hover:bg-white focus-within:border-primary focus-within:bg-white focus-within:ring-2 focus-within:ring-primary/30">
                                            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-primary/10 text-primary transition-colors group-hover:bg-primary/15">
                                                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                                    <polyline points="17 8 12 3 7 8"></polyline>
                                                    <line x1="12" y1="3" x2="12" y2="15"></line>
                                                </svg>
                                            </span>
                                            <div class="space-y-0.5">
                                                <p class="text-xs font-semibold text-slate-800">Tarik &amp; letakkan berkas sertifikat di sini</p>
                                                <p class="text-xs text-slate-500">atau klik area ini untuk memilih file (bisa lebih dari 1 berkas)</p>
                                            </div>
                                            <span id="skripsi-sertifikat-btn" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition-colors group-hover:border-primary/40 group-hover:text-primary">
                                                Pilih Berkas Sertifikat
                                            </span>
                                            <p id="skripsi-sertifikat-status" class="text-xs font-medium text-slate-500" aria-live="polite">
                                                Format: PDF, JPG, PNG, atau WEBP · Maksimal 10 MB per berkas
                                            </p>
                                            <input id="skripsi-sertifikat-input" name="sertifikat[]" type="file" multiple accept=".pdf,image/jpeg,image/png,image/webp" class="sr-only">
                                        </label>
                                        <div id="skripsi-sertifikat-error" class="hidden flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700" role="alert">
                                            <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                                            </svg>
                                            <span id="skripsi-sertifikat-error-text"></span>
                                        </div>
                                        <p class="text-xs text-slate-500">
                                            Ingin menghapus sertifikat? <a href="<?= BASE_URL ?>/profil" class="font-semibold text-primary hover:underline">Kelola di halaman Profil</a>.
                                        </p>
                                    </form>
                                    <script>
                                        (() => {
                                            const form = document.getElementById('form-skripsi-sertifikat');
                                            const dropzone = document.getElementById('skripsi-sertifikat-dropzone');
                                            const fileInput = document.getElementById('skripsi-sertifikat-input');
                                            const uploadBtn = document.getElementById('skripsi-sertifikat-btn');
                                            const statusText = document.getElementById('skripsi-sertifikat-status');
                                            const errorBox = document.getElementById('skripsi-sertifikat-error');
                                            const errorText = document.getElementById('skripsi-sertifikat-error-text');

                                            if (!form || !dropzone || !fileInput || !uploadBtn || !statusText || !errorBox || !errorText) return;

                                            const maxBytes = 10 * 1024 * 1024;
                                            const allowedTypes = new Set(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
                                            const allowedExtRegex = /\.(pdf|jpe?g|png|webp)$/i;
                                            let isSubmitting = false;
                                            let dragDepth = 0;

                                            const showError = (msg) => {
                                                errorText.textContent = msg;
                                                errorBox.classList.remove('hidden');
                                            };

                                            const clearError = () => {
                                                errorText.textContent = '';
                                                errorBox.classList.add('hidden');
                                            };

                                            const setDragActive = (active) => {
                                                dropzone.classList.toggle('border-primary', active);
                                                dropzone.classList.toggle('bg-primary/5', active);
                                                dropzone.classList.toggle('ring-2', active);
                                                dropzone.classList.toggle('ring-primary/20', active);
                                                dropzone.classList.toggle('border-slate-200', !active);
                                                dropzone.classList.toggle('bg-slate-50/70', !active);
                                                if (!isSubmitting) {
                                                    statusText.textContent = active
                                                        ? 'Lepaskan berkas sertifikat di sini untuk mengunggah'
                                                        : 'Format: PDF, JPG, PNG, atau WEBP · Maksimal 10 MB per berkas';
                                                }
                                            };

                                            const validateAndConfirm = (fileList) => {
                                                if (isSubmitting || !fileList || fileList.length === 0) return;
                                                clearError();

                                                const files = Array.from(fileList);
                                                for (const file of files) {
                                                    const validType = allowedTypes.has(file.type) || allowedExtRegex.test(file.name || '');
                                                    if (!validType) {
                                                        fileInput.value = '';
                                                        showError('Format berkas "' + (file.name || 'Sertifikat') + '" tidak valid. Gunakan PDF, JPG, PNG, atau WEBP.');
                                                        return;
                                                    }
                                                    if (file.size > maxBytes) {
                                                        fileInput.value = '';
                                                        showError('Ukuran berkas "' + (file.name || 'Sertifikat') + '" melebihi batas maksimal 10 MB.');
                                                        return;
                                                    }
                                                }

                                                const label = files.length === 1
                                                    ? files[0].name
                                                    : files.length + ' berkas sertifikat (' + files.map((f) => f.name).join(', ') + ')';
                                                const confirmMessage = 'Apakah Anda yakin ingin mengunggah ' + label + ' ke daftar sertifikat Anda?';

                                                const proceedSubmit = () => {
                                                    isSubmitting = true;
                                                    statusText.textContent = 'Mengunggah ' + (files.length === 1 ? files[0].name : files.length + ' berkas') + '...';
                                                    dropzone.classList.add('opacity-60', 'pointer-events-none');
                                                    uploadBtn.textContent = 'Mengunggah...';
                                                    form.requestSubmit();
                                                };

                                                if (typeof window.showGlobalConfirm === 'function') {
                                                    window.showGlobalConfirm({ message: confirmMessage }, proceedSubmit);
                                                    const modalCancel = document.getElementById('btnGlobalConfirmCancel');
                                                    const modalBackdrop = document.getElementById('modalGlobalConfirmBackdrop');
                                                    const resetOnCancel = () => {
                                                        if (!isSubmitting) fileInput.value = '';
                                                    };
                                                    modalCancel?.addEventListener('click', resetOnCancel, { once: true });
                                                    modalBackdrop?.addEventListener('click', resetOnCancel, { once: true });
                                                } else if (window.confirm(confirmMessage)) {
                                                    proceedSubmit();
                                                } else {
                                                    fileInput.value = '';
                                                }
                                            };

                                            fileInput.addEventListener('change', () => {
                                                if (fileInput.files && fileInput.files.length > 0) {
                                                    validateAndConfirm(fileInput.files);
                                                }
                                            });

                                            ['dragenter', 'dragover'].forEach((evt) => {
                                                dropzone.addEventListener(evt, (e) => {
                                                    e.preventDefault();
                                                    e.stopPropagation();
                                                    if (isSubmitting) return;
                                                    if (evt === 'dragenter') dragDepth++;
                                                    setDragActive(true);
                                                });
                                            });

                                            dropzone.addEventListener('dragleave', (e) => {
                                                e.preventDefault();
                                                e.stopPropagation();
                                                dragDepth = Math.max(0, dragDepth - 1);
                                                if (dragDepth === 0) setDragActive(false);
                                            });

                                            dropzone.addEventListener('drop', (e) => {
                                                e.preventDefault();
                                                e.stopPropagation();
                                                dragDepth = 0;
                                                setDragActive(false);
                                                if (isSubmitting) return;

                                                const files = e.dataTransfer?.files;
                                                if (!files || files.length === 0) return;

                                                if (typeof DataTransfer !== 'undefined') {
                                                    const dt = new DataTransfer();
                                                    Array.from(files).forEach((f) => dt.items.add(f));
                                                    fileInput.files = dt.files;
                                                }
                                                validateAndConfirm(files);
                                            });
                                        })();
                                    </script>
                                <?php endif; ?>
                            </div>
                        </li>

                        <!-- Step 3: Persetujuan Dosen Pembimbing -->
                        <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= $statusPersetujuanDosen === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : ($statusPersetujuanDosen === 'menunggu' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-500') ?> text-sm font-bold" aria-hidden="true">3</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-slate-800">Persetujuan Dosen Pembimbing</p>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold <?= $statusPersetujuanDosen === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : ($statusPersetujuanDosen === 'menunggu' ? 'bg-blue-50 text-blue-700' : ($statusPersetujuanDosen === 'ditolak' ? 'bg-red-50 text-red-700' : 'bg-slate-100 text-slate-600')) ?>">
                                        <?= match ($statusPersetujuanDosen) {
                                            'disetujui' => 'Disetujui',
                                            'menunggu'  => 'Menunggu Persetujuan',
                                            'ditolak'   => 'Ditolak',
                                            default     => 'Belum Diajukan',
                                        } ?>
                                    </span>
                                </div>
                                <p class="mt-1 text-xs <?= $statusPersetujuanDosen === 'disetujui' ? 'text-emerald-700' : ($statusPersetujuanDosen === 'menunggu' ? 'text-blue-700' : ($statusPersetujuanDosen === 'ditolak' ? 'text-red-700' : 'text-slate-500')) ?>">
                                    <?php if ($statusPersetujuanDosen === 'menunggu'): ?>
                                        Notice pengajuan maju sidang telah terkirim. Menunggu persetujuan dosen pembimbing.
                                    <?php elseif ($statusPersetujuanDosen === 'disetujui'): ?>
                                        Dosen pembimbing telah menyetujui Anda untuk maju sidang skripsi.
                                    <?php elseif ($statusPersetujuanDosen === 'ditolak'): ?>
                                        Pengajuan belum disetujui. Silakan periksa catatan dan bimbingan kembali dengan dosen pembimbing sebelum mengajukan ulang.
                                    <?php else: ?>
                                        Kirimkan notice pengajuan ke dosen pembimbing setelah bimbingan mencukupi dan sertifikat divalidasi admin.
                                    <?php endif; ?>
                                </p>
                            </div>
                        </li>

                        <!-- Step 4: Pendaftaran Sidang Skripsi -->
                        <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= ($sudahAdaJadwal || $sudahDaftar || $siapDaftar) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?> text-sm font-bold" aria-hidden="true">4</span>
                            <div class="min-w-0 flex-1">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-sm font-semibold text-slate-800"><?= $sudahAdaJadwal ? 'Sidang Skripsi Telah Dijadwalkan' : 'Pendaftaran Sidang Skripsi' ?></p>
                                    <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold <?= ($sudahAdaJadwal || $sudahDaftar) ? 'bg-emerald-50 text-emerald-700' : ($siapDaftar ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600') ?>">
                                        <?= $sudahAdaJadwal ? 'Terjadwal' : ($sudahDaftar ? 'Terdaftar' : ($siapDaftar ? 'Siap Mendaftar' : 'Belum Terbuka')) ?>
                                    </span>
                                </div>
                                <p class="mt-1 text-xs <?= ($sudahAdaJadwal || $sudahDaftar || $siapDaftar) ? 'text-emerald-700' : 'text-slate-500' ?>">
                                    <?php if ($sudahAdaJadwal): ?>
                                        Jadwal sidang skripsi resmi telah ditetapkan oleh admin.
                                    <?php elseif ($sudahDaftar): ?>
                                        Pendaftaran sidang skripsi telah terkirim ke admin untuk verifikasi berkas dan penetapan jadwal.
                                    <?php elseif ($siapDaftar): ?>
                                        Seluruh persyaratan telah terverifikasi. Tekan tombol "Daftar Sidang Skripsi" di panel samping untuk mendaftar.
                                    <?php else: ?>
                                        Terbuka setelah bimbingan mencukupi, sertifikat divalidasi admin, dan disetujui dosen pembimbing.
                                    <?php endif; ?>
                                </p>
                            </div>
                        </li>
                    </ol>
                </div>
            </section>

            <!-- Kolom Kanan: Panel Aksi Pengajuan & Pendaftaran -->
            <aside class="space-y-5" aria-labelledby="aksi-title">
                <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                    <div class="border-b border-slate-100 pb-4">
                        <h2 id="aksi-title" class="text-base font-bold text-slate-800">Status & Aksi Pendaftaran</h2>
                        <p class="mt-1 text-sm text-slate-500">Pantau progres dan lakukan aksi pengajuan sidang skripsi.</p>
                    </div>

                    <div class="mt-4 space-y-3">
                        <div class="flex items-center justify-between text-sm">
                            <span class="text-slate-500">Progres Alur</span>
                            <span class="font-bold text-slate-800"><?= $stepValue ?> dari 4 Tahap</span>
                        </div>
                        <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Progres alur pendaftaran" aria-valuemin="0" aria-valuemax="4" aria-valuenow="<?= $stepValue ?>">
                            <div class="h-full rounded-full bg-primary transition-all <?= $progressWidthClass ?>"></div>
                        </div>
                    </div>

                    <div class="mt-6 space-y-4">
                        <?php if ($sudahAdaJadwal): ?>
                            <div class="rounded-xl border border-purple-200 bg-purple-50 p-4 text-center">
                                <p class="text-xs font-semibold uppercase tracking-wider text-purple-700">Status Sidang</p>
                                <p class="mt-1 text-sm font-bold text-purple-900">Jadwal Sidang Skripsi Telah Ditetapkan</p>
                                <p class="mt-1 text-xs text-purple-700">Persiapkan berkas dan presentasi untuk hari pelaksanaan.</p>
                            </div>

                        <?php elseif ($sudahDaftar): ?>
                            <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-center">
                                <p class="text-xs font-semibold uppercase tracking-wider text-blue-700">Status Pendaftaran</p>
                                <p class="mt-1 text-sm font-bold text-blue-900">Pendaftaran Sidang Terkirim</p>
                                <p class="mt-1 text-xs text-blue-700">Admin sedang memvalidasi sertifikat dan menyusun jadwal sidang skripsi.</p>
                            </div>

                        <?php else: ?>
                            <!-- Aksi 1: Ajukan ke Dosen Pembimbing -->
                            <?php
                            $bisaAjukan = $isWindowOpen
                                && $statusBimbinganCukup
                                && !empty($certSummary['is_valid'])
                                && in_array($statusPersetujuanDosen, ['belum_diajukan', 'ditolak'], true);
                            ?>

                            <?php if ($statusPersetujuanDosen === 'menunggu'): ?>
                                <div class="rounded-xl border border-blue-200 bg-blue-50 p-4 text-xs text-blue-800">
                                    <p class="font-bold">Menunggu Persetujuan Pembimbing</p>
                                    <p class="mt-1">Notice "Pengajuan Mau Sidang Skripsi" telah dikirimkan. Dosen pembimbing sedang meninjau kelayakan berkas Anda.</p>
                                </div>
                            <?php else: ?>
                                <form action="<?= BASE_URL . $baseRoute ?>/ajukan" method="POST" class="space-y-3">
                                    <?= Auth::csrfField() ?>
                                    <button type="submit" <?= $bisaAjukan ? '' : 'disabled' ?> class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                                        Ajukan ke Pembimbing
                                    </button>
                                    <?php if (!$bisaAjukan): ?>
                                        <p class="text-xs text-slate-400 text-center">
                                            <?php
                                            if (!$isWindowOpen) {
                                                echo 'Periode registrasi belum aktif.';
                                            } elseif (!$statusBimbinganCukup) {
                                                echo 'Bimbingan belum mencukupi.';
                                            } elseif (empty($certSummary['has_minimum'])) {
                                                echo 'Minimal 1 sertifikat wajib diunggah di profil.';
                                            } elseif (empty($certSummary['is_valid'])) {
                                                echo !empty($certSummary['pending_count'])
                                                    ? 'Menunggu validasi sertifikat oleh admin.'
                                                    : 'Sertifikat belum valid / ditolak admin.';
                                            }
                                            ?>
                                        </p>
                                    <?php endif; ?>
                                </form>
                            <?php endif; ?>

                            <!-- Aksi 2: Finalisasi Pendaftaran Sidang Skripsi -->
                            <?php
                            $displayMembers = !empty($memberList) ? $memberList : ($me ? [$me] : []);
                            $anggotaSiapCount = 0;
                            $semuaSudahDaftar = true;
                            foreach ($displayMembers as $mCheck) {
                                if (!empty($mCheck['siap_daftar'])) {
                                    $anggotaSiapCount++;
                                }
                                if (empty($mCheck['sudah_daftar'])) {
                                    $semuaSudahDaftar = false;
                                }
                            }
                            $adaYangSiapDaftar = ($anggotaSiapCount > 0);
                            $bisaDaftar = $isWindowOpen && $adaYangSiapDaftar && !$semuaSudahDaftar;
                            ?>

                            <form action="<?= BASE_URL . $baseRoute ?>/daftar" method="POST" class="space-y-4 border-t border-slate-100 pt-4">
                                <?= Auth::csrfField() ?>
                                <fieldset class="space-y-3">
                                    <legend class="text-sm font-semibold text-slate-800">
                                        <?= $isKelompok ? 'Anggota kelompok yang maju sidang' : 'Peserta sidang skripsi' ?>
                                    </legend>
                                    <p class="text-xs leading-relaxed text-slate-500">
                                        <?= $isKelompok ? 'Centang anggota yang berpartisipasi pada sesi ini. Checkbox aktif hanya jika seluruh komponen persyaratan anggota telah disetujui.' : 'Checkbox aktif setelah seluruh komponen persyaratan Anda diverifikasi dan disetujui pembimbing.' ?>
                                    </p>

                                    <?php foreach ($displayMembers as $anggota): ?>
                                        <?php
                                        $memberSiapDaftar = !empty($anggota['siap_daftar']);
                                        $memberSudahDaftar = !empty($anggota['sudah_daftar']);
                                        $checkboxEnabled = $memberSiapDaftar && $isWindowOpen && !$memberSudahDaftar;
                                        $mCertSummary = is_array($anggota['sertifikat_summary'] ?? null) ? $anggota['sertifikat_summary'] : [];
                                        $certStatusStr = !empty($mCertSummary['is_valid']) ? 'Valid' : (!empty($mCertSummary['has_minimum']) ? 'Menunggu' : 'Belum Ada');
                                        ?>
                                        <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 <?= $checkboxEnabled ? 'cursor-pointer hover:bg-slate-50' : 'cursor-not-allowed bg-slate-50' ?> focus-within:ring-2 focus-within:ring-primary/30">
                                            <input
                                                type="checkbox"
                                                name="anggota_kelompok[]"
                                                value="<?= htmlspecialchars((string) ($anggota['mahasiswa_id'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                                <?= ($memberSiapDaftar || $memberSudahDaftar) ? 'checked' : '' ?>
                                                <?= $checkboxEnabled ? '' : 'disabled' ?>
                                                class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary focus:ring-2 focus:ring-primary/30 disabled:cursor-not-allowed"
                                            >
                                            <span class="min-w-0 flex-1">
                                                <span class="block text-sm font-semibold text-slate-800">
                                                    <?= htmlspecialchars((string) ($anggota['nama'] ?? '-'), ENT_QUOTES, 'UTF-8') ?>
                                                </span>
                                                <span class="mt-0.5 block text-xs text-slate-500">
                                                    NIM <?= htmlspecialchars((string) ($anggota['nim'] ?? '-'), ENT_QUOTES, 'UTF-8') ?> · Bimbingan <?= (int) ($anggota['jumlah_bimbingan'] ?? 0) ?>/<?= (int) ($anggota['min_bimbingan'] ?? 10) ?> · Sertifikat: <?= $certStatusStr ?>
                                                </span>
                                                <?php if (!$memberSiapDaftar && !$memberSudahDaftar && !empty($anggota['alasan_belum_siap'])): ?>
                                                    <span class="mt-1 block text-xs text-amber-700">
                                                        <?= htmlspecialchars((string) $anggota['alasan_belum_siap'], ENT_QUOTES, 'UTF-8') ?>
                                                    </span>
                                                <?php endif; ?>
                                            </span>
                                            <span class="shrink-0 text-xs font-semibold <?= $memberSudahDaftar ? 'text-blue-700' : ($memberSiapDaftar ? 'text-emerald-700' : 'text-amber-700') ?>">
                                                <?php if ($memberSudahDaftar): ?>
                                                    Terdaftar
                                                <?php elseif ($memberSiapDaftar): ?>
                                                    Terverifikasi
                                                <?php else: ?>
                                                    Belum Lengkap
                                                <?php endif; ?>
                                            </span>
                                        </label>
                                    <?php endforeach; ?>

                                    <p class="text-xs text-slate-500">Peserta siap daftar: <?= $anggotaSiapCount ?>/<?= count($displayMembers) ?> mahasiswa</p>
                                </fieldset>

                                <?php if ($semuaSudahDaftar): ?>
                                    <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-center text-xs font-semibold text-emerald-700">
                                        Seluruh peserta telah terdaftar untuk sidang skripsi.
                                    </div>
                                <?php else: ?>
                                    <button type="submit" <?= $bisaDaftar ? '' : 'disabled' ?> class="w-full inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                                        Daftar Sidang Skripsi
                                    </button>
                                    <?php if (!$bisaDaftar && $statusPersetujuanDosen !== 'disetujui'): ?>
                                        <p class="text-xs text-slate-400 text-center">
                                            Tombol pendaftaran akan aktif setelah pembimbing memberikan persetujuan.
                                        </p>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </form>
                        <?php endif; ?>
                    </div>
                </section>
            </aside>
        </div>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
