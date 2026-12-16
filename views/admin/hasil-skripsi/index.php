<?php
$page = 'hasil-skripsi';
$title = 'Hasil Sidang Skripsi - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/skripsi/hasil'), '/');
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? '-'), ENT_QUOTES, 'UTF-8');
$items = is_array($items ?? null) ? $items : [];
$filters = is_array($filters ?? null) ? $filters : [];
$exportParams = array_filter([
    'q'      => trim((string) ($filters['q'] ?? '')),
    'status' => trim((string) ($filters['status'] ?? '')),
], static fn (string $v): bool => $v !== '');
$exportQuery = $exportParams !== [] ? http_build_query($exportParams) : '';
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
    <div class="flex flex-wrap items-center gap-3">
      <a href="<?= BASE_URL . $baseRoute ?>/export<?= $exportQuery !== '' ? '?' . $escape($exportQuery) : '' ?>" class="inline-flex items-center justify-center gap-2 rounded-lg border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700 shadow-sm transition-colors hover:bg-emerald-100 focus:outline-none focus:ring-2 focus:ring-emerald-500/40">
        <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
        <span>Export Excel</span>
      </a>
      <a href="<?= BASE_URL . $baseRoute ?>/create" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
        <span>Tambah Hasil Skripsi</span>
      </a>
    </div>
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
                    <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300"><svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg><span>Detail</span></a>
                    <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>/edit" class="inline-flex items-center gap-1 rounded-lg bg-primary px-2.5 py-1.5 text-xs font-semibold text-white transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg><span>Edit</span></a>
                    <?php if ((int) ($row['jumlah_nilai'] ?? 0) > 0): ?>
                      <form method="post" action="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>/delete" class="inline" onsubmit="return confirm('Hapus seluruh nilai hasil sidang skripsi mahasiswa ini?')">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200"><svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg><span>Hapus</span></button>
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
