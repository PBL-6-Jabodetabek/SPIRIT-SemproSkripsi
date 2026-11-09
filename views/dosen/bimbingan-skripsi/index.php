<?php
$page = $tipe === 'sempro' ? 'bimbingan-sempro' : 'bimbingan-skripsi';
$title = ($title ?? 'Bimbingan') . ' - SPIRIT Academic';
$detailPath = $tipe === 'sempro' ? '/dosen/sempro/bimbingan/' : '/dosen/skripsi/bimbingan/';
require_once __DIR__ . '/../../layout/header.php';
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<main>
  <header><h1><?= $escape($title) ?></h1><p>Daftar bimbingan mahasiswa yang berada di bawah bimbingan Anda.</p></header>
  <?php foreach (['success' => 'emerald', 'error' => 'red'] as $key => $color): if (!empty($$key)): ?><div><?= $escape($$key) ?></div><?php endif; endforeach; ?>
  <form method="get">
    <input name="nama" value="<?= $escape($filters['nama']) ?>" placeholder="Nama atau NIM">
    <input type="date" name="tanggal" value="<?= $escape($filters['tanggal']) ?>">
    <input type="number" min="1" name="tahapan" value="<?= $escape($filters['tahapan']) ?>" placeholder="Tahapan">
    <div><button>Filter</button><a href="<?= BASE_URL . $basePath ?>">Reset</a></div>
  </form>
  <section><table><thead><tr><th>Mahasiswa</th><th>NIM</th><th>Kelas</th><th>Judul penelitian</th><th>Topik bimbingan</th><th>Tanggal</th><th>Tahapan</th><th>Status</th><th>Aksi</th></tr></thead><tbody>
  <?php if (!$requests): ?><tr><td colspan="9">Belum ada bimbingan yang sesuai filter.</td></tr><?php endif; ?>
  <?php foreach ($requests as $row): ?><tr><td><?= $escape($row['mahasiswa_nama']) ?></td><td><?= $escape($row['nim']) ?></td><td><?= $escape($row['kelas']) ?></td><td><?= $escape($row['judul_penelitian']) ?></td><td><?= $escape($row['topik_bimbingan']) ?></td><td><?= $escape($row['tanggal_bimbingan']) ?></td><td><?= $escape($row['tahapan']) ?></td><td><?= $escape($row['status']) ?></td><td><a href="<?= BASE_URL . $detailPath . rawurlencode($row['id']) ?>">Detail</a></td></tr><?php endforeach; ?>
  </tbody></table></section>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
