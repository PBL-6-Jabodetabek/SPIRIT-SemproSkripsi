<?php
$page   = 'lokasi';
$isEdit = !empty($isEdit);
$title  = ($isEdit ? 'Edit Lokasi' : 'Tambah Lokasi') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$lokasi = $lokasi ?? [];
$old    = $old ?? [];
$errors = $errors ?? [];

$valGedung = $old['gedung'] ?? ($isEdit ? ($lokasi['gedung'] ?? '') : '');
$valRuangan = $old['ruangan'] ?? ($isEdit ? ($lokasi['ruangan'] ?? '') : '');
$valJenis = strtolower((string)($old['jenis_pelaksanaan'] ?? ($isEdit ? ($lokasi['jenis_pelaksanaan'] ?? 'daring') : 'daring')));
$valLink = $old['link'] ?? ($isEdit ? ($lokasi['link'] ?? '') : '');

$actionUrl = $isEdit
    ? BASE_URL . '/admin/lokasi/' . urlencode((string)($id ?? ($lokasi['id'] ?? ''))) . '/update'
    : BASE_URL . '/admin/lokasi/store';

$inputClass = 'block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition';
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <!-- Header halaman -->
    <div class="flex items-center gap-3">
        <a href="<?= BASE_URL ?>/admin/lokasi" class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300" aria-label="Kembali ke daftar lokasi">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M19 12H5M12 5l-7 7 7 7"></path></svg>
        </a>
        <div>
            <h1 class="text-xl font-bold text-slate-800 leading-tight"><?= $isEdit ? 'Edit Lokasi' : 'Tambah Lokasi' ?></h1>
            <p class="text-sm text-slate-500 mt-0.5"><?= $isEdit ? 'Perbarui informasi lokasi seminar atau sidang.' : 'Lengkapi informasi lokasi seminar atau sidang.' ?></p>
        </div>
    </div>

    <!-- Error Alerts -->
    <?php if (!empty($errors)): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm" role="alert">
            <div class="flex items-start gap-2.5">
                <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                </svg>
                <div class="flex-1">
                    <p class="font-bold mb-1">Terjadi kesalahan pada pengisian form:</p>
                    <ul class="list-disc list-inside space-y-1 text-xs">
                        <?php foreach ($errors as $err): ?>
                            <li><?= htmlspecialchars($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Form lokasi -->
    <form action="<?= $actionUrl ?>" method="POST" class="space-y-6">
        <?= Auth::csrfField() ?>

        <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-800">Informasi Lokasi</h2>
                <p class="text-xs text-slate-500 mt-1">Masukkan informasi gedung, ruangan, dan jenis pelaksanaan.</p>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="flex flex-col gap-1.5">
                    <label for="gedung" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Gedung <span class="text-red-500">*</span></label>
                    <input type="text" id="gedung" name="gedung" maxlength="50" value="<?= htmlspecialchars($valGedung) ?>" placeholder="Contoh: Gedung TIK" required class="<?= $inputClass ?>">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="ruangan" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Ruangan <span class="text-red-500">*</span></label>
                    <input type="text" id="ruangan" name="ruangan" maxlength="50" value="<?= htmlspecialchars($valRuangan) ?>" placeholder="Contoh: Ruang Sidang 301" required class="<?= $inputClass ?>">
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="jenis_pelaksanaan" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Jenis Pelaksanaan <span class="text-red-500">*</span></label>
                    <select id="jenis_pelaksanaan" name="jenis_pelaksanaan" required class="<?= $inputClass ?>">
                        <option value="">Pilih jenis pelaksanaan</option>
                        <option value="daring" <?= $valJenis === 'daring' ? 'selected' : '' ?>>Daring (Online)</option>
                        <option value="luring" <?= $valJenis === 'luring' ? 'selected' : '' ?>>Luring (Offline / Tatap Muka)</option>
                    </select>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="link" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Link Rapat / Keterangan <span class="text-slate-400 normal-case tracking-normal font-medium">(Wajib jika Daring)</span></label>
                    <input type="text" id="link" name="link" value="<?= htmlspecialchars($valLink) ?>" placeholder="Contoh: https://meet.google.com/xyz-abcd-efg" class="<?= $inputClass ?>">
                </div>
            </div>
        </section>

        <!-- Aksi form -->
        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pb-2">
            <a href="<?= BASE_URL ?>/admin/lokasi" class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:border-slate-400 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</a>
            <button type="submit" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white font-semibold text-sm px-6 py-2.5 rounded-lg shadow-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-primary/50">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline></svg>
                <span><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Data' ?></span>
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
