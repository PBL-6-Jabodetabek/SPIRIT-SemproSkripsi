<?php
$page = 'dosen-topik';
$title = 'Detail Topik Dosen - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
?>
<main>
    <div><a href="<?= BASE_URL ?>/dosen/topik">Kembali ke topik saya</a><a href="<?= BASE_URL ?>/dosen/topik/<?= rawurlencode($topic['id']) ?>/edit">Edit Topik</a></div>
    <?php if (!empty($success)): ?><p role="status"><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p role="alert"><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <section>
        <h1><?= htmlspecialchars($topic['judul']) ?></h1>
        <p><?= htmlspecialchars($topic['uraian']) ?></p>
        <dl><div><dt>Tahun Akademik</dt><dd><?= htmlspecialchars($topic['tahun'] . ' / ' . $topic['semester']) ?></dd></div><div><dt>Kuota</dt><dd><?= (int) $topic['kuota_min'] ?>–<?= (int) $topic['kuota_max'] ?></dd></div><div><dt>Kuota Terisi</dt><dd><?= (int) $topic['kuota_terisi'] ?> / <?= (int) $topic['kuota_max'] ?> mahasiswa</dd></div><div><dt>Dibuat</dt><dd><?= htmlspecialchars($topic['created_at']) ?></dd></div></dl>
        <form action="<?= BASE_URL ?>/dosen/topik/<?= rawurlencode($topic['id']) ?>/delete" method="post" onsubmit="return confirm('Hapus topik ini?')"><?= Auth::csrfField() ?><button type="submit">Hapus Topik</button></form>
    </section>
    <?php if (!empty($topic['mahasiswa_topik'])): ?>
    <section>
        <div><h2>Mahasiswa pada Topik Ini</h2><p><?= count($topic['mahasiswa_topik']) ?> mahasiswa tercatat</p></div>
        <ul>
            <?php foreach ($topic['mahasiswa_topik'] as $student): ?>
                <li><div><p><?= htmlspecialchars($student['nama_lengkap']) ?></p><p>NIM <?= htmlspecialchars($student['nim']) ?><?= !empty($student['kelas']) ? ' · ' . htmlspecialchars($student['kelas']) : '' ?></p></div><?php if (!empty($student['nama_prodi'])): ?><span><?= htmlspecialchars($student['nama_prodi']) ?></span><?php endif; ?></li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php endif; ?>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
