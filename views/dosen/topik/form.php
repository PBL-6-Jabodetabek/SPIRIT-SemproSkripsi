<?php
$page = 'dosen-topik';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Topik Penelitian' : 'Tambah Topik Penelitian') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$topic = is_array($topic ?? null) ? $topic : [];
$old = is_array($old ?? null) ? $old : [];
$academicYears = is_array($academicYears ?? null) ? $academicYears : [];
$val = static fn(string $key, $default = '') => $old[$key] ?? ($isEdit ? ($topic[$key] ?? $default) : $default);
$action = $isEdit ? BASE_URL . '/dosen/topik/' . rawurlencode((string) ($id ?? '')) . '/update' : BASE_URL . '/dosen/topik/store';
$inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
$labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-700';
$activeValue = $val('is_active', $topic['is_active'] ?? '1');
$isActive = in_array((string) $activeValue, ['1', 'true', 'on'], true);
?>

<main class="mx-auto max-w-4xl space-y-6 font-sans">
    <header class="flex items-start gap-3">
        <a href="<?= BASE_URL ?>/dosen/topik" class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 shadow-sm transition hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary/20" aria-label="Kembali ke daftar topik">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
        </a>
        <div class="pt-0.5">
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl"><?= $isEdit ? 'Edit Topik Penelitian' : 'Tambah Topik Penelitian' ?></h1>
            <p class="mt-1 text-sm text-slate-500"><?= $isEdit ? 'Perbarui informasi topik dan kuota mahasiswa.' : 'Lengkapi informasi topik penelitian yang akan Anda tawarkan.' ?></p>
        </div>
    </header>

    <?php if (!empty($errors)): ?>
        <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-sm">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm1-11a1 1 0 10-2 0v4a1 1 0 102 0V7zm-1 8a1.25 1.25 0 100-2.5A1.25 1.25 0 0010 15z" clip-rule="evenodd"/></svg>
                <div><p class="font-semibold">Periksa kembali data topik:</p><ul class="mt-1 list-inside list-disc space-y-1"><?php foreach ($errors as $error): ?><li><?= htmlspecialchars((string) $error) ?></li><?php endforeach; ?></ul></div>
            </div>
        </div>
    <?php endif; ?>

    <form action="<?= htmlspecialchars($action, ENT_QUOTES, 'UTF-8') ?>" method="post" class="space-y-5" autocomplete="off">
        <?= Auth::csrfField() ?>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-800">Informasi Topik</h2>
                <p class="mt-1 text-xs text-slate-500">Tuliskan judul dan gambaran singkat penelitian.</p>
            </div>
            <div class="grid grid-cols-1 gap-5 p-6">
                <div>
                    <label for="judul" class="<?= $labelClass ?>">Judul Topik <span class="text-red-500">*</span></label>
                    <input id="judul" name="judul" type="text" maxlength="255" required value="<?= htmlspecialchars((string) $val('judul')) ?>" placeholder="Masukkan judul topik penelitian" class="<?= $inputClass ?>">
                </div>
                <div>
                    <label for="uraian" class="<?= $labelClass ?>">Uraian / Deskripsi Singkat <span class="text-red-500">*</span></label>
                    <textarea id="uraian" name="uraian" rows="6" required placeholder="Jelaskan ruang lingkup, tujuan, atau fokus penelitian yang ditawarkan." class="<?= $inputClass ?> resize-y"><?= htmlspecialchars((string) $val('uraian')) ?></textarea>
                    <p class="mt-1.5 text-xs text-slate-400">Deskripsi ini membantu mahasiswa memahami fokus topik yang Anda tawarkan.</p>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-800">Pengaturan Kuota</h2>
                <p class="mt-1 text-xs text-slate-500">Tentukan jumlah mahasiswa yang dapat mengambil topik ini.</p>
            </div>
            <div class="grid grid-cols-1 gap-5 p-6 sm:grid-cols-2">
                <div>
                    <label for="kuota_min" class="<?= $labelClass ?>">Kuota Minimum <span class="text-red-500">*</span></label>
                    <input id="kuota_min" name="kuota_min" type="number" min="1" step="1" required value="<?= htmlspecialchars((string) $val('kuota_min', '1')) ?>" class="<?= $inputClass ?>">
                    <p class="mt-1.5 text-xs text-slate-400">Jumlah minimum anggota pada topik ini.</p>
                </div>
                <div>
                    <label for="kuota_max" class="<?= $labelClass ?>">Kuota Maksimum <span class="text-red-500">*</span></label>
                    <input id="kuota_max" name="kuota_max" type="number" min="1" step="1" required value="<?= htmlspecialchars((string) $val('kuota_max', '3')) ?>" class="<?= $inputClass ?>">
                    <?php if ($isEdit): ?><p class="mt-1.5 text-xs text-slate-400">Saat ini terisi <strong class="font-semibold text-slate-600"><?= (int) ($topic['kuota_terisi'] ?? 0) ?></strong> mahasiswa.</p><?php else: ?><p class="mt-1.5 text-xs text-slate-400">Jumlah maksimum mahasiswa pada topik ini.</p><?php endif; ?>
                </div>
            </div>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-base font-bold text-slate-800">Status &amp; Tahun Akademik</h2>
                <p class="mt-1 text-xs text-slate-500">Pilih periode akademik untuk topik ini dan atur ketersediaannya.</p>
            </div>
            <div class="space-y-5 p-6">
                <div>
                    <label for="tahun_akademik_id" class="<?= $labelClass ?>">Tahun Akademik <span class="text-red-500">*</span></label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" required class="<?= $inputClass ?>">
                        <option value="">Pilih tahun akademik</option>
                        <?php foreach ($academicYears as $year): ?>
                            <?php $yearId = (string) ($year['id'] ?? ''); ?>
                            <option value="<?= htmlspecialchars($yearId, ENT_QUOTES, 'UTF-8') ?>" <?= (string) $val('tahun_akademik_id') === $yearId ? 'selected' : '' ?>><?= htmlspecialchars(($year['tahun'] ?? '-') . ' / ' . ucfirst((string) ($year['semester'] ?? '-')) . (!empty($year['is_active']) ? ' (Aktif)' : '')) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flex flex-col gap-4 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <p class="text-sm font-semibold text-slate-800">Status Aktif</p>
                        <p class="mt-0.5 text-xs text-slate-500">Topik aktif dapat dilihat oleh mahasiswa.</p>
                    </div>
                    <label for="is_active" class="inline-flex cursor-pointer items-center gap-3 self-start sm:self-auto">
                        <span class="text-xs font-medium text-slate-600">Nonaktif</span>
                        <input type="hidden" name="is_active" value="0">
                        <input id="is_active" name="is_active" type="checkbox" value="1" <?= $isActive ? 'checked' : '' ?> class="h-5 w-5 rounded border-slate-300 text-primary focus:ring-2 focus:ring-primary/20">
                        <span class="text-xs font-semibold text-slate-700">Aktif</span>
                    </label>
                </div>
            </div>
        </section>

        <div class="flex flex-col-reverse gap-3 pb-2 sm:flex-row sm:justify-end">
            <a href="<?= BASE_URL ?>/dosen/topik" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</a>
            <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">Simpan Topik</button>
        </div>
    </form>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
