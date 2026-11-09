<?php
$page = $tipe === 'sempro' ? 'bimbingan-sempro' : 'bimbingan-skripsi';
$title = ($title ?? 'Bimbingan') . ' - SPIRIT Academic';
$detailPath = $tipe === 'sempro' ? '/dosen/sempro/bimbingan/' : '/dosen/skripsi/bimbingan/';
require_once __DIR__ . '/../../layout/header.php';
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<main class="mx-auto max-w-7xl space-y-6">
  <header><h1 class="text-xl font-bold text-slate-800"><?= $escape($title) ?></h1><p class="mt-1 text-sm text-slate-500">Daftar bimbingan mahasiswa yang berada di bawah bimbingan Anda.</p></header>
  <?php foreach (['success' => 'emerald', 'error' => 'red'] as $key => $color): if (!empty($$key)): ?><div class="rounded-xl border border-<?= $color ?>-200 bg-<?= $color ?>-50 p-4 text-sm text-<?= $color ?>-800"><?= $escape($$key) ?></div><?php endif; endforeach; ?>
  <form method="get" class="grid gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:grid-cols-4">
    <input name="nama" value="<?= $escape($filters['nama']) ?>" placeholder="Nama atau NIM" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <input type="date" name="tanggal" value="<?= $escape($filters['tanggal']) ?>" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <input type="number" min="1" name="tahapan" value="<?= $escape($filters['tahapan']) ?>" placeholder="Tahapan" class="rounded-lg border border-slate-300 px-3 py-2 text-sm">
    <div class="flex gap-2"><button class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white">Filter</button><a href="<?= BASE_URL . $basePath ?>" class="rounded-lg border px-4 py-2 text-sm">Reset</a></div>
  </form>
  <section class="overflow-x-auto rounded-xl border border-slate-200 bg-white"><table class="w-full min-w-[1000px] text-left text-sm"><thead class="bg-slate-50 text-xs uppercase text-slate-500"><tr><th class="p-3">Mahasiswa</th><th class="p-3">NIM</th><th class="p-3">Kelas</th><th class="p-3">Judul penelitian</th><th class="p-3">Topik bimbingan</th><th class="p-3">Tanggal</th><th class="p-3">Tahapan</th><th class="p-3">Status</th><th class="p-3">Aksi</th></tr></thead><tbody class="divide-y">
  <?php if (!$requests): ?><tr><td colspan="9" class="p-8 text-center text-slate-500">Belum ada bimbingan yang sesuai filter.</td></tr><?php endif; ?>
  <?php foreach ($requests as $row): ?><tr><td class="p-3 font-medium"><?= $escape($row['mahasiswa_nama']) ?></td><td class="p-3"><?= $escape($row['nim']) ?></td><td class="p-3"><?= $escape($row['kelas']) ?></td><td class="max-w-xs p-3"><?= $escape($row['judul_penelitian']) ?></td><td class="max-w-xs p-3"><?= $escape($row['topik_bimbingan']) ?></td><td class="p-3"><?= $escape($row['tanggal_bimbingan']) ?></td><td class="p-3"><?= $escape($row['tahapan']) ?></td><td class="p-3"><?= $escape($row['status']) ?></td><td class="p-3"><a class="text-blue-700 underline" href="<?= BASE_URL . $detailPath . rawurlencode($row['id']) ?>">Detail</a></td></tr><?php endforeach; ?>
  </tbody></table></section>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
