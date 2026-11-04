<?php
$page = 'rubrik';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Komponen' : 'Tambah Komponen') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$val = static function (string $key, $default = '') use ($old): string {
    return (string) ($old[$key] ?? $default);
};
$default = $component ?? [];
$action = $isEdit
    ? BASE_URL . '/admin/rubrik/' . rawurlencode($rubrik['id']) . '/komponen/' . rawurlencode($component['id']) . '/update'
    : BASE_URL . '/admin/rubrik/' . rawurlencode($rubrik['id']) . '/komponen/store';
?>
<main>
    <h1><?= $isEdit ? 'Edit Komponen Penilaian' : 'Tambah Komponen Penilaian' ?></h1>
    <p>Rubrik: <?= htmlspecialchars($rubrik['nama']) ?></p>
    <p><a href="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode($rubrik['id']) ?>">Kembali ke rubrik</a></p>
    <?php if (!empty($errors)): ?><ul><?php foreach ($errors as $message): ?><li><?= htmlspecialchars($message) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form action="<?= $action ?>" method="post">
        <?= Auth::csrfField() ?>
        <p><label for="nama">Nama komponen</label>
            <input id="nama" name="nama" type="text" maxlength="150" required value="<?= htmlspecialchars($val('nama', $default['nama'] ?? '')) ?>"></p>
        <p><label for="bobot">Bobot</label>
            <input id="bobot" name="bobot" type="number" min="0" step="any" required value="<?= htmlspecialchars($val('bobot', $default['bobot'] ?? '')) ?>"></p>
        <p><label for="max_nilai">Nilai maksimum</label>
            <input id="max_nilai" name="max_nilai" type="number" min="1" step="1" required value="<?= htmlspecialchars($val('max_nilai', $default['max_nilai'] ?? '')) ?>"></p>
        <button type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Komponen' ?></button>
    </form>
</main>
