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

$anggotaSiap = 0;
$adaYangBisaDiupload = false;
$adaYangBisaDiajukan = false;
$adaYangMenungguDosen = false;
$adaYangDisetujui = false;
$adaYangSiapDaftar = false;
$semuaSudahDaftar = count($memberList) > 0;

foreach ($memberList as $anggota) {
    if (!empty($anggota['siap_daftar'])) {
        $anggotaSiap++;
        $adaYangSiapDaftar = true;
    }
    if (empty($anggota['sudah_daftar'])) {
        $semuaSudahDaftar = false;
        $adaYangBisaDiupload = true;

        $appr = (string) ($anggota['status_persetujuan_dosen'] ?? 'belum_diajukan');
        if ($appr === 'menunggu') {
            $adaYangMenungguDosen = true;
        }
        if ($appr === 'disetujui') {
            $adaYangDisetujui = true;
        }

        $bisaAjukanAnggota = in_array($appr, ['belum_diajukan', 'ditolak'], true)
            && !empty($anggota['bimbingan_cukup'])
            && (empty($anggota['pernah_ditolak']) || !empty($anggota['draft_terbaru']));
        if ($bisaAjukanAnggota) {
            $adaYangBisaDiajukan = true;
        }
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
if ($sudahDaftar || $siapDaftar || $adaYangSiapDaftar) {
    $stepValue = 4;
    $progressWidthClass = 'w-full';
} elseif ($statusPersetujuanDosen === 'menunggu' || $statusPersetujuanDosen === 'disetujui') {
    $stepValue = 3;
    $progressWidthClass = 'w-3/4';
} elseif ($draftTersedia && (!$pernahDitolak || $draftTerbaru)) {
    $stepValue = 2;
    $progressWidthClass = 'w-1/2';
}

$headerBadgeText = 'Persiapan pendaftaran';
$headerBadgeClass = 'border-amber-200 bg-amber-50 text-amber-800';
if ($sudahDaftar) {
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
            <p class="mt-2 text-sm text-slate-500">Anda belum memiliki pengajuan tugas akhir aktif. Silakan ajukan judul tugas akhir terlebih dahulu sebelum mendaftar seminar proposal.</p>
        </section>
    <?php else: ?>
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
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= ($draftTersedia && (!$pernahDitolak || $draftTerbaru)) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?> text-sm font-bold" aria-hidden="true">2</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-800">Unggah draft proposal</p>
                            <?php if ($draftTersedia && (!$pernahDitolak || $draftTerbaru)): ?>
                                <p class="mt-1 text-xs text-emerald-700">Draft proposal sudah diunggah ke penyimpanan cloud.</p>
                            <?php elseif ($pernahDitolak && $draftTersedia && !$draftTerbaru): ?>
                                <p class="mt-1 text-xs font-medium text-amber-800">Draft lama tersedia, namun Anda wajib mengunggah draft proposal terbaru setelah penolakan.</p>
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
                                    Menunggu keputusan dosen pembimbing. Notice "Pengajuan Mau Seminar Proposal" sudah dikirim.
                                <?php elseif ($statusPersetujuanDosen === 'disetujui'): ?>
                                    Pengajuan maju seminar telah disetujui pembimbing.
                                <?php elseif ($statusPersetujuanDosen === 'ditolak'): ?>
                                    Pengajuan perlu perbaikan. Diskusikan tindak lanjut dengan pembimbing, perbarui syarat, lalu ajukan kembali.
                                <?php else: ?>
                                    Tekan tombol pengajuan di panel kanan untuk mengirim notice "Pengajuan Mau Seminar Proposal" ke pembimbing.
                                <?php endif; ?>
                            </p>
                        </div>
                    </li>

                    <!-- Step 4 -->
                    <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                        <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= ($sudahDaftar || $siapDaftar || $adaYangSiapDaftar) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?> text-sm font-bold" aria-hidden="true">4</span>
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-800">Pendaftaran seminar proposal</p>
                            <p class="mt-1 text-xs <?= ($sudahDaftar || $siapDaftar || $adaYangSiapDaftar) ? 'text-emerald-700' : 'text-slate-500' ?>">
                                <?php if ($sudahDaftar): ?>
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

                <?php if (!in_array($statusPersetujuanDosen, ['menunggu', 'disetujui'], true) && !$sudahDaftar): ?>
                <!-- Form Upload Draft Proposal ke S3 -->
                <form action="<?= BASE_URL . $baseRoute ?>/upload-draft" method="POST" enctype="multipart/form-data" class="space-y-3 border-t border-slate-100 pt-5">
                    <?= Auth::csrfField() ?>
                    <label for="draft-proposal" class="block text-sm font-semibold text-slate-800">Unggah Draft Proposal (PDF)</label>
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                        <input id="draft-proposal" name="draft_proposal" type="file" accept=".pdf,application/pdf" <?= ($isWindowOpen && $adaYangBisaDiupload) ? '' : 'disabled' ?> class="hidden">
                        <button id="upload-draft-button" type="button" <?= ($isWindowOpen && $adaYangBisaDiupload) ? '' : 'disabled' ?> class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30 disabled:cursor-not-allowed disabled:bg-slate-100 disabled:text-slate-400">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                            Upload Draft Proposal
                        </button>
                    </div>
                    <p class="text-xs text-slate-500">Gunakan draft proposal terbaru dalam format PDF (maksimal 10 MB).</p>
                </form>
                <script>
                    (() => {
                        const form = document.querySelector('form[action$="/upload-draft"]');
                        const fileInput = document.getElementById('draft-proposal');
                        const uploadButton = document.getElementById('upload-draft-button');

                        if (!form || !fileInput || !uploadButton) return;

                        uploadButton.addEventListener('click', () => fileInput.click());
                        fileInput.addEventListener('change', () => {
                            if (fileInput.files && fileInput.files.length > 0) form.requestSubmit();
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
                        <?= $isKelompok ? 'Satu anggota kelompok dapat mengajukan dan mendaftar untuk sesi bersama.' : 'Kirim notice pengajuan dan daftarkan seminar setelah terverifikasi.' ?>
                    </p>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center justify-between gap-3 text-sm">
                        <span class="text-slate-500">Status proses</span>
                        <span class="font-bold text-slate-800">
                            <?= $sudahDaftar ? 'Terdaftar' : (($siapDaftar || $adaYangSiapDaftar) ? 'Siap daftar' : ($statusPersetujuanDosen === 'menunggu' ? 'Menunggu pembimbing' : 'Tahap persiapan')) ?>
                        </span>
                    </div>
                    <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Progres alur pendaftaran" aria-valuemin="0" aria-valuemax="4" aria-valuenow="<?= $stepValue ?>">
                        <div class="h-full rounded-full bg-primary transition-all <?= $progressWidthClass ?>"></div>
                    </div>
                </div>

                <?php if (!$semuaSudahDaftar): ?>
                    <form action="<?= BASE_URL . $baseRoute ?>/ajukan" method="POST" class="space-y-2">
                        <?= Auth::csrfField() ?>
                        <?php if ($adaYangBisaDiajukan): ?>
                            <button type="submit" <?= $isWindowOpen ? '' : 'disabled' ?> class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-primary px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500">
                                Kirim Notice "Pengajuan Mau Seminar Proposal"
                            </button>
                        <?php elseif ($adaYangMenungguDosen && !$adaYangDisetujui): ?>
                            <button type="button" disabled class="inline-flex w-full cursor-not-allowed items-center justify-center rounded-lg bg-slate-200 px-4 py-3 text-sm font-semibold text-slate-500">
                                Menunggu Persetujuan Pembimbing
                            </button>
                        <?php elseif (!$adaYangDisetujui): ?>
                            <button type="button" disabled class="inline-flex w-full cursor-not-allowed items-center justify-center rounded-lg bg-slate-200 px-4 py-3 text-sm font-semibold text-slate-500">
                                Kirim Notice "Pengajuan Mau Seminar Proposal"
                            </button>
                            <p class="flex items-start gap-2 text-xs font-medium text-amber-800" role="status">
                                <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.72-1.36 3.486 0l6.518 11.59C19.02 16.04 18.045 18 16.518 18H3.482c-1.527 0-2.502-1.96-1.743-3.311l6.518-11.59zM11 14a1 1 0 11-2 0 1 1 0 012 0zm-1-2a1 1 0 01-1-1V8a1 1 0 112 0v3a1 1 0 01-1 1z" clip-rule="evenodd"/></svg>
                                <span>Pastikan bimbingan minimum (<?= $minBimbingan ?>x) terpenuhi<?= $pernahDitolak ? ' dan draft terbaru sudah diunggah' : '' ?> sebelum mengirim pengajuan ke pembimbing.</span>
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

                    <?php if (!$semuaSudahDaftar): ?>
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

