<?php
$page = 'bimbingan';
$tipeBimbingan = strtolower((string) ($tipeBimbingan ?? $tipe ?? 'sempro'));
$tipeBimbingan = in_array($tipeBimbingan, ['sempro', 'skripsi'], true) ? $tipeBimbingan : 'sempro';
$jenisLabel = $tipeBimbingan === 'skripsi' ? 'Skripsi' : 'Sempro';
$title = 'Log Bimbingan ' . $jenisLabel . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$logs = is_array($logs ?? null) ? $logs : (is_array($bimbinganList ?? null) ? $bimbinganList : []);
$baseUrl = (string) ($baseUrl ?? (BASE_URL . '/mahasiswa/bimbingan'));
$createAction = (string) ($createAction ?? ($baseUrl . '/store'));
$updateActionBase = (string) ($updateActionBase ?? $baseUrl);
$deleteActionBase = (string) ($deleteActionBase ?? $baseUrl);
$tahapan = (int) ($tahapan ?? 1);
$tahunAkademikId = (string) ($tahunAkademikId ?? '');
$submissionData = is_array($submission ?? null) ? $submission : [];
$tugasAkhirId = (string) ($tugasAkhirId ?? $submissionData['tugas_akhir_id'] ?? $submissionData['id'] ?? '');
$pembimbingId = (string) ($pembimbingId ?? '');
$minimalBimbingan = max(0, (int) ($minimalBimbingan ?? $minimumBimbingan ?? 0));

$getLogStatus = static function (array $log): string {
    $status = strtolower((string) ($log['status'] ?? 'pending'));
    return match ($status) {
        'diterima', 'accepted' => 'diterima',
        'ditolak', 'rejected', 'tidak_diterima' => 'ditolak',
        default => 'pending',
    };
};
$jumlahDiterima = count(array_filter($logs, static fn($log) => is_array($log) && in_array(strtolower((string) ($log['status'] ?? 'pending')), ['diterima', 'accepted'], true)));
$jumlahPending = count(array_filter($logs, static fn($log) => is_array($log) && in_array(strtolower((string) ($log['status'] ?? 'pending')), ['pending', 'menunggu'], true)));
$jumlahDitolak = count(array_filter($logs, static fn($log) => is_array($log) && in_array(strtolower((string) ($log['status'] ?? '')), ['ditolak', 'rejected', 'tidak_diterima'], true)));
$tambahanPenolakan = max(0, (int) ($tambahanPenolakan ?? $additionalFromRejection ?? $jumlahDitolak));
$minimalEfektif = $minimalBimbingan + $tambahanPenolakan;
$progressPercent = $minimalEfektif > 0 ? min(100, (int) round(($jumlahDiterima / $minimalEfektif) * 100)) : 0;
$statusConfig = [
    'pending' => ['label' => 'Menunggu', 'class' => 'bg-amber-50 text-amber-700 ring-amber-600/20'],
    'diterima' => ['label' => 'Diterima', 'class' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20'],
    'ditolak' => ['label' => 'Tidak Diterima', 'class' => 'bg-red-50 text-red-700 ring-red-600/20'],
];
?>

<!-- Struktur halaman: header dan aksi, progress, lalu riwayat log dalam card list. -->
<main class="mx-auto max-w-6xl space-y-6 font-sans">
    <header class="flex flex-col gap-5 rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex flex-wrap items-center gap-2">
                <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Log Bimbingan <?= htmlspecialchars($jenisLabel) ?></h1>
                <span class="inline-flex items-center rounded-full bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary"><?= htmlspecialchars($jenisLabel) ?></span>
            </div>
            <p class="mt-1.5 text-sm text-slate-500">Catat dan pantau perkembangan bimbingan tugas akhir Anda.</p>
        </div>
        <button type="button" data-open-create class="inline-flex shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
            <span class="text-lg leading-none" aria-hidden="true">+</span> Tambah Log Bimbingan
        </button>
    </header>

    <?php if (!empty($success)): ?>
        <div role="status" class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800"><span class="font-bold text-emerald-600" aria-hidden="true">✓</span><span><?= htmlspecialchars((string) $success) ?></span></div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div role="alert" class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800"><span class="font-bold text-red-600" aria-hidden="true">!</span><span><?= htmlspecialchars((string) $error) ?></span></div>
    <?php endif; ?>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="progress-heading">
        <div class="p-6 sm:p-7">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ringkasan</p>
                    <h2 id="progress-heading" class="mt-1 text-lg font-bold text-slate-800">Progress Bimbingan</h2>
                </div>
                <?php if ($minimalEfektif > 0): ?>
                    <p class="rounded-lg bg-primary/5 px-3 py-2 text-sm font-semibold text-slate-700"><span class="text-lg text-primary"><?= $jumlahDiterima ?></span><span class="mx-1 text-slate-400">/</span><?= $minimalEfektif ?> kali bimbingan</p>
                <?php else: ?>
                    <p class="text-sm font-medium text-slate-500"><?= $jumlahDiterima ?> log bimbingan diterima</p>
                <?php endif; ?>
            </div>
            <div class="mt-5 h-2.5 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Progress bimbingan diterima" aria-valuemin="0" aria-valuemax="<?= max(1, $minimalEfektif) ?>" aria-valuenow="<?= min($jumlahDiterima, $minimalEfektif) ?>">
                <div class="h-full rounded-full bg-primary transition-all" style="width: <?= $progressPercent ?>%"></div>
            </div>
            <div class="mt-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                <?php if ($minimalBimbingan > 0): ?><p class="text-sm text-slate-500">Minimal bimbingan <span class="font-semibold text-slate-700"><?= $minimalBimbingan ?> kali</span></p><?php else: ?><p class="text-sm text-slate-500">Minimal bimbingan belum ditentukan.</p><?php endif; ?>
                <?php if ($tambahanPenolakan > 0): ?><p class="inline-flex items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs font-medium text-amber-800"><span class="inline-flex h-5 w-5 shrink-0 items-center justify-center rounded-full bg-amber-100 font-bold">!</span>Target bertambah menjadi <?= $minimalEfektif ?> kali karena <?= $tambahanPenolakan ?> log tidak diterima.</p><?php endif; ?>
            </div>
        </div>
        <div class="grid grid-cols-1 divide-y divide-slate-100 bg-slate-50/70 sm:grid-cols-3 sm:divide-x sm:divide-y-0">
            <div class="flex items-center justify-between gap-4 px-5 py-3.5 sm:justify-center sm:gap-3 sm:px-6"><p class="text-sm font-medium text-slate-500">Diterima</p><p class="text-base font-bold text-emerald-700"><?= $jumlahDiterima ?></p></div>
            <div class="flex items-center justify-between gap-4 px-5 py-3.5 sm:justify-center sm:gap-3 sm:px-6"><p class="text-sm font-medium text-slate-500">Menunggu</p><p class="text-base font-bold text-amber-700"><?= $jumlahPending ?></p></div>
            <div class="flex items-center justify-between gap-4 px-5 py-3.5 sm:justify-center sm:gap-3 sm:px-6"><p class="text-sm font-medium text-slate-500">Tidak diterima</p><p class="text-base font-bold text-red-700"><?= $jumlahDitolak ?></p></div>
        </div>
    </section>

    <section class="space-y-4" aria-labelledby="history-heading">
        <div class="flex items-end justify-between gap-3 border-b border-slate-200 pb-3">
            <div><h2 id="history-heading" class="text-lg font-bold text-slate-800">Riwayat Bimbingan</h2><p class="mt-1 text-sm text-slate-500">Daftar pertemuan dan hasil bimbingan Anda.</p></div>
            <span class="shrink-0 rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600"><?= count($logs) ?> log</span>
        </div>

        <?php if (!$logs): ?>
            <div class="rounded-2xl border border-dashed border-slate-300 bg-white px-6 py-14 text-center shadow-sm">
                <span class="mx-auto inline-flex h-12 w-12 items-center justify-center rounded-2xl bg-slate-100 text-slate-500"><svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 6h13M8 12h13M8 18h13"/><path d="M3 6h.01M3 12h.01M3 18h.01"/></svg></span>
                <h3 class="mt-4 text-base font-semibold text-slate-800">Belum ada log bimbingan</h3>
                <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-500">Setelah bertemu dosen pembimbing, tambahkan catatan agar progres dan arahan bimbingan tersimpan di sini.</p>
                <button type="button" data-open-create class="mt-5 inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><span aria-hidden="true">+</span> Tambah Log Bimbingan</button>
            </div>
        <?php else: ?>
            <div class="space-y-3">
                <?php foreach ($logs as $log): ?>
                    <?php
                    if (!is_array($log)) continue;
                    $logStatus = $getLogStatus($log);
                    $status = $statusConfig[$logStatus];
                    $logId = (string) ($log['id'] ?? '');
                    $tanggalRaw = (string) ($log['tanggal_bimbingan'] ?? $log['tanggal'] ?? '');
                    $tanggalDisplay = $tanggalRaw !== '' && strtotime($tanggalRaw) !== false ? date('d M Y, H:i', strtotime($tanggalRaw)) : ($tanggalRaw !== '' ? $tanggalRaw : '-');
                    $tanggalInput = $tanggalRaw !== '' && strtotime($tanggalRaw) !== false ? date('Y-m-d', strtotime($tanggalRaw)) : '';
                    $topikLog = (string) ($log['topik_bimbingan'] ?? $log['topik'] ?? '');
                    $catatanLog = (string) ($log['catatan'] ?? '');
                    $lampiranLog = (string) ($log['file_url'] ?? $log['file_lampiran_url'] ?? $log['file_lampiran'] ?? '');
                    $lampiranUrl = $lampiranLog === '' ? '' : (preg_match('#^https?://#i', $lampiranLog) ? $lampiranLog : (str_starts_with($lampiranLog, '/') ? $lampiranLog : BASE_URL . '/' . ltrim($lampiranLog, '/')));
                    $lampiranNama = $lampiranLog !== '' ? basename(parse_url($lampiranLog, PHP_URL_PATH) ?: $lampiranLog) : '';
                    ?>
                    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition hover:border-slate-300">
                        <div class="flex flex-col gap-3 border-b border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <time class="text-sm font-semibold text-slate-700"><?= htmlspecialchars($tanggalDisplay) ?></time>
                                <span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $status['class'] ?>"><?= htmlspecialchars($status['label']) ?></span>
                            </div>
                            <?php if ($logStatus === 'pending'): ?>
                                <div class="flex items-center gap-2">
                                    <button type="button" data-edit-log data-id="<?= htmlspecialchars($logId, ENT_QUOTES, 'UTF-8') ?>" data-date="<?= htmlspecialchars($tanggalInput, ENT_QUOTES, 'UTF-8') ?>" data-topic="<?= htmlspecialchars($topikLog, ENT_QUOTES, 'UTF-8') ?>" data-note="<?= htmlspecialchars($catatanLog, ENT_QUOTES, 'UTF-8') ?>" data-file="<?= htmlspecialchars($lampiranUrl, ENT_QUOTES, 'UTF-8') ?>" data-file-name="<?= htmlspecialchars($lampiranNama, ENT_QUOTES, 'UTF-8') ?>" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:border-primary hover:bg-primary/5 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.12 2.12 0 013 3L8 18l-4 1 1-4Z"/></svg> Edit
                                    </button>
                                    <form action="<?= htmlspecialchars($deleteActionBase . '/' . rawurlencode($logId) . '/delete', ENT_QUOTES, 'UTF-8') ?>" method="post" onsubmit="return confirm('Hapus log bimbingan ini?')">
                                        <?= Auth::csrfField() ?>
                                        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200"><svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><line x1="10" y1="11" x2="10" y2="17"/><line x1="14" y1="11" x2="14" y2="17"/></svg> Hapus</button>
                                    </form>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="p-5 sm:p-6">
                            <h3 class="text-base font-bold text-slate-800"><?= htmlspecialchars($topikLog !== '' ? $topikLog : '-') ?></h3>
                            <div class="mt-4 rounded-xl border border-slate-100 bg-slate-50 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan</p>
                                <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-700"><?= htmlspecialchars($catatanLog !== '' ? $catatanLog : 'Tidak ada catatan tambahan.') ?></p>
                            </div>
                            <div class="mt-4">
                                <?php if ($lampiranUrl !== ''): ?>
                                    <a href="<?= htmlspecialchars($lampiranUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex max-w-full items-center gap-2 rounded-lg border border-slate-200 bg-white px-3 py-2 text-sm font-medium text-primary transition hover:border-primary/30 hover:bg-primary/5 focus:outline-none focus:ring-2 focus:ring-primary/20">
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h5"/></svg>
                                        <span class="break-all">Lampiran: <?= htmlspecialchars($lampiranNama) ?></span>
                                    </a>
                                <?php else: ?>
                                    <p class="text-xs text-slate-400">Tidak ada file lampiran.</p>
                                <?php endif; ?>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</main>

<div id="bimbingan-modal" class="fixed inset-0 z-50 hidden items-center justify-center overflow-y-auto bg-slate-900/50 p-4" role="dialog" aria-modal="true" aria-labelledby="bimbingan-modal-title" aria-hidden="true">
    <div class="my-auto w-full max-w-2xl overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
        <div class="flex items-start justify-between gap-4 border-b border-slate-100 px-6 py-5">
            <div><h2 id="bimbingan-modal-title" class="text-lg font-bold text-slate-800">Tambah Log Bimbingan</h2><p class="mt-1 text-sm text-slate-500">Isi detail pertemuan bimbingan <?= htmlspecialchars($jenisLabel) ?>.</p></div>
            <button type="button" data-close-modal class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary/20" aria-label="Tutup modal"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M18 6 6 18M6 6l12 12"/></svg></button>
        </div>
        <form id="bimbingan-form" action="<?= htmlspecialchars($createAction, ENT_QUOTES, 'UTF-8') ?>" method="post" enctype="multipart/form-data" class="space-y-5 p-6" data-create-action="<?= htmlspecialchars($createAction, ENT_QUOTES, 'UTF-8') ?>" data-update-base="<?= htmlspecialchars($updateActionBase, ENT_QUOTES, 'UTF-8') ?>">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="id" id="bimbingan-id" value="">
            <input type="hidden" name="tugas_akhir_id" value="<?= htmlspecialchars($tugasAkhirId, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="pembimbing_id" value="<?= htmlspecialchars($pembimbingId, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="tipe" value="<?= htmlspecialchars($tipeBimbingan, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="tahapan" value="<?= $tahapan ?>">
            <input type="hidden" name="tahun_akademik_id" value="<?= htmlspecialchars($tahunAkademikId, ENT_QUOTES, 'UTF-8') ?>">
            <div><label for="tanggal_bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Tanggal <span class="text-red-500">*</span></label><input id="tanggal_bimbingan" name="tanggal_bimbingan" type="date" required class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></div>
            <div><label for="topik_bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Topik <span class="text-red-500">*</span></label><input id="topik_bimbingan" name="topik_bimbingan" type="text" maxlength="255" required placeholder="Contoh: Revisi latar belakang dan rumusan masalah" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></div>
            <div><label for="catatan" class="mb-1.5 block text-sm font-semibold text-slate-700">Catatan</label><textarea id="catatan" name="catatan" rows="4" placeholder="Tuliskan catatan atau arahan hasil bimbingan." class="block w-full resize-y rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></textarea></div>
            <div>
                <label for="file_lampiran" class="mb-1.5 block text-sm font-semibold text-slate-700">File Lampiran <span id="file-required-mark" class="text-red-500">*</span></label>
                <input id="file_lampiran" name="file_lampiran" type="file" required class="block w-full rounded-lg border border-slate-300 bg-white text-sm text-slate-600 file:mr-4 file:border-0 file:bg-slate-50 file:px-4 file:py-2.5 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-100 focus:outline-none focus:ring-2 focus:ring-primary/20">
                <p class="mt-1.5 text-xs text-slate-500">Format dan ukuran file mengikuti ketentuan sistem.</p>
                <p id="current-attachment" class="mt-2 hidden text-xs text-slate-500">Lampiran saat ini: <a id="current-attachment-link" href="#" target="_blank" rel="noopener noreferrer" class="font-medium text-primary hover:underline"></a>. Pilih file baru jika ingin menggantinya.</p>
            </div>
            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end">
                <button type="button" data-close-modal class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</button>
                <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">Simpan Log</button>
            </div>
        </form>
    </div>
</div>

<script>
(() => {
    const modal = document.getElementById('bimbingan-modal');
    const form = document.getElementById('bimbingan-form');
    const title = document.getElementById('bimbingan-modal-title');
    const idInput = document.getElementById('bimbingan-id');
    const dateInput = document.getElementById('tanggal_bimbingan');
    const topicInput = document.getElementById('topik_bimbingan');
    const noteInput = document.getElementById('catatan');
    const fileInput = document.getElementById('file_lampiran');
    const requiredMark = document.getElementById('file-required-mark');
    const currentAttachment = document.getElementById('current-attachment');
    const currentAttachmentLink = document.getElementById('current-attachment-link');
    let previousFocus = null;

    const openModal = () => {
        previousFocus = document.activeElement;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        dateInput.focus();
    };
    const closeModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        previousFocus?.focus();
    };
    const resetForm = () => {
        form.reset();
        idInput.value = '';
        form.action = form.dataset.createAction;
        title.textContent = 'Tambah Log Bimbingan';
        fileInput.required = true;
        requiredMark.classList.remove('hidden');
        currentAttachment.classList.add('hidden');
        currentAttachmentLink.removeAttribute('href');
        currentAttachmentLink.textContent = '';
    };

    document.querySelectorAll('[data-open-create]').forEach((button) => button.addEventListener('click', () => {
        resetForm();
        openModal();
    }));
    document.querySelectorAll('[data-edit-log]').forEach((button) => button.addEventListener('click', () => {
        resetForm();
        title.textContent = 'Edit Log Bimbingan';
        idInput.value = button.dataset.id || '';
        dateInput.value = button.dataset.date || '';
        topicInput.value = button.dataset.topic || '';
        noteInput.value = button.dataset.note || '';
        form.action = form.dataset.updateBase.replace(/\/$/, '') + '/' + encodeURIComponent(idInput.value) + '/update';
        fileInput.required = false;
        requiredMark.classList.add('hidden');
        if (button.dataset.file) {
            currentAttachmentLink.href = button.dataset.file;
            currentAttachmentLink.textContent = button.dataset.fileName || 'Lihat lampiran';
            currentAttachment.classList.remove('hidden');
        }
        openModal();
    }));
    document.querySelectorAll('[data-close-modal]').forEach((button) => button.addEventListener('click', closeModal));
    modal.addEventListener('click', (event) => { if (event.target === modal) closeModal(); });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });
})();
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
