<?php
$page = 'bimbingan';
$title = 'Detail Bimbingan Skripsi - SPIRIT Academic';
$bimbinganRoute = '/admin/skripsi/bimbingan';
require_once __DIR__ . '/../../layout/header.php';
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$dosen = trim(($request['gelar_depan'] ? $request['gelar_depan'] . ' ' : '') . ($request['dosen_nama'] ?? '-') . (!empty($request['gelar_belakang']) ? ', ' . $request['gelar_belakang'] : ''));
?>
<main class="mx-auto max-w-4xl space-y-5">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <a href="<?= BASE_URL . $bimbinganRoute ?>" class="text-sm text-blue-700 underline">Kembali ke daftar</a>
    <div class="flex gap-2">
      <a href="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($request['id']) ?>/edit" class="rounded-lg bg-amber-500 px-4 py-2 text-sm font-semibold text-white">Edit</a>
      <form method="post" action="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($request['id']) ?>/delete" onsubmit="return confirm('Hapus bimbingan ini?')"><?= Auth::csrfField() ?><button class="rounded-lg border border-red-200 px-4 py-2 text-sm font-semibold text-red-700">Hapus</button></form>
    </div>
  </div>
  <?php foreach (['success' => 'emerald', 'error' => 'red'] as $key => $color): if (!empty($$key)): ?><div class="rounded-lg border border-<?= $color ?>-200 bg-<?= $color ?>-50 p-3 text-sm text-<?= $color ?>-800"><?= $escape($$key) ?></div><?php endif; endforeach; ?>
  <section class="rounded-xl border border-slate-200 bg-white p-6">
    <h1 class="text-xl font-bold text-slate-800">Detail Bimbingan Skripsi</h1>
    <dl class="mt-5 grid gap-5 sm:grid-cols-2">
      <?php foreach (['mahasiswa_nama'=>'Nama Mahasiswa','nim'=>'NIM','kelas'=>'Kelas','judul_penelitian'=>'Judul Penelitian','topik_bimbingan'=>'Topik Bimbingan','tanggal_bimbingan'=>'Tanggal Bimbingan','tahapan'=>'Tahapan','status'=>'Status','catatan'=>'Catatan Dosen Pembimbing'] as $key => $label): ?>
        <div><dt class="text-xs font-semibold uppercase text-slate-500"><?= $label ?></dt><dd class="mt-1 whitespace-pre-line text-sm text-slate-800"><?= nl2br($escape($request[$key] ?? '-')) ?></dd></div>
      <?php endforeach; ?>
      <div><dt class="text-xs font-semibold uppercase text-slate-500">Dosen Pembimbing</dt><dd class="mt-1 text-sm text-slate-800"><?= $escape($dosen) ?></dd></div>
    </dl>
  </section>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
