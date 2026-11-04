<?php
$page = 'rubrik';
$title = 'Detail Rubrik - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
?>
<main>
    <p><a href="<?= BASE_URL ?>/admin/rubrik">Kembali ke daftar rubrik</a></p>
    <?php if (!empty($success)): ?><p><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <h1><?= htmlspecialchars($rubrik['nama']) ?></h1>
    <dl>
        <dt>Tipe</dt><dd><?= htmlspecialchars(ucfirst($rubrik['tipe'])) ?></dd>
        <dt>Tahun akademik</dt><dd><?= htmlspecialchars($rubrik['tahun'] . ' / ' . $rubrik['semester']) ?></dd>
    </dl>
    <p><a href="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode($rubrik['id']) ?>/edit">Edit Rubrik</a></p>
    <form action="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode($rubrik['id']) ?>/delete" method="post">
        <?= Auth::csrfField() ?>
        <button type="submit">Hapus Rubrik</button>
    </form>
    <h2>Komponen Penilaian</h2>
    <p><a href="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode($rubrik['id']) ?>/komponen/create">Tambah Komponen</a></p>
    <table>
        <thead><tr><th>Nama</th><th>Bobot</th><th>Nilai Maksimum</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($components as $component): ?>
            <tr>
                <td><?= htmlspecialchars($component['nama']) ?></td>
                <td><?= htmlspecialchars((string) $component['bobot']) ?></td>
                <td><?= (int) $component['max_nilai'] ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode($rubrik['id']) ?>/komponen/<?= rawurlencode($component['id']) ?>/edit">Edit</a>
                    <form action="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode($rubrik['id']) ?>/komponen/<?= rawurlencode($component['id']) ?>/delete" method="post">
                        <?= Auth::csrfField() ?>
                        <button type="submit">Hapus</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$components): ?><tr><td colspan="4">Belum ada komponen penilaian.</td></tr><?php endif; ?>
        </tbody>
    </table>
</main>
