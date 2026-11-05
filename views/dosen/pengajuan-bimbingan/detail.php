<?php
$page = 'pengajuan-bimbingan';
$title = 'Detail Pengajuan Pembimbing - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$references = json_decode((string) ($request['sumber_referensi_json'] ?? '[]'), true);
if (!is_array($references)) $references = [];
$references = array_values(array_filter($references, 'is_scalar'));
?>
<main>
    <p><a href="<?= BASE_URL ?>/dosen/pengajuan-bimbingan">Kembali ke daftar</a></p>
    <h1>Detail Pengajuan Mahasiswa</h1>
    <dl>
        <dt>Nama mahasiswa</dt><dd><?= htmlspecialchars($request['mahasiswa_nama']) ?></dd>
        <dt>NIM</dt><dd><?= htmlspecialchars($request['nim']) ?></dd>
        <dt>Email</dt><dd><?= htmlspecialchars($request['email']) ?></dd>
        <dt>Program studi</dt><dd><?= htmlspecialchars($request['nama_prodi'] ?? '-') ?></dd>
        <dt>Kelas</dt><dd><?= htmlspecialchars($request['kelas'] ?? '-') ?></dd>
        <dt>Jenis pengajuan</dt><dd><?= $request['type'] === 'topik_dosen' ? 'Topik dosen' : 'Topik sendiri' ?></dd>
        <dt>Topik dosen</dt><dd><?= htmlspecialchars($request['topik_dosen_judul'] ?? 'Tidak memilih topik dosen') ?></dd>
        <dt>Judul</dt><dd><?= htmlspecialchars($request['judul']) ?></dd>
        <dt>Subjudul</dt><dd><?= htmlspecialchars($request['sub_judul'] ?? '') ?></dd>
        <dt>Abstrak</dt><dd><?= nl2br(htmlspecialchars($request['abstrak'])) ?></dd>
        <dt>Status tugas akhir</dt><dd><?= htmlspecialchars($request['status']) ?></dd>
        <dt>Tanggal pengajuan</dt><dd><?= htmlspecialchars($request['created_at']) ?></dd>
    </dl>
    <h2>Sumber Referensi</h2>
    <?php if ($references): ?><ol><?php foreach ($references as $reference): ?><li><?= htmlspecialchars((string) $reference) ?></li><?php endforeach; ?></ol><?php else: ?><p>Tidak ada sumber referensi.</p><?php endif; ?>
    <h2>Urutan dosen pembimbing yang diajukan</h2>
    <ol><?php foreach ($request['pembimbing_diajukan'] as $advisor): ?><li>Prioritas <?= (int) $advisor['urutan'] ?>: <?= htmlspecialchars($advisor['nama_lengkap']) ?> (<?= htmlspecialchars($advisor['status']) ?>)</li><?php endforeach; ?></ol>
    <form action="<?= BASE_URL ?>/dosen/pengajuan-bimbingan/<?= rawurlencode($request['id']) ?>/terima" method="post">
        <?= Auth::csrfField() ?><button type="submit" onclick="return confirm('Terima pengajuan ini sebagai dosen pembimbing?')">Terima</button>
    </form>
    <form action="<?= BASE_URL ?>/dosen/pengajuan-bimbingan/<?= rawurlencode($request['id']) ?>/tolak" method="post">
        <?= Auth::csrfField() ?><button type="submit" onclick="return confirm('Tolak pengajuan ini? Pengajuan akan diteruskan ke dosen prioritas berikutnya.')">Tolak</button>
    </form>
</main>
