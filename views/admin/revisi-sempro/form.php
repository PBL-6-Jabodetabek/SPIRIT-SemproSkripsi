<?php
$page = 'revisi-sempro';
$isEditMode = !empty($isEdit);
$title = ($isEditMode ? 'Edit' : 'Tambah') . ' Data Revisi Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$rev = is_array($revisi ?? null) ? $revisi : [];
$opt = is_array($options ?? null) ? $options : ['tugas_akhir' => [], 'dosen' => []];
$taList = $opt['tugas_akhir'] ?? [];
$dosenList = $opt['dosen'] ?? [];

$actionUrl = $isEditMode
    ? BASE_URL . '/admin/sempro/revisi/' . ($rev['id'] ?? '') . '/update'
    : BASE_URL . '/admin/sempro/revisi/store';

$deadlineVal = '';
if (!empty($rev['deadline'])) {
    $deadlineVal = date('Y-m-d\TH:i', strtotime((string)$rev['deadline']));
} else {
    $deadlineVal = date('Y-m-d\TH:i', strtotime('+14 days'));
}
?>

<main class="mx-auto max-w-3xl space-y-6 font-sans">
    <?php if (!empty($error)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            <p><?= $escape($error) ?></p>
        </div>
    <?php endif; ?>

    <header class="space-y-4">
        <a href="<?= BASE_URL ?>/admin/sempro/revisi" class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-slate-600 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path><path d="M20 12H9"></path></svg>
            Kembali ke Daftar Revisi
        </a>
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Manajemen Mahasiswa</p>
            <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl"><?= $isEditMode ? 'Edit Data Revisi Proposal' : 'Tambah Data Revisi Proposal' ?></h1>
            <p class="mt-1 text-sm text-slate-500">Isi parameter formulir untuk mencatat atau memperbarui data revisi seminar proposal.</p>
        </div>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <form method="POST" action="<?= $escape($actionUrl) ?>" class="space-y-5">
            <?= Auth::csrfField() ?>

            <?php if (!$isEditMode): ?>
                <div>
                    <label for="tugas_akhir_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Tugas Akhir / Mahasiswa <span class="text-red-500">*</span>
                    </label>
                    <select id="tugas_akhir_id" name="tugas_akhir_id" required class="block w-full rounded-lg border border-slate-300 bg-white p-3 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="">-- Pilih Tugas Akhir Mahasiswa --</option>
                        <?php foreach ($taList as $t): ?>
                            <option value="<?= $escape($t['id']) ?>">
                                <?= $escape($t['nama_mahasiswa']) ?> (<?= $escape($t['nim']) ?>) — <?= $escape($t['judul']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div>
                    <label for="dosen_id" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                        Dosen Pembimbing <span class="text-red-500">*</span>
                    </label>
                    <select id="dosen_id" name="dosen_id" required class="block w-full rounded-lg border border-slate-300 bg-white p-3 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="">-- Pilih Dosen Pembimbing --</option>
                        <?php foreach ($dosenList as $d): ?>
                            <?php
                            $dName = trim((!empty($d['gelar_depan']) ? $d['gelar_depan'] . ' ' : '') . $d['nama_lengkap'] . (!empty($d['gelar_belakang']) ? ', ' . $d['gelar_belakang'] : ''));
                            ?>
                            <option value="<?= $escape($d['id']) ?>"><?= $escape($dName) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php else: ?>
                <div class="rounded-xl border border-slate-100 bg-slate-50 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mahasiswa:</p>
                    <p class="mt-0.5 text-sm font-bold text-slate-800"><?= $escape($rev['nama_mahasiswa'] ?? '-') ?> (<?= $escape($rev['nim'] ?? '-') ?>)</p>
                    <p class="mt-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Judul:</p>
                    <p class="mt-0.5 text-sm text-slate-700"><?= $escape($rev['judul_proposal'] ?? '-') ?></p>
                    <p class="mt-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen Pembimbing:</p>
                    <p class="mt-0.5 text-sm text-slate-700"><?= $escape($rev['dosen_lengkap'] ?? '-') ?></p>
                </div>
            <?php endif; ?>

            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                    Status Kelulusan Revisi <span class="text-red-500">*</span>
                </label>
                <select id="status" name="status" class="block w-full rounded-lg border border-slate-300 bg-white p-3 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="0" <?= empty($rev['status']) ? 'selected' : '' ?>>Belum Disetujui / Menunggu / Perlu Perbaikan</option>
                    <option value="1" <?= !empty($rev['status']) ? 'selected' : '' ?>>Diterima (Mahasiswa Lanjut ke Bimbingan Skripsi)</option>
                </select>
                <p class="mt-1 text-xs text-slate-500">Jika diatur ke "Diterima", status tugas akhir mahasiswa otomatis beralih ke <strong>bimbingan_skripsi</strong>.</p>
            </div>

            <div>
                <label for="deadline" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                    Batas Waktu (Deadline) <span class="text-red-500">*</span>
                </label>
                <input id="deadline" name="deadline" type="datetime-local" value="<?= $escape($deadlineVal) ?>" required class="block w-full rounded-lg border border-slate-300 bg-white p-3 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </div>

            <div>
                <label for="catatan" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                    Catatan Perubahan Mahasiswa
                </label>
                <textarea id="catatan" name="catatan" rows="3" placeholder="Poin-poin perubahan proposal..." class="block w-full rounded-lg border border-slate-300 bg-white p-3 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><?= $escape($rev['catatan'] ?? '') ?></textarea>
            </div>

            <div>
                <label for="catatan_dosen" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                    Catatan / Feedback Dosen Pembimbing
                </label>
                <textarea id="catatan_dosen" name="catatan_dosen" rows="3" placeholder="Catatan evaluasi pembimbing..." class="block w-full rounded-lg border border-slate-300 bg-white p-3 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><?= $escape($rev['catatan_dosen'] ?? '') ?></textarea>
            </div>

            <div>
                <label for="file_path" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
                    File Path Dokumen Revisi (S3 Key)
                </label>
                <input id="file_path" name="file_path" type="text" value="<?= $escape($rev['file_path'] ?? '') ?>" placeholder="mahasiswa/revisi-sempro/nama_file.pdf" class="block w-full rounded-lg border border-slate-300 bg-white p-3 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </div>

            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="<?= BASE_URL ?>/admin/sempro/revisi" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 shadow-sm hover:bg-slate-50">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-primaryhover">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                    <span>Simpan Data Revisi</span>
                </button>
            </div>
        </form>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
