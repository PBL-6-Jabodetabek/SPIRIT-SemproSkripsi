<?php
$page = 'topik';
$isEdit = !empty($isEdit);
$topik = is_array($topik ?? null) ? $topik : [];
$old = is_array($old ?? null) ? $old : [];
$title = ($isEdit ? 'Edit Topik Dosen' : 'Tambah Topik Dosen') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$val = static fn(string $key, $default = '') => $old[$key] ?? ($isEdit ? ($topik[$key] ?? $default) : $default);
$topikId = (string) ($id ?? $topik['id'] ?? '');
$actionUrl = $isEdit
    ? BASE_URL . '/admin/dosen/topik/' . rawurlencode($topikId) . '/update'
    : BASE_URL . '/admin/dosen/topik/store';
$inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
$errors = is_array($errors ?? null) ? $errors : [];
?>

<div class="mx-auto max-w-4xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a href="<?= BASE_URL ?>/admin/dosen/topik" class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-300" aria-label="Kembali ke daftar topik">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 5l-7 7 7 7"/></svg>
            </a>
            <div>
                <h1 class="text-xl font-bold leading-tight tracking-tight text-slate-800"><?= $isEdit ? 'Edit Topik Dosen' : 'Tambah Topik Dosen' ?></h1>
                <p class="mt-0.5 text-sm text-slate-500"><?= $isEdit ? 'Perbarui informasi topik penelitian dan kuotanya.' : 'Isi informasi topik penelitian yang akan ditawarkan.' ?></p>
            </div>
        </div>
    </header>

    <?php if ($errors): ?>
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-sm">
            <div class="flex items-start gap-2.5">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v4a1 1 0 102 0V7zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 15z" clip-rule="evenodd"/></svg>
                <div><p class="mb-1 font-bold">Periksa kembali data berikut:</p><ul class="list-inside list-disc space-y-1 text-xs"><?php foreach ($errors as $errorMessage): ?><li><?= htmlspecialchars((string) $errorMessage) ?></li><?php endforeach; ?></ul></div>
            </div>
        </div>
    <?php endif; ?>

    <form action="<?= htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8') ?>" method="POST" class="space-y-6">
        <?= Auth::csrfField() ?>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-sm font-bold text-slate-800">Informasi Topik</h2>
                <p class="mt-1 text-xs text-slate-500">Judul dan ringkasan topik penelitian.</p>
            </div>
            <div class="grid grid-cols-1 gap-6 p-6">
                <div class="flex flex-col gap-1.5">
                    <label for="judul" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Judul Topik <span class="text-red-500">*</span></label>
                    <input id="judul" name="judul" type="text" maxlength="255" required value="<?= htmlspecialchars((string) $val('judul')) ?>" placeholder="Contoh: Sistem Informasi Manajemen Akademik" class="<?= $inputClass ?>">
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="uraian" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Uraian / Deskripsi <span class="text-red-500">*</span></label>
                    <textarea id="uraian" name="uraian" rows="6" required placeholder="Jelaskan ruang lingkup dan gambaran singkat topik penelitian." class="<?= $inputClass ?> resize-y"><?= htmlspecialchars((string) $val('uraian')) ?></textarea>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-sm font-bold text-slate-800">Dosen &amp; Tahun Akademik</h2>
                <p class="mt-1 text-xs text-slate-500">Tentukan pemilik topik dan periode penawarannya.</p>
            </div>
            <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="dosen_id" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Dosen <span class="text-red-500">*</span></label>
                    <select id="dosen_id" name="dosen_id" required class="<?= $inputClass ?>">
                        <option value="">Pilih dosen</option>
                        <?php foreach ($dosenList ?? [] as $dosen): ?>
                            <?php $lecturerName = trim((!empty($dosen['gelar_depan']) ? $dosen['gelar_depan'] . ' ' : '') . ($dosen['nama_lengkap'] ?? '') . (!empty($dosen['gelar_belakang']) ? ', ' . $dosen['gelar_belakang'] : '')); ?>
                            <option value="<?= htmlspecialchars((string) $dosen['id'], ENT_QUOTES, 'UTF-8') ?>" <?= (string) $val('dosen_id') === (string) $dosen['id'] ? 'selected' : '' ?>><?= htmlspecialchars($lecturerName) ?><?= !empty($dosen['nama_prodi']) ? ' · ' . htmlspecialchars((string) $dosen['nama_prodi']) : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="tahun_akademik_id" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Tahun Akademik <span class="text-red-500">*</span></label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" required class="<?= $inputClass ?>">
                        <option value="">Pilih tahun akademik</option>
                        <?php foreach ($tahunAkademikList ?? [] as $academicYear): ?>
                            <?php $yearLabel = (string) $academicYear['tahun'] . '/' . ((int) $academicYear['tahun'] + 1) . ' · ' . ucfirst((string) $academicYear['semester']) . (!empty($academicYear['is_active']) ? ' (Aktif)' : ''); ?>
                            <option value="<?= htmlspecialchars((string) $academicYear['id'], ENT_QUOTES, 'UTF-8') ?>" <?= (string) $val('tahun_akademik_id') === (string) $academicYear['id'] ? 'selected' : '' ?>><?= htmlspecialchars($yearLabel) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-sm font-bold text-slate-800">Pengaturan Kuota</h2>
                <p class="mt-1 text-xs text-slate-500">Tetapkan rentang jumlah mahasiswa yang dapat mengambil topik.</p>
            </div>
            <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="kuota_min" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Kuota Minimum <span class="text-red-500">*</span></label>
                    <input id="kuota_min" name="kuota_min" type="number" min="1" step="1" required value="<?= htmlspecialchars((string) $val('kuota_min', '1')) ?>" class="<?= $inputClass ?>">
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="kuota_max" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Kuota Maksimum <span class="text-red-500">*</span></label>
                    <input id="kuota_max" name="kuota_max" type="number" min="1" step="1" required value="<?= htmlspecialchars((string) $val('kuota_max', '3')) ?>" class="<?= $inputClass ?>">
                </div>
            </div>
        </section>

        <div class="flex items-center justify-end gap-3 pb-2">
            <a href="<?= BASE_URL ?>/admin/dosen/topik" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</a>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-primary px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Topik' ?></button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
