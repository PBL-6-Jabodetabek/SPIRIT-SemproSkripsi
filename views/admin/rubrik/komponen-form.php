<?php
$page = 'rubrik';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Komponen' : 'Tambah Komponen') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$val = static function (string $key, $default = '') use ($old): string {
    return (string) ($old[$key] ?? $default);
};
$default = $component ?? [];
$isSempro = $rubrik['tipe'] === 'sempro';
$componentWeight = (float) ($default['bobot'] ?? 0) * 100;
$weightUsed = (float) ($bobotTotal ?? 0) - ($isEdit ? $componentWeight : 0);
$remainingWeight = max(0, 100 - $weightUsed);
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
        <?php if ($isSempro): ?>
            <p><label for="nama">Nama komponen</label>
                <input id="nama" name="nama" type="text" maxlength="150" required value="<?= htmlspecialchars($val('nama', $default['nama'] ?? '')) ?>"></p>
            <p class="text-sm text-slate-500">Bobot dibagi rata otomatis dan tidak digunakan untuk rubrik Sempro.</p>
        <?php else: ?>
            <div class="grid grid-cols-1 md:grid-cols-[minmax(0,1fr)_12rem] gap-4">
                <p><label for="nama">Nama komponen</label>
                    <input id="nama" name="nama" type="text" maxlength="150" required value="<?= htmlspecialchars($val('nama', $default['nama'] ?? '')) ?>"></p>
                <p><label for="bobot">Bobot (%)</label>
                    <input id="bobot" name="bobot" type="number" min="0.01" max="<?= htmlspecialchars((string) $remainingWeight) ?>" step="0.01" required value="<?= htmlspecialchars($val('bobot', $isEdit ? (string) $componentWeight : '')) ?>">
                    <small>Total saat ini <?= number_format((float) ($bobotTotal ?? 0), 2) ?>%; tersedia <?= number_format($remainingWeight, 2) ?>%.</small></p>
            </div>
        <?php endif; ?>
        <button type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Komponen' ?></button>
    </form>
</main>
