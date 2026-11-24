<?php
$page = 'bimbingan-skripsi';
$tipeBimbingan = 'skripsi';
$jenisLabel = 'Skripsi';
$minimumBimbingan = max(1, (int) ($minimumBimbingan ?? 10));
$title = 'Log Bimbingan Skripsi - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/mahasiswa/skripsi/bimbingan'), '/');
require_once __DIR__ . '/../../layout/header.php';

$taskData = is_array($tugasAkhir ?? null) ? $tugasAkhir : [];
$userData = Auth::user() ?? [];
$riwayat = is_array($bimbinganList ?? null) ? $bimbinganList : [];
$old = is_array($old ?? null) ? $old : [];
$errors = is_array($errors ?? null) ? $errors : [];

$studentName = trim((string) ($userData['nama_lengkap'] ?? ''));
$studentNim = (string) ($userData['nim'] ?? '');
$topicTitle = (string) ($taskData['judul'] ?? $taskData['judul_topik'] ?? $taskData['topik_judul'] ?? 'Topik belum tersedia');
$topicSubtitle = (string) ($taskData['sub_judul'] ?? $taskData['subjudul'] ?? '');
$tahunAkademik = trim(
    (string) ($taskData['tahun_akademik_tahun'] ?? '')
    . (!empty($taskData['tahun_akademik_semester']) ? ' / ' . ucfirst((string) $taskData['tahun_akademik_semester']) : '')
);

$dosenNama = trim(
    (!empty($taskData['gelar_depan']) ? $taskData['gelar_depan'] . ' ' : '')
    . ($taskData['dosen_nama'] ?? '')
    . (!empty($taskData['gelar_belakang']) ? ', ' . $taskData['gelar_belakang'] : '')
);

$formatTanggal = static function (?string $value): string {
    if (empty($value)) return '-';
    $ts = strtotime($value);
    return $ts ? date('d M Y, H:i', $ts) . ' WIB' : '-';
};

$statusLabels = [
    'pending'    => 'Menunggu',
    'diterima'   => 'Diterima',
    'ditolak'    => 'Ditolak',
    'dibatalkan' => 'Dibatalkan',
];
$statusBadge = static function (string $status): string {
    return match (strtolower($status)) {
        'diterima'   => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
        'ditolak'    => 'bg-red-50 text-red-700 ring-red-600/20',
        'dibatalkan' => 'bg-slate-100 text-slate-500 ring-slate-500/20',
        default      => 'bg-amber-50 text-amber-700 ring-amber-600/20',
    };
};

$acceptedCount = 0;
foreach ($riwayat as $row) {
    if (strtolower((string) ($row['status'] ?? '')) === 'diterima') {
        $acceptedCount++;
    }
}
$progress = $minimumBimbingan > 0 ? min(100, (int) round(($acceptedCount / $minimumBimbingan) * 100)) : 0;

// Cek apakah ada log bimbingan yang belum diterima (pending atau ditolak)
$unacceptedBimbingan = null;
foreach ($riwayat as $row) {
    if (strtolower((string) ($row['status'] ?? '')) !== 'diterima') {
        $unacceptedBimbingan = $row;
        break;
    }
}
$hasUnaccepted = ($unacceptedBimbingan !== null);
$unacceptedStatus = $hasUnaccepted ? strtolower((string) ($unacceptedBimbingan['status'] ?? '')) : null;

$oldTanggal = (string) ($old['tanggal_bimbingan'] ?? '');
$tanggalValue = $oldTanggal !== '' ? date('Y-m-d\TH:i', strtotime($oldTanggal)) : date('Y-m-d\TH:i');
$oldTopik = (string) ($old['topik_bimbingan'] ?? '');
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col justify-between gap-5 md:flex-row md:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-primary">Bimbingan Tugas Akhir · <?= htmlspecialchars($jenisLabel) ?></p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-800">Log Bimbingan <?= htmlspecialchars($jenisLabel) ?></h1>
                <p class="mt-1.5 text-sm text-slate-500">Catat waktu dan topik pembahasan setiap sesi bimbingan.</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 md:min-w-72">
                <?php if ($studentName !== '' || $studentNim !== ''): ?>
                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mahasiswa</p>
                    <p class="mt-1 text-sm font-bold text-slate-800"><?= htmlspecialchars($studentName) ?><?= $studentNim !== '' ? ' · ' . htmlspecialchars($studentNim) : '' ?></p>
                <?php endif; ?>
                <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Topik</p>
                <p class="mt-1 text-sm font-medium text-slate-700"><?= htmlspecialchars($topicTitle) ?></p>
                <?php if ($topicSubtitle !== ''): ?><p class="mt-0.5 text-xs text-slate-500"><?= htmlspecialchars($topicSubtitle) ?></p><?php endif; ?>
                <?php if ($dosenNama !== ''): ?>
                    <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Dosen Pembimbing</p>
                    <p class="mt-1 text-sm font-medium text-slate-700"><?= htmlspecialchars($dosenNama) ?></p>
                <?php endif; ?>
                <?php if ($tahunAkademik !== ''): ?>
                    <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Tahun Akademik</p>
                    <p class="mt-1 text-sm font-medium text-slate-700"><?= htmlspecialchars($tahunAkademik) ?></p>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="form-title">
            <div class="border-b border-slate-100 px-6 py-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Pertemuan</p>
                <h2 id="form-title" class="mt-1 text-lg font-bold text-slate-800">Tambah Log Bimbingan</h2>
                <p class="mt-1 text-sm text-slate-500">Isi detail sesi bimbingan yang sudah dilakukan.</p>
            </div>

            <div class="space-y-3 border-b border-slate-100 px-6 py-4 empty:hidden">
                <?php if ($hasUnaccepted): ?>
                    <?php if ($unacceptedStatus === 'ditolak'): ?>
                        <div class="flex items-start gap-3 rounded-lg border border-red-200 bg-red-50 p-3 text-sm text-red-800" role="alert">
                            <svg class="h-5 w-5 shrink-0 text-red-500 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                            </svg>
                            <div>
                                <p class="font-semibold">Log bimbingan ke-<?= htmlspecialchars((string) ($unacceptedBimbingan['tahapan'] ?? '')) ?> ditolak oleh dosen pembimbing.</p>
                                <p class="mt-0.5 text-xs text-red-700">Anda belum dapat menambah bimbingan baru. Silakan periksa catatan dosen dan lakukan perbaikan (edit) pada bimbingan tersebut di daftar riwayat.</p>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="flex items-start gap-3 rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800" role="alert">
                            <svg class="h-5 w-5 shrink-0 text-amber-500 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                            </svg>
                            <div>
                                <p class="font-semibold">Log bimbingan sebelumnya masih menunggu persetujuan (Menunggu).</p>
                                <p class="mt-0.5 text-xs text-amber-700">Anda baru dapat menambahkan log bimbingan berikutnya setelah dosen pembimbing menyetujui (ACC) log bimbingan sebelumnya.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if (!empty($success)): ?>
                    <div class="flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-medium text-emerald-800" role="status">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        <span><?= htmlspecialchars((string) $success) ?></span>
                    </div>
                <?php endif; ?>
                <?php if (!empty($error)): ?>
                    <div class="flex items-center gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm font-medium text-red-800" role="alert">
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                        <span><?= htmlspecialchars((string) $error) ?></span>
                    </div>
                <?php endif; ?>
                <?php if (!empty($errors)): ?>
                    <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">
                        <p class="font-semibold">Periksa kembali data Anda:</p>
                        <ul class="mt-1 list-inside list-disc space-y-0.5">
                            <?php foreach ($errors as $msg): ?><li><?= htmlspecialchars((string) $msg) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <form id="bimbingan-form" method="POST" action="<?= BASE_URL . $baseRoute ?>/store" class="space-y-5 p-6">
                <?= Auth::csrfField() ?>

                <div>
                    <label for="tanggal_bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Tanggal &amp; Waktu Bimbingan <span class="text-red-500">*</span></label>
                    <input id="tanggal_bimbingan" name="tanggal_bimbingan" type="datetime-local" required value="<?= htmlspecialchars($tanggalValue) ?>" <?= $hasUnaccepted ? 'disabled' : '' ?>
                           class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:bg-slate-100 disabled:cursor-not-allowed">
                    <p class="mt-1.5 text-xs text-slate-400">Waktu pelaksanaan pertemuan bimbingan dengan dosen pembimbing.</p>
                </div>

                <div>
                    <label for="topik_bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Topik Bimbingan <span class="text-red-500">*</span></label>
                    <textarea id="topik_bimbingan" name="topik_bimbingan" rows="4" required maxlength="255" <?= $hasUnaccepted ? 'disabled' : '' ?>
                              placeholder="Tuliskan pokok bahasan atau materi yang dibahas dalam bimbingan ini..."
                              class="block w-full resize-y rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:bg-slate-100 disabled:cursor-not-allowed"><?= htmlspecialchars($oldTopik) ?></textarea>
                    <p class="mt-1.5 text-xs text-slate-400">Ringkasan pokok bahasan bimbingan (maksimal 255 karakter).</p>
                </div>

                <div class="flex justify-end border-t border-slate-100 pt-5">
                    <?php if ($hasUnaccepted): ?>
                        <button id="submit-log" type="button" disabled
                                title="<?= $unacceptedStatus === 'ditolak' ? 'Bimbingan sebelumnya ditolak, silakan edit bimbingan tersebut di daftar riwayat' : 'Bimbingan sebelumnya masih berstatus Menunggu' ?>"
                                class="inline-flex cursor-not-allowed items-center justify-center gap-2 rounded-lg bg-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-500 shadow-sm opacity-80">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            <span>Tambah Log (Bimbingan Sebelumnya Harus Diterima)</span>
                        </button>
                    <?php else: ?>
                        <button id="submit-log" type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                                <polyline points="17 21 17 13 7 13 7 21"></polyline>
                                <polyline points="7 3 7 8 15 8"></polyline>
                            </svg>
                            <span>Tambah Log</span>
                        </button>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="history-title">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-5">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Riwayat</p>
                    <h2 id="history-title" class="mt-1 text-lg font-bold text-slate-800">Riwayat Bimbingan</h2>
                </div>
                <span id="history-count" class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600"><?= count($riwayat) ?> log</span>
            </div>
            <div class="border-b border-slate-100 p-5 sm:px-6">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-semibold text-slate-700">Progress bimbingan diterima · Minimal bimbingan: <?= $minimumBimbingan ?> kali</p>
                    <p class="text-sm font-bold text-emerald-700"><span id="accepted-count"><?= $acceptedCount ?></span> / <span id="minimum-count"><?= $minimumBimbingan ?></span></p>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100"><div id="accepted-progress" class="h-full rounded-full bg-emerald-500 transition-all" style="width: <?= $progress ?>%"></div></div>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">Yang dihitung hanya log berstatus Diterima. Jika sidang skripsi tidak lulus, target berikutnya dapat bertambah 1 log; pemberitahuan log yang tidak diterima disampaikan di luar sistem.</p>
            </div>
            <div id="history-list" class="space-y-4 p-5 sm:p-6">
                <?php if (empty($riwayat)): ?>
                    <div id="history-empty" class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-12 text-center">
                        <h3 class="text-sm font-semibold text-slate-700">Belum ada riwayat bimbingan</h3>
                        <p class="mt-1.5 text-sm text-slate-500">Log yang ditambahkan akan muncul di sini.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($riwayat as $item): ?>
                        <?php
                        $status = strtolower((string) ($item['status'] ?? 'pending'));
                        $itemId = (string) ($item['id'] ?? '');
                        $catatan = trim((string) ($item['catatan'] ?? ''));
                        $dosenItem = trim(
                            (!empty($item['gelar_depan']) ? $item['gelar_depan'] . ' ' : '')
                            . ($item['dosen_nama'] ?? '')
                            . (!empty($item['gelar_belakang']) ? ', ' . $item['gelar_belakang'] : '')
                        );
                        ?>
                        <article class="rounded-xl border border-slate-200 bg-white p-5 shadow-sm">
                            <div class="flex flex-wrap items-start justify-between gap-3">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Bimbingan Ke-<?= htmlspecialchars((string) ($item['tahapan'] ?? '-')) ?></p>
                                    <time class="mt-1 block text-sm font-bold text-slate-800"><?= htmlspecialchars($formatTanggal($item['tanggal_bimbingan'] ?? null)) ?></time>
                                    <?php if ($dosenItem !== ''): ?>
                                        <p class="mt-1 text-xs text-slate-500">Dosen: <?= htmlspecialchars($dosenItem) ?></p>
                                    <?php endif; ?>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusBadge($status) ?>"><?= htmlspecialchars($statusLabels[$status] ?? ucfirst($status)) ?></span>
                                    <?php if ($status !== 'diterima' && $itemId !== ''): ?>
                                        <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($itemId) . '/edit' ?>"
                                           class="inline-flex items-center rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/20">
                                            Edit
                                        </a>
                                        <?php if ($status === 'pending'): ?>
                                            <form method="POST" action="<?= BASE_URL . $baseRoute . '/' . rawurlencode($itemId) . '/delete' ?>" onsubmit="return confirm('Hapus log bimbingan ini?');" class="inline">
                                                <?= Auth::csrfField() ?>
                                                <button type="submit" class="inline-flex items-center rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200" aria-label="Hapus log bimbingan">
                                                    Hapus
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="mt-4 space-y-3">
                                <div class="rounded-lg bg-slate-50 p-3">
                                    <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Topik</p>
                                    <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700"><?= htmlspecialchars((string) ($item['topik_bimbingan'] ?? '-')) ?></p>
                                </div>
                                <?php if ($catatan !== ''): ?>
                                    <div class="rounded-lg border border-slate-200 p-3">
                                        <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan Dosen</p>
                                        <p class="mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700"><?= htmlspecialchars($catatan) ?></p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
