<?php
$page = 'revisi-sempro';
$title = 'Revisi Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');

$ta = is_array($tugasAkhir ?? null) ? $tugasAkhir : [];
$statusTa = (string) ($ta['status_ta'] ?? '');
$revisi = is_array($revisiSempro ?? null) ? $revisiSempro : null;
$pengujiNotes = is_array($catatanPenguji ?? null) ? $catatanPenguji : [];

$isLulus = in_array($statusTa, ['revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true);
$isDone = ($revisi !== null && !empty($revisi['is_accepted'])) || $statusTa === 'bimbingan_skripsi';
$isRejected = ($revisi !== null && !$revisi['is_accepted'] && !empty($revisi['catatan_dosen']));
$isWaiting = ($revisi !== null && !$revisi['is_accepted'] && empty($revisi['catatan_dosen']));
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <?php if (!empty($success)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <p><?= $escape($success) ?></p>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <p><?= $escape($error) ?></p>
        </div>
    <?php endif; ?>

    <header class="space-y-4">
        <?php
        $backHref = BASE_URL . '/hasil-sempro';
        $backLabel = 'Kembali ke Hasil Sempro';
        require __DIR__ . '/../../components/back-button.php';
        ?>
        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-primary">Seminar Proposal</p>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Revisi Proposal</h1>
                <p class="mt-1 text-sm text-slate-500">Tinjau catatan penguji, perbaiki dokumen proposal, dan ajukan persetujuan ke dosen pembimbing.</p>
            </div>
            <?php if ($isDone): ?>
                <span class="inline-flex self-start rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 sm:self-center">
                    Revisi Disetujui Pembimbing
                </span>
            <?php elseif ($isRejected): ?>
                <span class="inline-flex self-start rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-800 sm:self-center">
                    Perlu Perbaikan
                </span>
            <?php elseif ($isWaiting): ?>
                <span class="inline-flex self-start rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 sm:self-center">
                    Menunggu Review Pembimbing
                </span>
            <?php endif; ?>
        </div>
    </header>

    <?php if (!$isLulus): ?>
        <section class="rounded-2xl border border-red-200 bg-red-50 p-6 text-red-900 shadow-sm" role="alert">
            <h2 class="text-base font-bold">Hasil Seminar Proposal Belum Memenuhi Syarat Revisi</h2>
            <p class="mt-2 text-sm leading-relaxed">
                Anda belum berada pada tahap revisi proposal. Jika total nilai seminar proposal sebelumnya berada di bawah ambang minimum, Anda wajib <strong>mendaftar seminar proposal kembali dari awal</strong> melalui menu Pendaftaran Sempro.
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="<?= BASE_URL ?>/mahasiswa/sempro/pendaftaran" class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-xs font-semibold text-white shadow-sm hover:bg-primaryhover">
                    <span>Daftar Sempro Lagi (Kembali ke Pendaftaran)</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                </a>
                <a href="<?= BASE_URL ?>/hasil-sempro" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-xs font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    Lihat Rincian Nilai Sempro
                </a>
            </div>
        </section>
    <?php else: ?>
        <!-- Card Informasi Tugas Akhir & Pembimbing -->
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="info-ta-heading">
            <div class="mb-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Informasi Tugas Akhir</p>
                <h2 id="info-ta-heading" class="mt-1 text-base font-bold text-slate-800"><?= $escape($ta['judul'] ?? 'Judul Proposal Belum Tersedia') ?></h2>
            </div>
            <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen Pembimbing</dt>
                    <dd class="mt-1 text-sm font-bold text-slate-800"><?= $escape($ta['pembimbing_lengkap'] ?? '-') ?></dd>
                    <p class="mt-0.5 text-xs text-slate-500">Persetujuan revisi proposal dilakukan oleh Dosen Pembimbing.</p>
                </div>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-3.5">
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun Akademik</dt>
                    <dd class="mt-1 text-sm font-bold text-slate-800">
                        <?= $escape(trim(($ta['tahun_akademik_tahun'] ?? '') . ' ' . ucfirst((string) ($ta['tahun_akademik_semester'] ?? '')))) ?>
                    </dd>
                    <?php
                    $statusLabelMap = [
                        'pengajuan_judul'    => 'Pengajuan Judul',
                        'bimbingan_proposal' => 'Bimbingan Proposal',
                        'seminar_proposal'   => 'Seminar Proposal',
                        'revisi_proposal'    => 'Revisi Proposal',
                        'bimbingan_skripsi'  => 'Bimbingan Skripsi',
                        'sidang_skripsi'     => 'Sidang Skripsi',
                        'revisi_skripsi'     => 'Revisi Skripsi',
                        'lulus'              => 'Lulus',
                        'tidak_lulus'        => 'Tidak Lulus',
                    ];
                    $readableStatusTa = $statusLabelMap[$statusTa] ?? ($statusTa !== '' ? ucwords(str_replace('_', ' ', $statusTa)) : '-');
                    ?>
                    <p class="mt-0.5 text-xs text-slate-500">Status Tugas Akhir: <span class="font-semibold text-primary"><?= $escape($readableStatusTa) ?></span></p>
                </div>
            </dl>
        </section>

        <!-- Card Catatan Dewan Penguji -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="catatan-penguji-heading">
            <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                <h2 id="catatan-penguji-heading" class="text-base font-bold text-slate-800">Catatan Dewan Penguji Seminar Proposal</h2>
                <p class="mt-1 text-sm text-slate-500">Gunakan catatan penguji berikut sebagai acuan utama perbaikan dokumen proposal Anda.</p>
            </div>
            <?php if (!empty($pengujiNotes)): ?>
                <ol class="space-y-3 p-5 sm:p-6">
                    <?php foreach ($pengujiNotes as $index => $note): ?>
                        <li class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                                <div class="flex items-start gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-xs font-bold text-primary" aria-hidden="true"><?= $index + 1 ?></span>
                                    <div>
                                        <h3 class="text-sm font-semibold text-slate-800"><?= $escape($note['penguji']) ?></h3>
                                        <p class="text-xs text-slate-500"><?= $escape($note['peran']) ?></p>
                                    </div>
                                </div>
                                <time class="text-xs text-slate-500"><?= $escape($note['tanggal']) ?></time>
                            </div>
                            <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700"><?= $escape($note['catatan']) ?></p>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php else: ?>
                <div class="p-5 sm:p-6 text-sm text-slate-500">
                    <p>Catatan khusus dari penguji tidak ditemukan pada log seminar proposal. Silakan perbaiki proposal sesuai arahan saat sesi seminar berlangsung.</p>
                </div>
            <?php endif; ?>
        </section>

        <!-- Status Hasil Pengajuan Revisi Saat Ini -->
        <?php if ($revisi !== null): ?>
            <section class="rounded-2xl border <?= $revisi['status_badge'] ?? 'border-slate-200 bg-white' ?> p-5 shadow-sm sm:p-6" aria-labelledby="status-revisi-heading">
                <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-600">Status Revisi Terakhir</p>
                        <h2 id="status-revisi-heading" class="mt-1 text-base font-bold text-slate-800">
                            <?= $escape($revisi['status_label'] ?? 'Menunggu Review') ?>
                        </h2>
                    </div>
                    <p class="text-xs text-slate-500">Diajukan: <?= $escape($revisi['tanggal_submit'] ?? '-') ?></p>
                </div>

                <div class="mt-4 space-y-3">
                    <div class="rounded-xl border border-slate-200 bg-white p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Perubahan Mahasiswa</p>
                        <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-700"><?= $escape($revisi['catatan'] ?? '-') ?></p>
                    </div>

                    <?php if (!empty($revisi['file_url'])): ?>
                        <div class="flex items-center gap-3">
                            <a href="<?= $escape($revisi['file_url']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-primary shadow-sm hover:bg-slate-50">
                                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8M8 17h8"></path></svg>
                                <span>Lihat File Draft Revisi yang Diajukan</span>
                            </a>
                        </div>
                    <?php endif; ?>

                    <?php if ($isRejected && !empty($revisi['catatan_dosen'])): ?>
                        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-900">
                            <p class="text-xs font-bold uppercase tracking-wider text-red-700">Catatan dari Dosen Pembimbing:</p>
                            <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed font-medium"><?= $escape($revisi['catatan_dosen']) ?></p>
                            <p class="mt-2 text-xs text-red-600">Revisi ditolak. Silakan perbaiki kembali dokumen Anda sesuai catatan di atas, lalu unggah draft revisi baru di bawah ini.</p>
                        </div>
                    <?php elseif ($isDone && !empty($revisi['catatan_dosen'])): ?>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-slate-800">
                            <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Catatan dari Dosen Pembimbing:</p>
                            <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed font-medium"><?= $escape($revisi['catatan_dosen']) ?></p>
                        </div>
                    <?php endif; ?>

                    <?php if ($isDone): ?>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900">
                            <p class="font-bold text-sm">Selamat! Revisi proposal telah disetujui oleh dosen pembimbing.</p>
                            <p class="mt-1 text-xs">Status tugas akhir Anda telah berpindah ke tahap <strong>Bimbingan Skripsi</strong>. Silakan lanjutkan bimbingan skripsi Anda dengan dosen pembimbing.</p>
                            <div class="mt-3">
                                <a href="<?= BASE_URL ?>/mahasiswa/skripsi/bimbingan" class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primaryhover">
                                    <span>Menuju Bimbingan Skripsi</span>
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                                </a>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php endif; ?>

        <!-- Form Pengajuan Revisi Proposal (Hanya jika belum disetujui) -->
        <?php if (!$isDone): ?>
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="form-revisi-heading">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 id="form-revisi-heading" class="text-base font-bold text-slate-800">
                        <?= $isRejected ? 'Unggah Draft Revisi Baru (Perbaikan)' : 'Formulir Pengajuan Revisi Proposal' ?>
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        <?= $isRejected ? 'Draft baru yang Anda unggah akan menggantikan file revisi sebelumnya di penyimpanan cloud.' : 'Unggah dokumen proposal yang telah diperbaiki dalam format PDF dan jelaskan perubahannya.' ?>
                    </p>
                </div>

                <form action="<?= BASE_URL ?>/mahasiswa/sempro/revisi/ajukan" method="POST" enctype="multipart/form-data" class="space-y-5 p-5 sm:p-6">
                    <?= Auth::csrfField() ?>

                    <div id="proposal-drop-wrapper">
                        <label for="proposal-file" class="mb-1.5 block text-sm font-semibold text-slate-700">
                            File Dokumen Draft Hasil Revisi <span class="text-red-500">*</span>
                        </label>
                        <input id="proposal-file" name="proposal" type="file" accept="application/pdf,.pdf" required class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-700 shadow-sm transition-colors file:mr-4 file:border-0 file:border-r file:border-slate-200 file:bg-slate-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/30">
                        <p id="proposal-file-error" class="mt-1.5 hidden text-xs font-medium text-red-600" role="alert"></p>
                        <p class="mt-1.5 text-xs text-slate-500">Format PDF, ukuran maksimal 10 MB. Seluruh catatan perbaikan wajib sudah diintegrasikan ke dalam dokumen ini.</p>
                    </div>

                    <div>
                        <label for="change-notes" class="mb-1.5 block text-sm font-semibold text-slate-700">
                            Catatan Perubahan (Apa Saja yang Diubah) <span class="text-red-500">*</span>
                        </label>
                        <textarea id="change-notes" name="catatan_perubahan" rows="5" required placeholder="Jelaskan secara rinci bagian apa saja yang telah Anda ubah sesuai catatan dewan penguji..." class="block w-full resize-y rounded-lg border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></textarea>
                        <p class="mt-1.5 text-xs text-slate-500">Jelaskan halaman, bab, maupun poin-poin yang diperbarui agar memudahkan dosen pembimbing dalam memverifikasi.</p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs leading-relaxed text-slate-500">
                            Pastikan seluruh kolom telah diisi dengan benar sebelum menekan tombol pengajuan.
                        </p>
                        <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 focus:ring-offset-2">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 16V4m0 0L7 9m5-5 5 5"></path><path d="M20 16.5v2A1.5 1.5 0 0 1 18.5 20h-13A1.5 1.5 0 0 1 4 18.5v-2"></path></svg>
                            <span><?= $isRejected ? 'Kirim Draft Revisi Baru' : 'Ajukan Hasil Revisi' ?></span>
                        </button>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if (!$isDone): ?>
<script>
(function () {
    var wrapper = document.getElementById('proposal-drop-wrapper');
    var fileInput = document.getElementById('proposal-file');
    var errorEl = document.getElementById('proposal-file-error');

    if (!wrapper || !fileInput || !errorEl) {
        return;
    }

    var MAX_BYTES = 10 * 1024 * 1024;
    var dragDepth = 0;

    function setDragActive(active) {
        fileInput.classList.toggle('border-primary', active);
        fileInput.classList.toggle('ring-2', active);
        fileInput.classList.toggle('ring-primary/20', active);
        fileInput.classList.toggle('bg-primary/5', active);
        fileInput.classList.toggle('border-slate-300', !active);
        fileInput.classList.toggle('bg-white', !active);
    }

    function showError(message) {
        errorEl.textContent = message;
        errorEl.classList.remove('hidden');
    }

    function clearError() {
        errorEl.textContent = '';
        errorEl.classList.add('hidden');
    }

    function isValidPdf(file) {
        if (!file) {
            return false;
        }
        var name = (file.name || '').toLowerCase();
        var type = (file.type || '').toLowerCase();
        return type === 'application/pdf' || name.endsWith('.pdf');
    }

    function validateAndAssign(file, fromDrop) {
        if (!file) {
            clearError();
            return;
        }
        if (!isValidPdf(file)) {
            fileInput.value = '';
            showError('File harus berformat PDF (.pdf).');
            return;
        }
        if (file.size > MAX_BYTES) {
            fileInput.value = '';
            showError('Ukuran file melebihi batas maksimal 10 MB.');
            return;
        }
        clearError();
        if (fromDrop && typeof DataTransfer !== 'undefined') {
            var dt = new DataTransfer();
            dt.items.add(file);
            fileInput.files = dt.files;
        }
    }

    ['dragenter', 'dragover'].forEach(function (evtName) {
        wrapper.addEventListener(evtName, function (e) {
            e.preventDefault();
            e.stopPropagation();
            if (evtName === 'dragenter') {
                dragDepth += 1;
            }
            setDragActive(true);
        });
    });

    wrapper.addEventListener('dragleave', function (e) {
        e.preventDefault();
        e.stopPropagation();
        dragDepth = Math.max(0, dragDepth - 1);
        if (dragDepth === 0 || !wrapper.contains(e.relatedTarget)) {
            dragDepth = 0;
            setDragActive(false);
        }
    });

    wrapper.addEventListener('drop', function (e) {
        e.preventDefault();
        e.stopPropagation();
        dragDepth = 0;
        setDragActive(false);
        var droppedFiles = e.dataTransfer && e.dataTransfer.files ? e.dataTransfer.files : null;
        if (droppedFiles && droppedFiles.length > 0) {
            validateAndAssign(droppedFiles[0], true);
        }
    });

    fileInput.addEventListener('change', function () {
        var selected = fileInput.files && fileInput.files.length > 0 ? fileInput.files[0] : null;
        validateAndAssign(selected, false);
    });
})();
</script>
<?php endif; ?>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
