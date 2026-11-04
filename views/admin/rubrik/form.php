<?php
$page = 'rubrik';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Rubrik' : 'Tambah Rubrik') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$val = static function (string $key, $default = '') use ($old): string {
    return (string) ($old[$key] ?? $default);
};
$action = $isEdit ? BASE_URL . '/admin/rubrik/' . rawurlencode($rubrik['id']) . '/update' : BASE_URL . '/admin/rubrik/store';
?>
<main>
    <h1><?= $isEdit ? 'Edit Rubrik' : 'Tambah Rubrik' ?></h1>
    <p><a href="<?= BASE_URL ?>/admin/rubrik">Kembali ke daftar rubrik</a></p>
    <?php if (!empty($errors)): ?><ul><?php foreach ($errors as $message): ?><li><?= htmlspecialchars($message) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form action="<?= $action ?>" method="post">
        <?= Auth::csrfField() ?>
        <p>
            <label for="nama">Nama rubrik</label>
            <input id="nama" name="nama" type="text" maxlength="150" required value="<?= htmlspecialchars($val('nama', $isEdit ? $rubrik['nama'] : '')) ?>">
        </p>
        <p>
            <label for="tipe">Tipe penilaian</label>
            <?php $selectedType = $val('tipe', $isEdit ? $rubrik['tipe'] : 'sempro'); ?>
            <select id="tipe" name="tipe" required>
                <option value="sempro" <?= $selectedType === 'sempro' ? 'selected' : '' ?>>Sempro</option>
                <option value="skripsi" <?= $selectedType === 'skripsi' ? 'selected' : '' ?>>Skripsi</option>
            </select>
        </p>
        <p>
            <label for="tahun_akademik_id">Tahun akademik</label>
            <?php $selectedYear = $val('tahun_akademik_id', $isEdit ? $rubrik['tahun_akademik_id'] : ''); ?>
            <select id="tahun_akademik_id" name="tahun_akademik_id" required>
                <option value="">Pilih tahun akademik</option>
                <?php foreach ($academicYears as $year): ?>
                    <option value="<?= htmlspecialchars($year['id']) ?>" <?= $selectedYear === $year['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($year['tahun'] . ' / ' . $year['semester']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </p>
        <button type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Rubrik' ?></button>
    </form>
</main>
