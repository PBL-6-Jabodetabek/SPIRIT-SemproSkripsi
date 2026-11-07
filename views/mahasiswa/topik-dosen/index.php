<?php
$page = 'mahasiswa-topik-dosen'; $title = 'Topik Dosen - SPIRIT Academic'; require_once __DIR__ . '/../../layout/header.php';
?>
<main><header><h1>Topik Dosen</h1><p>Topik tahun akademik aktif<?= $academicYear ? ': ' . htmlspecialchars($academicYear['tahun'] . ' / ' . $academicYear['semester']) : '' ?>.</p></header>
<?php if ($hasSubmitted): ?><p>Anda sudah mengajukan judul. Topik masih dapat dilihat, tetapi tidak dapat dipilih.</p><?php endif; ?>
<?php if (!$academicYear): ?><p>Tahun akademik aktif belum tersedia.</p><?php else: ?><div><table><thead><tr><th>No</th><th>Judul Topik</th><th>Dosen</th><th>Kuota</th><th>Terisi</th><th>Aksi</th></tr></thead><tbody>
<?php foreach ($topics as $i => $topic): $lecturer = trim((!empty($topic['gelar_depan']) ? $topic['gelar_depan'] . ' ' : '') . $topic['dosen_nama'] . (!empty($topic['gelar_belakang']) ? ', ' . $topic['gelar_belakang'] : '')); ?><tr><td><?= $i + 1 ?></td><td><?= htmlspecialchars($topic['judul']) ?></td><td><?= htmlspecialchars($lecturer) ?></td><td><?= (int) $topic['kuota_min'] ?> – <?= (int) $topic['kuota_max'] ?></td><td><?= (int) $topic['kuota_terpakai'] ?> / <?= (int) $topic['kuota_max'] ?></td><td><a href="<?= BASE_URL ?>/mahasiswa/dosen/topik/<?= rawurlencode($topic['id']) ?>">Lihat Detail</a><?php if (!$hasSubmitted): ?><a href="<?= BASE_URL ?>/mahasiswa/pengajuan-judul?topik_dosen_id=<?= rawurlencode($topic['id']) ?>">Pilih Topik</a><?php endif; ?></td></tr><?php endforeach; ?>
<?php if (!$topics): ?><tr><td colspan="6">Belum ada topik dosen aktif.</td></tr><?php endif; ?></tbody></table></div><?php endif; ?></main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
