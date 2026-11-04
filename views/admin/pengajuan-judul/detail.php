<?php
$page = 'pengajuan-judul';
$title = 'Detail Pengajuan Judul - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$references = json_decode($pengajuan['sumber_referensi_json'] ?? '[]', true);
$referenceText = json_encode($references, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
?>
<main>
    <p><a href="<?= BASE_URL ?>/admin/pengajuan-judul">Kembali ke daftar pengajuan</a></p>
    <?php if (!empty($success)): ?><p><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <h1><?= htmlspecialchars($pengajuan['judul']) ?></h1>
    <p><a href="<?= BASE_URL ?>/admin/pengajuan-judul/<?= rawurlencode($pengajuan['id']) ?>/edit">Edit pengajuan</a></p>
    <form action="<?= BASE_URL ?>/admin/pengajuan-judul/<?= rawurlencode($pengajuan['id']) ?>/delete" method="post">
        <?= Auth::csrfField() ?>
        <button type="submit">Hapus pengajuan</button>
    </form>
    <dl>
        <dt>Mahasiswa</dt><dd><?= htmlspecialchars(($pengajuan['mahasiswa_nama'] ?? 'Mahasiswa tidak tersedia') . (!empty($pengajuan['nim']) ? ' (' . $pengajuan['nim'] . ')' : '')) ?></dd>
        <dt>Topik dosen</dt><dd><?= htmlspecialchars($pengajuan['topik_dosen_judul'] ?? 'Topik tidak tersedia') ?></dd>
        <dt>Jenis</dt><dd><?= htmlspecialchars(ucwords(str_replace('_', ' ', $pengajuan['type']))) ?></dd>
        <dt>Dosen pembimbing</dt><dd><?= htmlspecialchars($pengajuan['pembimbing_nama'] ?? 'Belum ditentukan') ?></dd>
        <dt>Tahun akademik</dt><dd><?= htmlspecialchars(isset($pengajuan['tahun']) ? $pengajuan['tahun'] . ' / ' . $pengajuan['semester'] : '-') ?></dd>
        <dt>Status</dt><dd><?= htmlspecialchars($pengajuan['status']) ?></dd>
        <dt>Subjudul</dt><dd><?= htmlspecialchars($pengajuan['sub_judul']) ?></dd>
        <dt>Abstrak</dt><dd><?= nl2br(htmlspecialchars($pengajuan['abstrak'])) ?></dd>
        <dt>Studi kasus</dt><dd><?= nl2br(htmlspecialchars($pengajuan['studi_kasus'])) ?></dd>
        <dt>Sumber referensi</dt><dd><pre><?= htmlspecialchars($referenceText ?: '[]') ?></pre></dd>
    </dl>
</main>
