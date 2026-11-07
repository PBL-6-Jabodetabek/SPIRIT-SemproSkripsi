<?php
$page = 'dosen-topik';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Topik Dosen' : 'Tambah Topik Dosen') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$val = static fn(string $key, $default = '') => $old[$key] ?? ($isEdit ? ($topic[$key] ?? $default) : $default);
$action = $isEdit ? BASE_URL . '/dosen/topik/' . rawurlencode($id) . '/update' : BASE_URL . '/dosen/topik/store';
$control = 'block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
?>
<main>
    <a href="<?= BASE_URL ?>/dosen/topik">Kembali ke topik saya</a>
    <h1><?= $isEdit ? 'Edit Topik Dosen' : 'Tambah Topik Dosen' ?></h1>
    <?php if (!empty($errors)): ?><div role="alert"><ul><?php foreach ($errors as $error): ?><li><?= htmlspecialchars($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <form action="<?= $action ?>" method="post">
        <?= Auth::csrfField() ?>
        <div><label for="judul">Judul Topik *</label><input id="judul" name="judul" maxlength="255" required value="<?= htmlspecialchars((string) $val('judul')) ?>"></div>
        <div><label for="uraian">Uraian *</label><textarea id="uraian" name="uraian" rows="6" required><?= htmlspecialchars((string) $val('uraian')) ?></textarea></div>
        <div><label for="tahun_akademik_id">Tahun Akademik *</label><select id="tahun_akademik_id" name="tahun_akademik_id" required><option value="">Pilih tahun akademik</option><?php foreach ($academicYears as $year): ?><option value="<?= htmlspecialchars($year['id']) ?>" <?= (string) $val('tahun_akademik_id') === (string) $year['id'] ? 'selected' : '' ?>><?= htmlspecialchars($year['tahun'] . ' / ' . $year['semester'] . (!empty($year['is_active']) ? ' (Aktif)' : '')) ?></option><?php endforeach; ?></select></div>
        <div><div><label for="kuota_min">Kuota Minimum *</label><input type="number" min="1" id="kuota_min" name="kuota_min" required value="<?= htmlspecialchars((string) $val('kuota_min', '1')) ?>"></div><div><label for="kuota_max">Kuota Maksimum *</label><input type="number" min="1" id="kuota_max" name="kuota_max" required value="<?= htmlspecialchars((string) $val('kuota_max', '3')) ?>"></div></div>
        <?php if ($isEdit): ?><p>Kuota saat ini terisi <?= (int) ($topic['kuota_terisi'] ?? 0) ?> mahasiswa.</p><?php endif; ?>
        <div><a href="<?= BASE_URL ?>/dosen/topik">Batal</a><button type="submit">Simpan</button></div>
    </form>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
