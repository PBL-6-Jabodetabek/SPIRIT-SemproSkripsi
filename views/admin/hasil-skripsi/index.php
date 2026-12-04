<?php
$page = 'hasil-skripsi';
$title = 'Hasil Sidang Skripsi - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/skripsi/hasil'), '/');
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? '-'), ENT_QUOTES, 'UTF-8');
$items = is_array($items ?? null) ? $items : [];
$filters = is_array($filters ?? null) ? $filters : [];
$badgeClass = static function (string $status): string {
    return match ($status) {
        'Lulus'       => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'Tidak Lulus' => 'border-red-200 bg-red-50 text-red-700',
        default       => 'border-amber-200 bg-amber-50 text-amber-700',
    };
};
?>
<div class="mx-auto max-w-7xl space-y-6 font-sans">
  <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <h1 class="text-2xl font-bold tracking-tight text-slate-800">Hasil Sidang Skripsi</h1>
      <p class="mt-1 text-sm text-slate-500">Kelola nilai gabungan (Ketua, Penguji 2, Penguji 3, Pembimbing) dan kelulusan sidang skripsi.</p>
    </div>
    <a href="<?= BASE_URL . $baseRoute ?>/create" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
      <span>Tambah Hasil Skripsi</span>
    </a>
  </header>

  <?php if (!empty($success)): ?>
    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status"><?= $escape($success) ?></div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800" role="alert"><?= $escape($error) ?></div>
  <?php endif; ?>

  <div class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <form method="get" action="<?= BASE_URL . $baseRoute ?>" class="flex flex-col gap-3 sm:flex-row sm:items-center">
      <div class="flex min-w-0 flex-1 flex-col gap-3 sm:flex-row sm:items-center">
        <div class="relative w-full sm:flex-1">
          <input id="filter-q" type="search" name="q" value="<?= $escape($filters['q'] ?? '') ?>" placeholder="Cari nama, NIM, pembimbing, atau judul..." class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 shadow-sm transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        </div>
        <div class="w-full sm:w-56 sm:shrink-0">
          <select id="filter-status" name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-700 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <option value="">Semua Status</option>
            <?php foreach (['Lulus', 'Tidak Lulus', 'Belum Dinilai'] as $opt): ?>
              <option value="<?= $escape($opt) ?>" <?= ($filters['status'] ?? '') === $opt ? 'selected' : '' ?>><?= $escape($opt) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="flex w-full gap-2 sm:w-auto sm:shrink-0">
          <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16l-6.5 7.6v5.2l-3 1.8v-7L4 4z"></path></svg><span>Cari</span></button>
          <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex h-10 flex-1 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 sm:flex-none">Reset</a>
        </div>
      </div>
    </form>
  </div>

  <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-left text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
          <tr>
            <th scope="col" class="w-14 px-4 py-3.5 text-center">No</th>
            <th scope="col" class="px-5 py-3.5">Mahasiswa</th>
            <th scope="col" class="px-5 py-3.5">Judul &amp; Pembimbing</th>
            <th scope="col" class="px-5 py-3.5">Jadwal</th>
            <th scope="col" class="px-5 py-3.5 text-center">Total Nilai</th>
            <th scope="col" class="px-5 py-3.5 text-center">Status</th>
            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (empty($items)): ?>
            <tr>
              <td colspan="7" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada data hasil sidang skripsi.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($items as $idx => $row): $id = (string) ($row['tugas_akhir_id'] ?? ''); ?>
              <tr class="hover:bg-slate-50/60">
                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $idx + 1 ?></td>
                <td class="px-5 py-4">
                  <p class="font-semibold text-slate-800"><?= $escape($row['mahasiswa_nama']) ?></p>
                  <p class="mt-0.5 text-xs text-slate-500">NIM <?= $escape($row['nim']) ?> · <?= $escape($row['nama_prodi']) ?></p>
                </td>
                <td class="px-5 py-4">
                  <p class="max-w-sm font-medium text-slate-700"><?= $escape($row['judul']) ?></p>
                  <p class="mt-0.5 text-xs text-slate-500">Pembimbing: <?= $escape($row['pembimbing_nama']) ?></p>
                </td>
                <td class="whitespace-nowrap px-5 py-4 text-xs text-slate-600">
                  <p class="font-semibold text-slate-700"><?= $escape($row['tanggal_sidang']) ?></p>
                  <p class="mt-0.5"><?= $escape($row['waktu_sidang']) ?></p>
                </td>
                <td class="whitespace-nowrap px-5 py-4 text-center">
                  <span class="font-bold text-slate-800"><?= number_format((float) ($row['total_nilai'] ?? 0), 2) ?></span>
                  <?php if ((float) ($row['min_skripsi'] ?? 0) > 0): ?>
                    <p class="mt-0.5 text-xs text-slate-400">Min: <?= number_format((float) $row['min_skripsi'], 2) ?></p>
                  <?php endif; ?>
                </td>
                <td class="whitespace-nowrap px-5 py-4 text-center">
                  <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold <?= $badgeClass((string) $row['status_hasil']) ?>">
                    <?= $escape($row['status_hasil']) ?>
                  </span>
                </td>
                <td class="whitespace-nowrap px-5 py-4 text-right">
                  <div class="inline-flex items-center justify-end gap-1.5">
                    <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 hover:bg-slate-50">Detail</a>
                    <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>/edit" class="rounded-lg bg-primary px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-primaryhover">Edit</a>
                    <?php if ((int) ($row['jumlah_nilai'] ?? 0) > 0): ?>
                      <form method="post" action="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>/delete" class="inline" onsubmit="return confirm('Hapus seluruh nilai hasil sidang skripsi mahasiswa ini?')">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus</button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>
</div>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
