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

    <?php if (!empty($success)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 shadow-sm" role="status">
            <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            <span><?= htmlspecialchars((string) $success) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
            <span><?= htmlspecialchars((string) $error) ?></span>
        </div>
    <?php endif; ?>

    <!-- Banner Peringatan jika Ada Log Belum Diterima -->
    <?php if ($hasUnaccepted): ?>
        <?php if ($unacceptedStatus === 'ditolak'): ?>
            <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-red-800 shadow-sm" role="alert">
                <svg class="h-5 w-5 shrink-0 text-red-500 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                </svg>
                <div class="text-sm">
                    <p class="font-semibold">Log bimbingan ke-<?= htmlspecialchars((string) ($unacceptedBimbingan['tahapan'] ?? '')) ?> ditolak oleh dosen pembimbing.</p>
                    <p class="mt-0.5 text-red-700">Anda belum dapat menambah bimbingan baru. Silakan periksa catatan dosen dan lakukan perbaikan (edit) pada bimbingan tersebut.</p>
                </div>
            </div>
        <?php else: ?>
            <div class="flex items-start gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-amber-800 shadow-sm" role="alert">
                <svg class="h-5 w-5 shrink-0 text-amber-500 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                <div class="text-sm">
                    <p class="font-semibold">Log bimbingan sebelumnya masih menunggu persetujuan (Menunggu).</p>
                    <p class="mt-0.5 text-amber-700">Anda baru dapat menambahkan log bimbingan berikutnya setelah dosen pembimbing menyetujui (ACC) log bimbingan sebelumnya.</p>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>

    <!-- Full-Width Card: Riwayat Bimbingan (Table / List) -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="history-title">
        <!-- Card Header: Title, Progress & Action Button -->
        <div class="flex flex-col gap-4 border-b border-slate-100 p-6 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-3">
                    <h2 id="history-title" class="text-lg font-bold text-slate-800">Daftar Log Bimbingan</h2>
                    <span id="history-count" class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-slate-600"><?= count($riwayat) ?> log</span>
                </div>
                <p class="mt-1 text-sm text-slate-500">Log berstatus Diterima dihitung ke target minimum (<?= $acceptedCount ?>/<?= $minimumBimbingan ?> sesi).</p>
            </div>

            <!-- Tombol Tambah Log Bimbingan -->
            <div>
                <?php if ($hasUnaccepted): ?>
                    <button type="button" disabled
                            title="<?= $unacceptedStatus === 'ditolak' ? 'Bimbingan sebelumnya ditolak, silakan edit bimbingan tersebut terlebih dahulu' : 'Bimbingan sebelumnya masih berstatus Menunggu' ?>"
                            class="inline-flex cursor-not-allowed items-center gap-2 rounded-lg bg-slate-200 px-5 py-2.5 text-sm font-semibold text-slate-500 shadow-sm opacity-80">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span>Tambah Log Bimbingan</span>
                    </button>
                <?php else: ?>
                    <a href="<?= BASE_URL . $baseRoute ?>/create"
                       id="btn-tambah-log"
                       class="inline-flex items-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <span>Tambah Log Bimbingan</span>
                    </a>
                <?php endif; ?>
            </div>
        </div>

        <!-- Progress Tracker Bar -->
        <div class="border-b border-slate-100 bg-slate-50/50 px-6 py-4">
            <div class="flex items-center justify-between gap-3 text-xs">
                <span class="font-medium text-slate-600">Progress Validasi Dosen (Target <?= $minimumBimbingan ?> Bimbingan)</span>
                <span class="font-bold text-emerald-700"><?= $acceptedCount ?> / <?= $minimumBimbingan ?> Selesai (<?= $progress ?>%)</span>
            </div>
            <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-200">
                <div class="h-full rounded-full bg-emerald-500 transition-all duration-300" style="width: <?= $progress ?>%"></div>
            </div>
        </div>

        <!-- Tabel Riwayat Bimbingan Full Width -->
        <div class="overflow-x-auto">
            <?php if (empty($riwayat)): ?>
                <div class="px-6 py-16 text-center">
                    <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-slate-100 text-slate-400">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                        </svg>
                    </div>
                    <h3 class="mt-3 text-sm font-semibold text-slate-800">Belum ada riwayat bimbingan</h3>
                    <p class="mt-1 text-sm text-slate-500">Klik tombol "Tambah Log Bimbingan" di atas untuk mencatat sesi bimbingan pertama Anda.</p>
                </div>
            <?php else: ?>
                <table class="w-full text-left text-sm text-slate-600">
                    <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-6 py-3.5">Ke-</th>
                            <th scope="col" class="px-6 py-3.5">Waktu Pelaksanaan</th>
                            <th scope="col" class="px-6 py-3.5">Topik Pembahasan</th>
                            <th scope="col" class="px-6 py-3.5">Catatan Dosen</th>
                            <th scope="col" class="px-6 py-3.5 text-center">Status</th>
                            <th scope="col" class="px-6 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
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
                            $canModify = ($status !== 'diterima');
                            ?>
                            <tr class="transition hover:bg-slate-50/75">
                                <td class="whitespace-nowrap px-6 py-4 font-bold text-slate-800">
                                    Bimbingan #<?= htmlspecialchars((string) ($item['tahapan'] ?? '-')) ?>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4">
                                    <div class="font-medium text-slate-800"><?= htmlspecialchars($formatTanggal($item['tanggal_bimbingan'] ?? null)) ?></div>
                                    <?php if ($dosenItem !== ''): ?>
                                        <div class="mt-0.5 text-xs text-slate-400">Pembimbing: <?= htmlspecialchars($dosenItem) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="max-w-md line-clamp-2 leading-relaxed text-slate-700" title="<?= htmlspecialchars((string) ($item['topik_bimbingan'] ?? '')) ?>">
                                        <?= htmlspecialchars((string) ($item['topik_bimbingan'] ?? '-')) ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <?php if ($catatan !== ''): ?>
                                        <div class="max-w-xs line-clamp-2 text-xs italic text-slate-600" title="<?= htmlspecialchars($catatan) ?>">
                                            "<?= htmlspecialchars($catatan) ?>"
                                        </div>
                                    <?php else: ?>
                                        <span class="text-xs text-slate-400 italic">Belum ada catatan</span>
                                    <?php endif; ?>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-center">
                                    <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusBadge($status) ?>">
                                        <?= htmlspecialchars($statusLabels[$status] ?? ucfirst($status)) ?>
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right">
                                    <div class="inline-flex items-center gap-1.5">
                                        <!-- Detail Button -->
                                        <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($itemId) ?>"
                                           title="Lihat Detail"
                                           class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/20">
                                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
                                                <circle cx="12" cy="12" r="3"></circle>
                                            </svg>
                                            <span>Detail</span>
                                        </a>

                                        <!-- Edit & Delete (Hanya jika belum Diterima) -->
                                        <?php if ($canModify && $itemId !== ''): ?>
                                            <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($itemId) . '/edit' ?>"
                                               title="Edit Log"
                                               class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/20">
                                                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                                                </svg>
                                                <span>Edit</span>
                                            </a>
                                            <?php if ($status === 'pending'): ?>
                                                <form method="POST" action="<?= BASE_URL . $baseRoute . '/' . rawurlencode($itemId) . '/delete' ?>" data-confirm="Apakah Anda yakin ingin menghapus log bimbingan ini?" class="inline">
                                                    <?= Auth::csrfField() ?>
                                                    <button type="submit"
                                                            title="Hapus Log"
                                                            class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">
                                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                            <polyline points="3 6 5 6 21 6"></polyline>
                                                            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                                        </svg>
                                                        <span>Hapus</span>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
