<?php
$page = 'verifikasi-berkas';
$isEdit = !empty($isEdit);
$mahasiswa = is_array($mahasiswa ?? null) ? $mahasiswa : null;
$id = (string) ($mahasiswa['id'] ?? '');
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/verifikasi'), '/');
$title = ($isEdit ? 'Edit Sertifikat Mahasiswa' : 'Tambah Sertifikat Mahasiswa') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$mahasiswaOptions = is_array($mahasiswaOptions ?? null) ? $mahasiswaOptions : [];
$errors = is_array($errors ?? null) ? $errors : [];
$old = is_array($old ?? null) ? $old : [];

$selectedMahasiswaId = (string) ($old['mahasiswa_id'] ?? ($mahasiswa['id'] ?? ''));
$selectedInitialStatus = (string) ($old['initial_status'] ?? 'menunggu');
$existingCerts = is_array($mahasiswa['sertifikat_list'] ?? null) ? $mahasiswa['sertifikat_list'] : [];
$oldHapus = isset($old['hapus_sertifikat']) && is_array($old['hapus_sertifikat']) ? $old['hapus_sertifikat'] : [];
$oldCertStatus = isset($old['cert_status']) && is_array($old['cert_status']) ? $old['cert_status'] : [];

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<div class="mx-auto max-w-3xl space-y-6 font-sans">
    <!-- Navigasi Kembali -->
    <header class="flex flex-col gap-4 pb-2 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL . $baseRoute . ($isEdit && $id !== '' ? '/' . urlencode($id) : '') ?>" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Kembali</span>
        </a>
    </header>

    <!-- Flash Notifications -->
    <?php if (!empty($error)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
            </svg>
            <span><?= $escape($error) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-sm" role="alert">
            <p class="mb-2 font-semibold">Data belum dapat disimpan:</p>
            <ul class="list-inside list-disc space-y-1">
                <?php foreach ($errors as $err): ?>
                    <li><?= $escape($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Form Section -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 border-b border-slate-100 pb-4">
            <h1 class="text-xl font-bold tracking-tight text-slate-800">
                <?= $isEdit ? 'Edit Sertifikat Mahasiswa' : 'Tambah Sertifikat Mahasiswa' ?>
            </h1>
            <p class="mt-1 text-sm text-slate-500">
                <?= $isEdit ? 'Kelola berkas sertifikat yang tersimpan, ubah status verifikasi, atau unggah berkas tambahan.' : 'Pilih mahasiswa dan unggah berkas sertifikat akademik atau kompetensi.' ?>
            </p>
        </div>

        <form action="<?= BASE_URL . $baseRoute . ($isEdit ? '/' . urlencode($id) . '/update' : '/store') ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
            <?= Auth::csrfField() ?>

            <?php if ($isEdit && $mahasiswa !== null): ?>
                <!-- Informasi Mahasiswa (Read-only saat edit) -->
                <div class="space-y-1 rounded-xl border border-slate-200 bg-slate-50 p-4">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</p>
                    <p class="text-base font-bold text-slate-800">
                        <?= $escape($mahasiswa['nama_lengkap'] ?? '-') ?>
                        <span class="text-xs font-normal text-slate-500">(NIM: <?= $escape($mahasiswa['nim'] ?? '-') ?>)</span>
                    </p>
                    <p class="text-xs text-slate-500">
                        <?= $escape($mahasiswa['nama_prodi'] ?? '-') ?>
                        <?= !empty($mahasiswa['kelas']) ? ' · ' . $escape($mahasiswa['kelas']) : '' ?>
                    </p>
                </div>

                <?php if (!empty($existingCerts)): ?>
                    <div class="space-y-3">
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-700">Sertifikat Tersimpan (<?= count($existingCerts) ?> berkas)</p>
                        <div class="space-y-3">
                            <?php foreach ($existingCerts as $index => $cert): ?>
                                <?php
                                $certKey = (string) ($cert['key'] ?? '');
                                $currentCertStatus = (string) ($oldCertStatus[$certKey] ?? ($cert['status'] ?? 'menunggu'));
                                $isCheckedRemove = in_array($certKey, $oldHapus, true);
                                ?>
                                <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3">
                                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="min-w-0 flex-1">
                                            <p class="truncate text-sm font-semibold text-slate-800" title="<?= $escape($cert['name'] ?? 'Sertifikat') ?>">
                                                #<?= $index + 1 ?> · <?= $escape($cert['name'] ?? 'Sertifikat') ?>
                                            </p>
                                            <?php if (!empty($cert['size'])): ?>
                                                <p class="text-xs text-slate-400 mt-0.5"><?= round(((int) $cert['size']) / 1024, 1) ?> KB</p>
                                            <?php endif; ?>
                                        </div>
                                        <?php if (!empty($cert['url'])): ?>
                                            <a href="<?= $escape($cert['url']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 self-start rounded-lg border border-slate-300 bg-white px-2.5 py-1 text-xs font-semibold text-primary hover:bg-slate-50">
                                                Buka File
                                            </a>
                                        <?php endif; ?>
                                    </div>

                                    <div class="grid grid-cols-1 gap-3 border-t border-slate-200/70 pt-3 sm:grid-cols-2 sm:items-center">
                                        <div>
                                            <label class="block text-2xs font-bold uppercase tracking-wider text-slate-500 mb-1">Status Verifikasi</label>
                                            <select name="cert_status[<?= $escape($certKey) ?>]" data-searchable="false" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                                                <option value="menunggu" <?= $currentCertStatus === 'menunggu' ? 'selected' : '' ?>>Menunggu Validasi</option>
                                                <option value="valid" <?= $currentCertStatus === 'valid' ? 'selected' : '' ?>>Valid (Diterima)</option>
                                                <option value="tidak_valid" <?= $currentCertStatus === 'tidak_valid' ? 'selected' : '' ?>>Tidak Valid (Ditolak)</option>
                                            </select>
                                        </div>
                                        <div class="flex items-center sm:justify-end sm:pt-4">
                                            <label class="inline-flex cursor-pointer items-center gap-2 text-xs font-semibold text-red-600 hover:text-red-700">
                                                <input type="checkbox" name="hapus_sertifikat[]" value="<?= $escape($certKey) ?>" <?= $isCheckedRemove ? 'checked' : '' ?> class="h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-500">
                                                <span>Hapus berkas ini</span>
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            <?php else: ?>
                <!-- Dropdown Pilih Mahasiswa -->
                <div>
                    <label for="mahasiswa_id" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">
                        Pilih Mahasiswa <span class="text-red-500">*</span>
                    </label>
                    <select id="mahasiswa_id" name="mahasiswa_id" required class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="">-- Pilih Mahasiswa --</option>
                        <?php foreach ($mahasiswaOptions as $opt): ?>
                            <?php
                            $optCount = (int) ($opt['cert_count'] ?? 0);
                            $optNote = $optCount > 0 ? $optCount . ' berkas tersimpan' : 'Belum ada berkas';
                            ?>
                            <option value="<?= $escape($opt['id']) ?>" <?= $selectedMahasiswaId === (string) $opt['id'] ? 'selected' : '' ?>>
                                <?= $escape($opt['nama_lengkap']) ?> (<?= $escape($opt['nim']) ?>) - <?= $escape($opt['nama_prodi'] ?? '-') ?> [<?= $optNote ?>]
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <!-- Status Awal untuk Berkas Baru -->
            <div>
                <label for="initial_status" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">
                    Status Verifikasi Berkas Baru
                </label>
                <select id="initial_status" name="initial_status" data-searchable="false" class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="menunggu" <?= $selectedInitialStatus === 'menunggu' ? 'selected' : '' ?>>Menunggu Validasi Admin</option>
                    <option value="valid" <?= $selectedInitialStatus === 'valid' ? 'selected' : '' ?>>Langsung Terima (Valid)</option>
                </select>
            </div>

            <!-- Upload Sertifikat Baru -->
            <div>
                <label for="sertifikat" class="mb-1.5 block text-xs font-bold uppercase tracking-wider text-slate-700">
                    <?= $isEdit ? 'Unggah Sertifikat Tambahan (Opsional)' : 'Unggah Berkas Sertifikat' ?>
                    <?php if (!$isEdit): ?><span class="text-red-500">*</span><?php endif; ?>
                </label>
                <input
                    type="file"
                    id="sertifikat"
                    name="sertifikat[]"
                    multiple
                    accept=".pdf,image/jpeg,image/png,image/webp"
                    <?= !$isEdit ? 'required' : '' ?>
                    class="w-full cursor-pointer rounded-xl border border-slate-300 bg-white text-sm text-slate-500 file:mr-4 file:cursor-pointer file:rounded-lg file:border-0 file:bg-primary/10 file:px-4 file:py-2.5 file:text-xs file:font-semibold file:text-primary hover:file:bg-primary/20 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                >
                <p class="mt-1.5 text-xs text-slate-400">
                    Bisa memilih lebih dari 1 file sekaligus. Format yang diperbolehkan: PDF, JPG, PNG, atau WEBP. Maksimal 10MB per file.
                </p>
            </div>

            <!-- Tombol Aksi -->
            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="<?= BASE_URL . $baseRoute . ($isEdit && $id !== '' ? '/' . urlencode($id) : '') ?>" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Sertifikat' ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
