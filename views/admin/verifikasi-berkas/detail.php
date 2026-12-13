<?php
$page = 'verifikasi-berkas';
$mahasiswa = is_array($mahasiswa ?? null) ? $mahasiswa : [];
$id = (string) ($mahasiswa['id'] ?? '');
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/verifikasi'), '/');
$title = 'Verifikasi Sertifikat - ' . htmlspecialchars((string) ($mahasiswa['nama_lengkap'] ?? '-'), ENT_QUOTES, 'UTF-8');
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$formatDate = static function (?string $value): string {
    if ($value === null || trim($value) === '') {
        return '-';
    }
    $ts = strtotime($value);
    return $ts ? date('d M Y, H:i', $ts) . ' WIB' : '-';
};

$certList = is_array($mahasiswa['sertifikat_list'] ?? null) ? $mahasiswa['sertifikat_list'] : [];
$certSummary = is_array($mahasiswa['sertifikat_summary'] ?? null) ? $mahasiswa['sertifikat_summary'] : [];
$statusLabel = (string) ($certSummary['status_label'] ?? 'Menunggu Validasi');
$statusBadge = (string) ($certSummary['status_badge_class'] ?? 'border-amber-200 bg-amber-50 text-amber-800');
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <!-- Navigasi & Aksi -->
    <header class="flex flex-col gap-4 pb-2 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Kembali ke Daftar Verifikasi</span>
        </a>

        <div class="flex flex-wrap items-center gap-3">
            <a href="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/edit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                <span>Edit Sertifikat</span>
            </a>

            <?php if (!empty($certList)): ?>
                <form action="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/delete" method="POST" class="inline" data-confirm="Apakah Anda yakin ingin menghapus data verifikasi berkas mahasiswa ini? Tindakan ini tidak dapat dibatalkan.">
                    <?= Auth::csrfField() ?>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl border border-red-300 bg-white px-4 py-2.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                        <span>Hapus Semua Sertifikat</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <!-- Flash Notifications -->
    <?php if (!empty($success)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span><?= $escape($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
            </svg>
            <span><?= $escape($error) ?></span>
        </div>
    <?php endif; ?>

    <!-- Identitas Mahasiswa -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Identitas Mahasiswa</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800"><?= $escape($mahasiswa['nama_lengkap'] ?? '-') ?></h1>
                <p class="mt-1 text-sm text-slate-500">
                    NIM <?= $escape($mahasiswa['nim'] ?? '-') ?>
                    · <?= $escape($mahasiswa['nama_prodi'] ?? '-') ?>
                    · <?= $escape($mahasiswa['email'] ?? '-') ?>
                </p>
            </div>
            <span class="inline-flex shrink-0 self-start rounded-full border px-3 py-1.5 text-xs font-semibold <?= $statusBadge ?>">
                <?= $escape($statusLabel) ?>
            </span>
        </div>
    </section>

    <!-- Verifikasi Sertifikat Mahasiswa -->
    <section class="rounded-2xl border-2 border-primary/20 bg-white p-6 shadow-sm">
        <div class="mb-5 flex flex-col gap-2 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <div class="flex items-center gap-2">
                    <svg class="h-5 w-5 text-primary" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><path d="m9 15 2 2 4-4"></path></svg>
                    <h2 class="text-base font-bold text-slate-800">Verifikasi Sertifikat Mahasiswa</h2>
                </div>
                <p class="mt-1 text-xs text-slate-500">Periksa keabsahan berkas sertifikat yang diunggah mahasiswa. Klik Terima untuk memvalidasi atau Tolak jika tidak sesuai.</p>
            </div>
            <div class="text-xs">
                <span class="font-bold text-slate-700"><?= count($certList) ?></span> Berkas Terunggah
                <?php if (!empty($certSummary['valid_count'])): ?>
                    · <span class="font-bold text-emerald-700"><?= (int) $certSummary['valid_count'] ?> Valid</span>
                <?php endif; ?>
                <?php if (!empty($certSummary['pending_count'])): ?>
                    · <span class="font-bold text-amber-700"><?= (int) $certSummary['pending_count'] ?> Menunggu</span>
                <?php endif; ?>
                <?php if (!empty($certSummary['rejected_count'])): ?>
                    · <span class="font-bold text-red-700"><?= (int) $certSummary['rejected_count'] ?> Ditolak</span>
                <?php endif; ?>
            </div>
        </div>

        <?php if (empty($certList)): ?>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-8 text-center">
                <p class="text-sm font-bold text-slate-700">Mahasiswa Belum Mengunggah Sertifikat</p>
                <p class="mt-1 text-xs text-slate-500">Tambahkan sertifikat melalui tombol "Edit Sertifikat" di atas jika diperlukan.</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($certList as $index => $cert): ?>
                    <?php
                    $certKey = (string) ($cert['key'] ?? '');
                    $certStatus = (string) ($cert['status'] ?? 'menunggu');
                    $certBadge = match ($certStatus) {
                        'valid'       => 'border-emerald-200 bg-emerald-50 text-emerald-800',
                        'tidak_valid' => 'border-red-200 bg-red-50 text-red-800',
                        default       => 'border-amber-200 bg-amber-50 text-amber-800',
                    };
                    $certStatusText = match ($certStatus) {
                        'valid'       => 'Valid (Diterima)',
                        'tidak_valid' => 'Tidak Valid (Ditolak)',
                        default       => 'Menunggu Validasi Admin',
                    };
                    ?>
                    <div class="space-y-4 rounded-xl border border-slate-200 bg-slate-50/60 p-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-slate-200 text-xs font-bold text-slate-700">#<?= $index + 1 ?></span>
                                    <h3 class="truncate text-sm font-bold text-slate-800" title="<?= $escape($cert['name'] ?? 'Sertifikat') ?>">
                                        <?= $escape($cert['name'] ?? 'Sertifikat') ?>
                                    </h3>
                                </div>
                                <div class="mt-2 flex flex-wrap gap-4 text-xs text-slate-500">
                                    <?php if (!empty($cert['size'])): ?>
                                        <span>Ukuran: <?= round(((int) $cert['size']) / 1024, 1) ?> KB</span>
                                    <?php endif; ?>
                                    <span>Diunggah: <?= $formatDate($cert['uploaded_at'] ?? null) ?></span>
                                    <?php if (!empty($cert['verified_at'])): ?>
                                        <span>Diverifikasi: <?= $formatDate($cert['verified_at']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 self-start">
                                <span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-bold <?= $certBadge ?>">
                                    <?= $certStatusText ?>
                                </span>
                                <?php if (!empty($cert['url'])): ?>
                                    <button type="button" data-open-file-modal data-file-url="<?= $escape($cert['url']) ?>" data-file-name="<?= $escape($cert['name'] ?? 'Sertifikat') ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-primary shadow-xs transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30">
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        <span>Buka File</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Aksi Verifikasi Terima / Tolak (hanya tampil jika masih Menunggu Validasi) -->
                        <?php if ($certStatus === 'menunggu'): ?>
                            <form action="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/verifikasi-sertifikat" method="POST" class="flex flex-wrap items-center justify-end gap-2.5 border-t border-slate-200/80 pt-4">
                                <?= Auth::csrfField() ?>
                                <input type="hidden" name="cert_key" value="<?= $escape($certKey) ?>">

                                <button type="submit" name="status" value="tidak_valid" class="inline-flex items-center justify-center gap-1.5 rounded-lg border border-red-300 bg-white px-4 py-2 text-xs font-bold text-red-700 shadow-xs transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                                    <span>Tolak</span>
                                </button>

                                <button type="submit" name="status" value="valid" class="inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-xs transition-colors hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    <span>Terima</span>
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="flex items-center justify-between border-t border-slate-200/80 pt-3 text-xs text-slate-500">
                                <span>Berkas ini telah diverifikasi (<?= $certStatusText ?>).</span>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div>

<div id="file-preview-modal" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/60 p-4 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="file-preview-title">
    <div class="flex h-full max-h-[90vh] w-full max-w-5xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 bg-slate-50 px-5 py-3.5">
            <div class="min-w-0 flex-1">
                <h3 id="file-preview-title" class="truncate text-sm font-bold text-slate-800">Pratinjau Berkas</h3>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <div class="inline-flex items-center rounded-lg border border-slate-300 bg-white">
                    <button type="button" id="preview-zoom-out" class="px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 focus:outline-none" title="Perkecil">-</button>
                    <span id="preview-zoom-label" class="border-x border-slate-200 px-2.5 py-1.5 text-xs font-semibold text-slate-600">100%</span>
                    <button type="button" id="preview-zoom-in" class="px-2.5 py-1.5 text-xs font-bold text-slate-700 hover:bg-slate-50 focus:outline-none" title="Perbesar">+</button>
                </div>
                <a id="preview-new-tab" href="#" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Tab Baru</a>
                <a id="preview-download" href="#" download class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white hover:bg-primaryhover">Download</a>
                <button type="button" id="preview-close" class="inline-flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 bg-white text-slate-500 hover:bg-slate-100 hover:text-slate-700 focus:outline-none" aria-label="Tutup">&times;</button>
            </div>
        </div>
        <div class="relative flex-1 overflow-auto bg-slate-100 p-4">
            <div id="preview-stage" class="mx-auto flex min-h-full items-center justify-center transition-transform duration-150" style="transform-origin: top center;">
                <iframe id="preview-iframe" title="Pratinjau PDF" class="hidden h-[75vh] w-full rounded-lg border border-slate-200 bg-white"></iframe>
                <img id="preview-image" alt="Pratinjau Berkas" class="hidden max-h-[75vh] rounded-lg border border-slate-200 bg-white object-contain shadow-sm">
                <div id="preview-fallback" class="hidden max-w-md rounded-xl border border-amber-200 bg-amber-50 p-6 text-center text-sm text-amber-800">
                    <p class="font-semibold">Berkas tidak dapat ditampilkan langsung di pratinjau.</p>
                    <p class="mt-1 text-xs text-amber-700">Silakan gunakan tombol <strong>Tab Baru</strong> atau <strong>Download</strong> di atas untuk membuka berkas.</p>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(function () {
    var modal = document.getElementById('file-preview-modal');
    if (!modal) return;
    var titleEl = document.getElementById('file-preview-title');
    var iframeEl = document.getElementById('preview-iframe');
    var imgEl = document.getElementById('preview-image');
    var fallbackEl = document.getElementById('preview-fallback');
    var stageEl = document.getElementById('preview-stage');
    var zoomLabel = document.getElementById('preview-zoom-label');
    var newTabEl = document.getElementById('preview-new-tab');
    var downloadEl = document.getElementById('preview-download');
    var zoom = 100;

    function applyZoom() {
        zoomLabel.textContent = zoom + '%';
        stageEl.style.transform = 'scale(' + (zoom / 100) + ')';
    }

    function openPreview(url, name) {
        zoom = 100;
        applyZoom();
        titleEl.textContent = name || 'Pratinjau Berkas';
        newTabEl.href = url;
        downloadEl.href = url;
        iframeEl.classList.add('hidden');
        imgEl.classList.add('hidden');
        fallbackEl.classList.add('hidden');
        iframeEl.src = 'about:blank';
        imgEl.src = '';

        var cleanUrl = url.split('?')[0].toLowerCase();
        if (/\.(jpg|jpeg|png|webp|gif)$/.test(cleanUrl)) {
            imgEl.onerror = function () { imgEl.classList.add('hidden'); fallbackEl.classList.remove('hidden'); };
            imgEl.src = url;
            imgEl.classList.remove('hidden');
        } else {
            iframeEl.onerror = function () { iframeEl.classList.add('hidden'); fallbackEl.classList.remove('hidden'); };
            iframeEl.src = url;
            iframeEl.classList.remove('hidden');
        }
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closePreview() {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        iframeEl.src = 'about:blank';
    }

    document.addEventListener('click', function (e) {
        var trigger = e.target.closest('[data-open-file-modal]');
        if (trigger) {
            openPreview(trigger.getAttribute('data-file-url') || '', trigger.getAttribute('data-file-name') || '');
        } else if (e.target === modal || e.target.closest('#preview-close')) {
            closePreview();
        }
    });
    document.getElementById('preview-zoom-in').addEventListener('click', function () {
        if (zoom < 200) { zoom += 25; applyZoom(); }
    });
    document.getElementById('preview-zoom-out').addEventListener('click', function () {
        if (zoom > 50) { zoom -= 25; applyZoom(); }
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closePreview();
    });
})();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
