<?php
$page = 'dosen-topik';
$title = 'Topik Dosen Saya - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
?>
<main>
    <header>
        <div><h1>Topik Dosen Saya</h1><p>Kelola topik penelitian milik Anda.</p></div>
        <a href="<?= BASE_URL ?>/dosen/topik/create">Tambah Topik</a>
    </header>
    <?php if (!empty($success)): ?><p role="status"><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <div>
        <table>
            <thead><tr><th>Judul Topik</th><th>Tahun Akademik</th><th>Uraian</th><th>Kuota</th><th>Kuota Terisi</th><th>Aksi</th></tr></thead>
            <tbody>
            <?php foreach ($topics as $topic): ?>
                <tr><td><?= htmlspecialchars($topic['judul']) ?></td><td><?= htmlspecialchars($topic['tahun'] . ' / ' . $topic['semester']) ?></td><td><span><?= htmlspecialchars($topic['uraian']) ?></span></td><td><?= (int) $topic['kuota_min'] ?>–<?= (int) $topic['kuota_max'] ?></td><td><?= (int) $topic['kuota_terisi'] ?> / <?= (int) $topic['kuota_max'] ?></td><td><div><a href="<?= BASE_URL ?>/dosen/topik/<?= rawurlencode($topic['id']) ?>">Detail</a><a href="<?= BASE_URL ?>/dosen/topik/<?= rawurlencode($topic['id']) ?>/edit">Edit</a><form action="<?= BASE_URL ?>/dosen/topik/<?= rawurlencode($topic['id']) ?>/delete" method="post" onsubmit="return confirm('Hapus topik ini?')"><?= Auth::csrfField() ?><button type="submit">Hapus</button></form></div></td></tr>
            <?php endforeach; ?>
            <?php if (!$topics): ?><tr><td colspan="6">Anda belum memiliki topik dosen.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
