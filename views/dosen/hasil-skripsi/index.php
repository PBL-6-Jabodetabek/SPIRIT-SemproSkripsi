<?php
$page = 'dosen-hasil-skripsi';
$title = 'Hasil Sidang Skripsi - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/dosen/skripsi/hasil'), '/');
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
$kategoriBadge = static function (string $key): string {
    return match ($key) {
        'bimbingan'         => 'border-sky-200 bg-sky-50 text-sky-700',
        'menguji'           => 'border-violet-200 bg-violet-50 text-violet-700',
        default             => 'border-indigo-200 bg-indigo-50 text-indigo-700',
    };
};
?>
<div class="mx-auto max-w-7xl space-y-6 font-sans">
  <header>
    <h1 class="text-2xl font-bold tracking-tight text-slate-800">Hasil Sidang Skripsi</h1>
    <p class="mt-1 text-sm text-slate-500">Preview hasil sidang skripsi mahasiswa bimbingan maupun mahasiswa yang Anda uji beserta kategori dan peran Anda.</p>
  </header>

  <form method="get" action="<?= BASE_URL . $baseRoute ?>" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-5">
      <div class="sm:col-span-2">
        <label for="filter-q" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Cari Mahasiswa / Judul / Peran</label>
        <input id="filter-q" type="search" name="q" value="<?= $escape($filters['q'] ?? '') ?>" placeholder="Nama, NIM, judul, atau peran..." class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
      </div>
      <div>
        <label for="filter-kategori" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Kategori</label>
        <select id="filter-kategori" name="kategori" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
          <option value="">Semua Kategori</option>
          <option value="bimbingan" <?= ($filters['kategori'] ?? '') === 'bimbingan' ? 'selected' : '' ?>>Bimbingan</option>
          <option value="menguji" <?= ($filters['kategori'] ?? '') === 'menguji' ? 'selected' : '' ?>>Menguji</option>
        </select>
      </div>
      <div>
        <label for="filter-status" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Status</label>
        <select id="filter-status" name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
          <option value="">Semua Status</option>
          <?php foreach (['Lulus', 'Tidak Lulus', 'Belum Dinilai'] as $opt): ?>
            <option value="<?= $escape($opt) ?>" <?= ($filters['status'] ?? '') === $opt ? 'selected' : '' ?>><?= $escape($opt) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="flex items-end gap-2">
        <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16l-6.5 7.6v5.2l-3 1.8v-7L4 4z"></path></svg><span>Cari</span></button>
        <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50">Reset</a>
      </div>
    </div>
  </form>

  <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-left text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
          <tr>
            <th scope="col" class="w-14 px-4 py-3.5 text-center">No</th>
            <th scope="col" class="px-5 py-3.5">Mahasiswa</th>
            <th scope="col" class="px-5 py-3.5">Kategori &amp; Peran</th>
            <th scope="col" class="px-5 py-3.5">Judul Skripsi</th>
            <th scope="col" class="px-5 py-3.5 text-center">Total Nilai</th>
            <th scope="col" class="px-5 py-3.5 text-center">Status</th>
            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (empty($items)): ?>
            <tr>
              <td colspan="7" class="px-6 py-12 text-center text-sm text-slate-500">Belum ada hasil sidang skripsi untuk mahasiswa bimbingan atau yang Anda uji.</td>
            </tr>
          <?php else: ?>
            <?php foreach ($items as $idx => $row): $id = (string) ($row['tugas_akhir_id'] ?? ''); ?>
              <tr class="hover:bg-slate-50/60">
                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $idx + 1 ?></td>
                <td class="px-5 py-4">
                  <p class="font-semibold text-slate-800"><?= $escape($row['mahasiswa_nama']) ?></p>
                  <p class="mt-0.5 text-xs text-slate-500">NIM <?= $escape($row['nim']) ?> · <?= $escape($row['nama_prodi']) ?></p>
                </td>
                <td class="whitespace-nowrap px-5 py-4">
                  <span class="inline-flex rounded-full border px-2.5 py-0.5 text-xs font-semibold <?= $kategoriBadge((string) ($row['kategori_key'] ?? '')) ?>">
                    <?= $escape($row['kategori']) ?>
                  </span>
                  <p class="mt-1 text-xs font-semibold text-slate-700">Sebagai: <?= $escape($row['peran_label']) ?></p>
                </td>
                <td class="px-5 py-4">
                  <p class="max-w-sm font-medium text-slate-700"><?= $escape($row['judul']) ?></p>
                  <p class="mt-0.5 text-xs text-slate-400"><?= $escape($row['tanggal_sidang']) ?> · <?= $escape($row['waktu_sidang']) ?></p>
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
                  <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3 py-1.5 text-xs font-semibold text-white transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg><span>Preview</span></a>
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
