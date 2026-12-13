<?php
$page = 'sempro';
$title = 'Pendaftaran Seminar Proposal - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/mahasiswa/sempro/pendaftaran'), '/');
require_once __DIR__ . '/../../layout/header.php';

$ta = is_array($tugasAkhir ?? null) ? $tugasAkhir : null;
$memberList = is_array($members ?? null) ? $members : [];
$me = is_array($currentMember ?? null) ? $currentMember : null;
$window = is_array($windowStatus ?? null) ? $windowStatus : ['is_open' => true, 'message' => null];
$isWindowOpen = !empty($window['is_open']);

$isKelompok = $ta !== null && !empty($ta['kelompok_id']) && count($memberList) > 1;

$statusBimbinganCukup = (bool) ($me['bimbingan_cukup'] ?? false);
$jumlahBimbingan = (int) ($me['jumlah_bimbingan'] ?? 0);
$minBimbingan = (int) ($me['min_bimbingan'] ?? 3);
$jumlahPenolakan = (int) ($me['jumlah_penolakan'] ?? 0);
$jumlahPenolakanDosen = (int) ($me['jumlah_penolakan_dosen'] ?? 0);
$jumlahPenolakanPenguji = (int) ($me['jumlah_penolakan_penguji'] ?? 0);
$pernahDitolak = (bool) ($me['pernah_ditolak'] ?? ($jumlahPenolakan > 0));
$pernahDitolakPenguji = (bool) ($me['pernah_ditolak_penguji'] ?? false);
$draftTersedia = (bool) ($me['draft_tersedia'] ?? false);
$draftTerbaru = (bool) ($me['draft_terbaru'] ?? false);
$draftUrl = $me['draft_proposal_url'] ?? ($ta['draft_proposal_url'] ?? null);
$statusPersetujuanDosen = (string) ($me['status_persetujuan_dosen'] ?? 'belum_diajukan');
$sudahDaftar = (bool) ($me['sudah_daftar'] ?? false);
$siapDaftar = (bool) ($me['siap_daftar'] ?? false);

$jadwal = is_array($jadwalSempro ?? null) ? $jadwalSempro : null;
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

$anggotaSiap = 0;
$adaYangSiapDaftar = false;
$semuaSudahDaftar = count($memberList) > 0;

$bisaUploadDiriSendiri = ($me !== null
    && empty($me['sudah_daftar'])
    && $statusPersetujuanDosen !== 'menunggu'
    && !$sudahAdaJadwal);
$bisaAjukanSendiri = ($me !== null
    && empty($me['sudah_daftar'])
    && in_array($statusPersetujuanDosen, ['belum_diajukan', 'ditolak'], true)
    && $statusBimbinganCukup
    && $draftTersedia
    && $draftTerbaru);

foreach ($memberList as $anggota) {
    if (!empty($anggota['siap_daftar'])) {
        $anggotaSiap++;
        $adaYangSiapDaftar = true;
    }
    if (empty($anggota['sudah_daftar'])) {
        $semuaSudahDaftar = false;
    }
}

$tahunAkademikLabel = '-';
if ($ta !== null) {
    $tahun = (string) ($ta['tahun_akademik_tahun'] ?? '');
    $semester = !empty($ta['tahun_akademik_semester']) ? ucfirst((string) $ta['tahun_akademik_semester']) : '';
    $tahunAkademikLabel = trim($tahun . ($semester !== '' ? ' ' . $semester : ''));
}

$dosenNama = '-';
if ($ta !== null && !empty($ta['dosen_nama'])) {
    $dosenNama = trim(
        (!empty($ta['gelar_depan']) ? $ta['gelar_depan'] . ' ' : '')
        . $ta['dosen_nama']
        . (!empty($ta['gelar_belakang']) ? ', ' . $ta['gelar_belakang'] : '')
    );
}

$stepValue = 1;
$progressWidthClass = 'w-1/4';
if ($sudahAdaJadwal || $sudahDaftar || $siapDaftar || $adaYangSiapDaftar) {
    $stepValue = 4;
    $progressWidthClass = 'w-full';
} elseif ($statusPersetujuanDosen === 'menunggu' || $statusPersetujuanDosen === 'disetujui') {
    $stepValue = 3;
    $progressWidthClass = 'w-3/4';
} elseif ($draftTersedia && $draftTerbaru) {
    $stepValue = 2;
    $progressWidthClass = 'w-1/2';
}

$headerBadgeText = 'Persiapan pendaftaran';
$headerBadgeClass = 'border-amber-200 bg-amber-50 text-amber-800';
if ($sudahAdaJadwal) {
    $headerBadgeText = 'Jadwal seminar ditentukan';
    $headerBadgeClass = 'border-purple-200 bg-purple-50 text-purple-700';
} elseif ($sudahDaftar) {
    $headerBadgeText = 'Sudah terdaftar seminar';
    $headerBadgeClass = 'border-emerald-200 bg-emerald-50 text-emerald-700';
} elseif ($siapDaftar || $adaYangSiapDaftar) {
    $headerBadgeText = 'Siap daftar seminar';
    $headerBadgeClass = 'border-emerald-200 bg-emerald-50 text-emerald-700';
} elseif ($pernahDitolak) {
    $headerBadgeText = 'Pengajuan ulang diperlukan';
    $headerBadgeClass = 'border-amber-200 bg-amber-50 text-amber-800';
} elseif ($statusPersetujuanDosen === 'menunggu') {
    $headerBadgeText = 'Menunggu persetujuan pembimbing';
    $headerBadgeClass = 'border-blue-200 bg-blue-50 text-blue-800';
}
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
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

    <!-- Header dan topik proposal -->
    <header class="space-y-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Pendaftaran Seminar Proposal</h1>
            <p class="mt-1 text-sm text-slate-500">Selesaikan verifikasi bimbingan, unggah draft proposal, dan persetujuan pembimbing sebelum mendaftarkan seminar.</p>
        </div>

        <?php if ($ta !== null): ?>
            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="topik-title">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                    <div class="min-w-0">
                        <p id="topik-title" class="text-xs font-semibold uppercase tracking-wider text-slate-500">Topik / Judul Proposal</p>
                        <h2 class="mt-2 text-base font-bold leading-relaxed text-slate-800 sm:text-lg">
                            <?= htmlspecialchars((string) ($ta['judul'] ?? 'Judul tugas akhir belum tersedia'), ENT_QUOTES, 'UTF-8') ?>
                        </h2>
                        <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm text-slate-500">
                            <span><span class="font-semibold text-slate-700">Topik:</span> <?= htmlspecialchars((string) ($ta['topik_judul'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="hidden text-slate-300 sm:inline" aria-hidden="true">·</span>
                            <span><span class="font-semibold text-slate-700">Tahun Akademik:</span> <?= htmlspecialchars($tahunAkademikLabel, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="hidden text-slate-300 sm:inline" aria-hidden="true">·</span>
                            <span><span class="font-semibold text-slate-700">Pembimbing:</span> <?= htmlspecialchars($dosenNama, ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                    </div>
                    <span class="inline-flex shrink-0 items-center gap-2 self-start rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $headerBadgeClass ?>">
                        <?= htmlspecialchars($headerBadgeText, ENT_QUOTES, 'UTF-8') ?>
                    </span>
                </div>
            </section>

            <?php if ($pernahDitolakPenguji && !$sudahAdaJadwal && in_array((string)($ta['status'] ?? ''), ['bimbingan_proposal', 'pengajuan_seminar'], true)): ?>
                <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900" role="alert">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
                    </svg>
                    <div>
                        <p class="font-bold">Hasil Seminar Proposal Sebelumnya: Tidak Diterima (Nilai di Bawah Batas Minimum)</p>
                        <p class="mt-1 text-xs leading-relaxed">
                            Sesuai hasil penilaian dewan penguji, Anda harus mendaftar seminar proposal kembali dari awal:
                            penuhi bimbingan tambahan (+1 kali bimbingan sebelum seminar menjadi <?= $minBimbingan ?> kali), unggah draft proposal perbaikan terbaru, kirim notice pengajuan ke pembimbing kembali, lalu daftarkan seminar proposal ulang.
                        </p>
                    </div>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </header>

    <?php if ($ta === null): ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <h2 class="text-base font-bold text-slate-800">Tugas Akhir Aktif Belum Ditemukan</h2>
            <p class="mt-2 text-sm text-slate-500">Anda belum memiliki pengajuan tugas akhir aktif. Silakan ajukan judul tugas akhir terlebih dahulu sebelum mendaftar seminar proposal.</p>
        </section>
    <?php else: ?>
        <?php if ($sudahAdaJadwal): ?>
            <section class="overflow-hidden rounded-2xl border-2 border-primary/30 bg-white shadow-sm" aria-labelledby="jadwal-sempro-title">
                <div class="flex flex-col gap-3 border-b border-slate-100 bg-primary/5 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-primary/20 bg-white px-2.5 py-1 text-xs font-bold text-primary">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            Jadwal Seminar Proposal Anda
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
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500"><?= $jadwalIsDaring ? 'Link Seminar' : 'Lokasi Seminar' ?></p>
                        <div class="mt-1.5 text-sm font-semibold text-slate-800">
                            <?php if ($jadwalIsDaring && $jadwalHasValidLink): ?>
                                <a href="<?= htmlspecialchars($jadwalLink, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="break-all text-primary underline decoration-primary/40 underline-offset-4 hover:text-primaryhover">
                                    Buka Tautan Seminar Daring
                                </a>
                            <?php elseif ($jadwalIsDaring): ?>
                                <span><?= htmlspecialchars($jadwalLink !== '' ? $jadwalLink : 'Daring (tautan belum tersedia)', ENT_QUOTES, 'UTF-8') ?></span>
                            <?php else: ?>
                                <span><?= htmlspecialchars((string) ($jadwal['lokasi_label'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <?php $pengujiList = is_array($jadwal['penguji'] ?? null) ? $jadwal['penguji'] : []; ?>
                <?php if (!empty($pengujiList)): ?>
                    <div class="border-t border-slate-100 bg-slate-50/50 px-5 py-4 sm:px-6">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dewan Penguji Seminar</p>
                        <div class="mt-2 flex flex-wrap gap-2">
                            <?php foreach ($pengujiList as $penguji): ?>
                                <?php
                                $pNama = trim((string) ($penguji['nama'] ?? ''));
                                $peranRaw = strtolower(trim((string) ($penguji['peran'] ?? '')));
                                $peranLabel = str_contains($peranRaw, 'ketua') ? 'Ketua Penguji' : 'Anggota Penguji';
                                ?>
                                <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs text-slate-700 shadow-xs">
                                    <span class="font-bold text-slate-800"><?= htmlspecialchars($pNama, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-slate-400">&middot;</span>
                                    <span class="text-slate-500"><?= htmlspecialchars($peranLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="border-t border-slate-100 px-5 py-4 sm:px-6">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen Pembimbing</p>
                    <p class="mt-1 text-sm font-semibold text-slate-800"><?= htmlspecialchars((string) ($jadwal['pembimbing'] ?? $dosenNama), ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </section>
        <?php endif; ?>

        <!-- Layout utama: status alur dan panel aksi -->
        <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
            <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2" aria-labelledby="checklist-title">
                <div class="border-b border-slate-100 pb-4">
                    <h2 id="checklist-title" class="text-base font-bold text-slate-800">Alur & Verifikasi Persyaratan</h2>
                    <p class="mt-1 text-sm text-slate-500">Sistem memeriksa jumlah bimbingan, histori seminar, draft proposal, dan persetujuan pembimbing berdasarkan tahun akademik yang sama.</p>
                </div>

                <ol class="space-y-3">
                    <!-- Step 1 -->
                    <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= $statusBimbinganCukup ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700' ?> text-sm font-bold" aria-hidden="true">1</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-800">Pemeriksaan bimbingan dan histori seminar</p>
                            <p class="mt-1 text-xs <?= $statusBimbinganCukup ? 'text-emerald-700' : 'text-amber-800' ?>">
                                <?php if ($statusBimbinganCukup): ?>
                                    Bimbingan minimum <?= $minBimbingan ?> kali terpenuhi untuk tahun akademik ini (<?= $jumlahBimbingan ?>/<?= $minBimbingan ?> diterima).
                                <?php else: ?>
                                    Jumlah bimbingan diterima pada tahun akademik ini baru <?= $jumlahBimbingan ?> dari minimum <?= $minBimbingan ?> kali.
                                <?php endif; ?>
                            </p>
                            <?php if ($pernahDitolak && !$statusBimbinganCukup): ?>
                                <p class="mt-2 text-xs font-medium text-amber-800">
                                    Terdapat <?= $jumlahPenolakan ?> penolakan sebelumnya pada tahun akademik ini (<?= $jumlahPenolakanDosen ?>x dosen pembimbing, <?= $jumlahPenolakanPenguji ?>x penguji). Proses wajib diulang dari awal: syarat minimum bimbingan bertambah +<?= $jumlahPenolakan ?> menjadi <?= $minBimbingan ?> kali, wajib unggah draft proposal terbaru, lalu ajukan ulang ke pembimbing.
                                </p>
                            <?php endif; ?>
                        </div>
                    </li>

                    <!-- Step 2 -->
                    <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= ($draftTersedia && $draftTerbaru) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?> text-sm font-bold" aria-hidden="true">2</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-800">Unggah draft proposal</p>
                            <?php if ($draftTersedia && $draftTerbaru): ?>
                                <p class="mt-1 text-xs text-emerald-700">Draft proposal sudah diunggah ke penyimpanan cloud.</p>
                            <?php elseif ($draftTersedia && !$draftTerbaru): ?>
                                <p class="mt-1 text-xs font-medium text-amber-800">
                                    <?= $pernahDitolak ? 'Draft lama tersedia, namun Anda wajib mengunggah draft proposal terbaru setelah penolakan.' : 'Draft lama tersedia, namun Anda wajib mengunggah draft proposal terbaru setelah bimbingan tambahan.' ?>
                                </p>
                            <?php else: ?>
                                <p class="mt-1 text-xs text-slate-500">Draft proposal terbaru (PDF) belum diunggah.</p>
                            <?php endif; ?>

                            <?php if (!empty($draftUrl)): ?>
                                <a href="<?= htmlspecialchars((string) $draftUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:underline">
                                    Lihat Draft Proposal Saat Ini
                                </a>
                            <?php endif; ?>
                        </div>
                    </li>

                    <!-- Step 3 -->
                    <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= $statusPersetujuanDosen === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : ($statusPersetujuanDosen === 'menunggu' ? 'bg-blue-50 text-blue-700' : 'bg-slate-100 text-slate-500') ?> text-sm font-bold" aria-hidden="true">3</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-800">Persetujuan dosen pembimbing</p>
                            <p class="mt-1 text-xs <?= $statusPersetujuanDosen === 'disetujui' ? 'text-emerald-700' : ($statusPersetujuanDosen === 'menunggu' ? 'text-blue-700' : ($statusPersetujuanDosen === 'ditolak' ? 'text-red-700' : 'text-slate-500')) ?>">
                                <?php if ($statusPersetujuanDosen === 'menunggu'): ?>
                                    Menunggu keputusan dosen pembimbing. Notice "Pengajuan Maju Seminar Proposal" sudah dikirim.
                                <?php elseif ($statusPersetujuanDosen === 'disetujui'): ?>
                                    Pengajuan maju seminar telah disetujui pembimbing.
                                <?php elseif ($statusPersetujuanDosen === 'ditolak'): ?>
                                    Pengajuan perlu perbaikan. Diskusikan tindak lanjut dengan pembimbing, perbarui syarat, lalu ajukan kembali.
                                <?php else: ?>
                                    Tekan tombol pengajuan di panel kanan untuk mengirim notice "Pengajuan Maju Seminar Proposal" ke pembimbing.
                                <?php endif; ?>
                            </p>
                        </div>
                    </li>

                    <!-- Step 4 -->
                    <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= ($sudahAdaJadwal || $sudahDaftar || $siapDaftar || $adaYangSiapDaftar) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?> text-sm font-bold" aria-hidden="true">4</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-800"><?= $sudahAdaJadwal ? 'Seminar proposal telah dijadwalkan' : 'Pendaftaran seminar proposal' ?></p>
                            <p class="mt-1 text-xs <?= ($sudahAdaJadwal || $sudahDaftar || $siapDaftar || $adaYangSiapDaftar) ? 'text-emerald-700' : 'text-slate-500' ?>">
                                <?php if ($sudahAdaJadwal): ?>
                                    Seminar proposal Anda telah dijadwalkan. Buka detail jadwal untuk melihat waktu, lokasi, dan dosen penguji.
                                <?php elseif ($sudahDaftar): ?>
                                    Pendaftaran seminar proposal Anda telah terkirim dan tercatat pada sistem.
                                <?php elseif ($siapDaftar || $adaYangSiapDaftar): ?>
                                    Seluruh persyaratan terverifikasi. Centang peserta yang akan maju dan tekan "Daftar Seminar Proposal".
                                <?php else: ?>
                                    Terbuka setelah bimbingan, draft terbaru, dan persetujuan pembimbing diverifikasi sistem.
                                <?php endif; ?>
                            </p>
                        </div>
                    </li>
                </ol>

                <?php if ($bisaUploadDiriSendiri): ?>
                <!-- Form Upload Draft Proposal ke S3 -->
                <form id="form-upload-draft-proposal" action="<?= BASE_URL . $baseRoute ?>/upload-draft" method="POST" enctype="multipart/form-data" class="space-y-3 border-t border-slate-100 pt-5">
                    <?= Auth::csrfField() ?>
                    <span class="block text-sm font-semibold text-slate-800">Unggah Draft Proposal Anda (PDF)</span>
                    <label id="draft-proposal-dropzone" for="draft-proposal"
                           class="group relative flex cursor-pointer flex-col items-center justify-center gap-3 rounded-xl border-2 border-slate-200 bg-slate-50/70 px-6 py-7 text-center transition-all hover:border-primary/50 hover:bg-white focus-within:border-primary focus-within:bg-white focus-within:ring-2 focus-within:ring-primary/30">
                        <span class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-primary transition-colors group-hover:bg-primary/15">
                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                                <polyline points="17 8 12 3 7 8"></polyline>
                                <line x1="12" y1="3" x2="12" y2="15"></line>
                            </svg>
                        </span>
                        <div class="space-y-1">
                            <p id="draft-dropzone-title" class="text-sm font-semibold text-slate-800">
                                Tarik &amp; letakkan file PDF di sini
                            </p>
                            <p class="text-xs text-slate-500">
                                atau klik area ini untuk memilih file dari perangkat Anda
                            </p>
                        </div>
                        <span id="upload-draft-button" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 shadow-sm transition-colors group-hover:border-primary/40 group-hover:text-primary">
                            Pilih File PDF
                        </span>
                        <p id="draft-dropzone-status" class="text-xs font-medium text-slate-500" aria-live="polite">
                            Format PDF · Maksimal 10 MB
                        </p>
                        <input id="draft-proposal" name="draft_proposal" type="file" accept=".pdf,application/pdf" class="sr-only">
                    </label>
                    <div id="draft-dropzone-error" class="hidden flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs font-medium text-red-700" role="alert">
                        <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                        </svg>
                        <span id="draft-dropzone-error-text"></span>
                    </div>
                    <p class="text-xs text-slate-500">
                        <?= $isKelompok ? 'Setiap anggota tim mengunggah draft proposal masing-masing dalam format PDF (maksimal 10 MB).' : 'Gunakan draft proposal terbaru dalam format PDF (maksimal 10 MB).' ?>
                    </p>
                </form>
                <script>
                    (() => {
                        const form = document.getElementById('form-upload-draft-proposal');
                        const dropzone = document.getElementById('draft-proposal-dropzone');
                        const fileInput = document.getElementById('draft-proposal');
                        const uploadButton = document.getElementById('upload-draft-button');
                        const statusText = document.getElementById('draft-dropzone-status');
                        const errorBox = document.getElementById('draft-dropzone-error');
                        const errorText = document.getElementById('draft-dropzone-error-text');

                        if (!form || !dropzone || !fileInput || !uploadButton || !statusText || !errorBox || !errorText) return;

                        const maxBytes = 10 * 1024 * 1024;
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
                                    ? 'Lepaskan file PDF di sini untuk mengunggah'
                                    : 'Format PDF · Maksimal 10 MB';
                            }
                        };

                        const validateAndSubmit = (file) => {
                            if (isSubmitting || !file) return;
                            clearError();

                            const isPdf = file.type === 'application/pdf' || /\.pdf$/i.test(file.name || '');
                            if (!isPdf) {
                                fileInput.value = '';
                                showError('Format file harus PDF (.pdf).');
                                return;
                            }

                            if (file.size > maxBytes) {
                                fileInput.value = '';
                                showError('Ukuran file melebihi batas maksimal 10 MB.');
                                return;
                            }

                            isSubmitting = true;
                            statusText.textContent = 'Mengunggah ' + file.name + '...';
                            dropzone.classList.add('opacity-60', 'pointer-events-none');
                            uploadButton.textContent = 'Mengunggah...';
                            form.requestSubmit();
                        };

                        fileInput.addEventListener('change', () => {
                            if (fileInput.files && fileInput.files.length > 0) {
                                validateAndSubmit(fileInput.files[0]);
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
                            if (dragDepth === 0) {
                                setDragActive(false);
                            }
                        });

                        dropzone.addEventListener('drop', (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            dragDepth = 0;
                            setDragActive(false);
                            if (isSubmitting) return;

                            const files = e.dataTransfer?.files;
                            if (!files || files.length === 0) return;

                            const file = files[0];
                            if (typeof DataTransfer !== 'undefined') {
                                const dt = new DataTransfer();
                                dt.items.add(file);
                                fileInput.files = dt.files;
                            }
                            validateAndSubmit(file);
                        });
                    })();
                </script>
                <?php endif; ?>

                <div class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900" role="note">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-8-4a1 1 0 100 2 1 1 0 000-2zm-1 4a1 1 0 000 2h.5v2a1 1 0 002 0v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                    <p>Jika pengajuan ditolak dosen pembimbing maupun hasil seminar ditolak penguji, ulangi seluruh proses dari awal: penuhi bimbingan tambahan (+1 kali setiap penolakan), unggah draft proposal terbaru, minta persetujuan pembimbing kembali, lalu daftar seminar proposal.</p>
                </div>
            </section>

            <aside class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="aksi-title">
                <div class="border-b border-slate-100 pb-4">
                    <h2 id="aksi-title" class="text-base font-bold text-slate-800">Pengajuan & Peserta</h2>
                    <p class="mt-1 text-sm text-slate-500">
                        <?= $isKelompok ? 'Unggah draft proposal dan ajukan persetujuan pembimbing dilakukan masing-masing. Saat mendaftar seminar, anggota yang telah disetujui dapat didaftarkan pada sesi bersama.' : 'Kirim notice pengajuan dan daftarkan seminar setelah terverifikasi.' ?>
                    </p>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="text-slate-500">Status proses</span>
                        <span class="font-bold text-slate-800">
                            <?= $sudahAdaJadwal ? 'Jadwal Ditentukan' : ($sudahDaftar ? 'Terdaftar' : (($siapDaftar || $adaYangSiapDaftar) ? 'Siap daftar' : ($statusPersetujuanDosen === 'menunggu' ? 'Menunggu pembimbing' : 'Tahap persiapan'))) ?>
                        </span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Progres alur pendaftaran" aria-valuemin="0" aria-valuemax="4" aria-valuenow="<?= $stepValue ?>">
                        <div class="h-full rounded-full bg-primary transition-all <?= $progressWidthClass ?>"></div>
                    </div>
                </div>

                <?php if (!$sudahDaftar && !$sudahAdaJadwal): ?>
                    <form action="<?= BASE_URL . $baseRoute ?>/ajukan" method="POST" class="space-y-2">
                        <?= Auth::csrfField() ?>
                        <?php if ($bisaAjukanSendiri): ?>
                            <button type="submit" <?= $isWindowOpen ? '' : 'disabled' ?> class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500">
                                Kirim Notice "Pengajuan Maju Seminar Proposal"
                            </button>
                        <?php elseif ($statusPersetujuanDosen === 'menunggu'): ?>
                            <button type="button" disabled class="inline-flex w-full cursor-not-allowed items-center justify-center rounded-lg bg-slate-200 px-4 py-3 text-sm font-semibold text-slate-500">
                                Menunggu Persetujuan Pembimbing
                            </button>
                        <?php elseif ($statusPersetujuanDosen !== 'disetujui'): ?>
                            <button type="button" disabled class="inline-flex w-full cursor-not-allowed items-center justify-center rounded-lg bg-slate-200 px-4 py-3 text-sm font-semibold text-slate-500">
                                Kirim Notice "Pengajuan Maju Seminar Proposal"
                            </button>
                            <p class="flex items-start gap-2 text-xs font-medium text-amber-800" role="status">
                                <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.72-1.36 3.486 0l6.518 11.59C19.02 16.04 18.045 18 16.518 18H3.482c-1.527 0-2.502-1.96-1.743-3.311l6.518-11.59zM11 14a1 1 0 11-2 0 1 1 0 012 0zm-1-2a1 1 0 01-1-1V8a1 1 0 112 0v3a1 1 0 01-1 1z" clip-rule="evenodd"/></svg>
                                <span>Pastikan bimbingan minimum Anda (<?= $minBimbingan ?>x) terpenuhi dan draft proposal terbaru Anda sudah diunggah sebelum mengirim pengajuan ke pembimbing.</span>
                            </p>
                        <?php endif; ?>
                    </form>
                <?php endif; ?>

                <!-- Checklist Peserta & Tombol Daftar Seminar -->
                <form action="<?= BASE_URL . $baseRoute ?>/daftar" method="POST" class="space-y-4 border-t border-slate-100 pt-4">
                    <?= Auth::csrfField() ?>
                    <fieldset class="space-y-3">
                        <legend class="text-sm font-semibold text-slate-800">
                            <?= $isKelompok ? 'Anggota kelompok yang maju' : 'Peserta seminar proposal' ?>
                        </legend>
                        <p class="text-xs leading-relaxed text-slate-500">
                            <?= $isKelompok ? 'Centang anggota yang berpartisipasi pada sesi ini. Checkbox aktif hanya jika seluruh komponen verifikasi anggota telah terpenuhi.' : 'Checkbox aktif setelah seluruh komponen persyaratan Anda diverifikasi sistem.' ?>
                        </p>

                        <?php foreach ($memberList as $anggota): ?>
                            <?php
                            $memberSiapDaftar = !empty($anggota['siap_daftar']);
                            $memberSudahDaftar = !empty($anggota['sudah_daftar']);
                            $checkboxEnabled = $memberSiapDaftar && $isWindowOpen;
                            ?>
                            <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 <?= $checkboxEnabled ? 'cursor-pointer hover:bg-slate-50' : 'cursor-not-allowed bg-slate-50' ?> focus-within:ring-2 focus-within:ring-primary/30">
                                <input
                                    type="checkbox"
                                    name="anggota_kelompok[]"
                                    value="<?= htmlspecialchars((string) $anggota['mahasiswa_id'], ENT_QUOTES, 'UTF-8') ?>"
                                    <?= ($memberSiapDaftar || $memberSudahDaftar) ? 'checked' : '' ?>
                                    <?= $checkboxEnabled ? '' : 'disabled' ?>
                                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary focus:ring-2 focus:ring-primary/30 disabled:cursor-not-allowed"
                                >
                                <span class="min-w-0 flex-1">
                                    <span class="block text-sm font-semibold text-slate-800">
                                        <?= htmlspecialchars((string) $anggota['nama'], ENT_QUOTES, 'UTF-8') ?>
                                    </span>
                                    <span class="mt-0.5 block text-xs text-slate-500">
                                        <?= htmlspecialchars((string) $anggota['nim'], ENT_QUOTES, 'UTF-8') ?> · Bimbingan <?= (int) $anggota['jumlah_bimbingan'] ?>/<?= (int) $anggota['min_bimbingan'] ?>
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
                                        Belum lengkap
                                    <?php endif; ?>
                                </span>
                            </label>
                        <?php endforeach; ?>

                        <p class="text-xs text-slate-500">Peserta siap daftar: <?= $anggotaSiap ?>/<?= count($memberList) ?> mahasiswa</p>
                    </fieldset>

                    <?php if ($sudahAdaJadwal): ?>
                        <div class="rounded-xl border border-purple-200 bg-purple-50 p-4 text-center">
                            <p class="text-xs font-bold text-purple-800">Seminar Telah Dijadwalkan</p>
                            <p class="mt-1 text-xs text-purple-700">Waktu dan dewan penguji telah ditetapkan oleh admin.</p>
                        </div>
                    <?php elseif (!$semuaSudahDaftar): ?>
                        <button type="submit" <?= ($adaYangSiapDaftar && $isWindowOpen) ? '' : 'disabled' ?> class="inline-flex w-full items-center justify-center rounded-lg px-4 py-3 text-sm font-semibold shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary/40 <?= ($adaYangSiapDaftar && $isWindowOpen) ? 'bg-primary text-white hover:bg-primaryhover' : 'cursor-not-allowed bg-slate-200 text-slate-500' ?>">
                            Daftar Seminar Proposal
                        </button>
                    <?php else: ?>
                        <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-center text-xs font-semibold text-emerald-700">
                            Seluruh peserta telah terdaftar untuk seminar proposal.
                        </div>
                    <?php endif; ?>
                </form>

                <?php if ($isKelompok): ?>
                    <p class="border-t border-slate-100 pt-4 text-xs leading-relaxed text-slate-500">Cukup satu orang di kelompok yang melakukan pendaftaran. Anggota yang tidak berpartisipasi di sesi ini dapat dihapus centangnya (atau dibiarkan tidak tercentang jika belum memenuhi syarat).</p>
                <?php endif; ?>
            </aside>
        </div>
    <?php endif; ?>
</div>


<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

