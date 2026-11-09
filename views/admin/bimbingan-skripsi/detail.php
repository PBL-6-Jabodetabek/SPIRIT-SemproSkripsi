<?php
$page = 'bimbingan';
$title = 'Detail Bimbingan Skripsi - SPIRIT Academic';
$bimbinganRoute = '/admin/skripsi/bimbingan';
require_once __DIR__ . '/../../layout/header.php';
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$dosen = trim(($request['gelar_depan'] ? $request['gelar_depan'] . ' ' : '') . ($request['dosen_nama'] ?? '-') . (!empty($request['gelar_belakang']) ? ', ' . $request['gelar_belakang'] : ''));
?>
<main>
  <div>
    <a href="<?= BASE_URL . $bimbinganRoute ?>">Kembali ke daftar</a>
    <div>
      <a href="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($request['id']) ?>/edit">Edit</a>
      <form method="post" action="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($request['id']) ?>/delete" onsubmit="return confirm('Hapus bimbingan ini?')"><?= Auth::csrfField() ?><button>Hapus</button></form>
    </div>
  </div>
  <?php foreach (['success' => 'emerald', 'error' => 'red'] as $key => $color): if (!empty($$key)): ?><div><?= $escape($$key) ?></div><?php endif; endforeach; ?>
  <section>
    <h1>Detail Bimbingan Skripsi</h1>
    <dl>
      <?php foreach (['mahasiswa_nama'=>'Nama Mahasiswa','nim'=>'NIM','kelas'=>'Kelas','judul_penelitian'=>'Judul Penelitian','topik_bimbingan'=>'Topik Bimbingan','tanggal_bimbingan'=>'Tanggal Bimbingan','tahapan'=>'Tahapan','status'=>'Status','catatan'=>'Catatan Dosen Pembimbing'] as $key => $label): ?>
        <div><dt><?= $label ?></dt><dd><?= nl2br($escape($request[$key] ?? '-')) ?></dd></div>
      <?php endforeach; ?>
      <div><dt>Dosen Pembimbing</dt><dd><?= $escape($dosen) ?></dd></div>
    </dl>
  </section>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
