<?php
$page = 'rubrik';
$title = 'Rubrik Penilaian - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
?>
<main>
    <h1>Rubrik Penilaian</h1>
    <?php if (!empty($success)): ?><p><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <p><a href="<?= BASE_URL ?>/admin/rubrik/create">Tambah Rubrik</a></p>
    <form action="<?= BASE_URL ?>/admin/rubrik" method="get">
        <label for="q">Cari rubrik</label>
        <input id="q" name="q" type="search" value="<?= htmlspecialchars($search ?? '') ?>">
        <button type="submit">Cari</button>
    </form>
    <table>
        <thead><tr><th>Nama</th><th>Tipe</th><th>Tahun Akademik</th><th>Komponen</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($rubrikList as $rubrik): ?>
            <tr>
                <td><?= htmlspecialchars($rubrik['nama']) ?></td>
                <td><?= htmlspecialchars(ucfirst($rubrik['tipe'])) ?></td>
                <td><?= htmlspecialchars($rubrik['tahun'] . ' / ' . $rubrik['semester']) ?></td>
                <td><?= (int) $rubrik['total_komponen'] ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode($rubrik['id']) ?>">Detail</a>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$rubrikList): ?><tr><td colspan="5">Belum ada rubrik penilaian.</td></tr><?php endif; ?>
        </tbody>
    </table>
</main>
