<?php
$page = 'tahun-akademik';
$title = 'Tahun Akademik - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$currentPage = max(1, (int) ($currentPage ?? $page ?? 1));
$perPageValue = max(1, (int) ($perPage ?? 10));
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$totalDataValue = max(0, (int) ($totalData ?? 0));
$startIndex = ($currentPage - 1) * $perPageValue;
$url = BASE_URL . '/admin/tahun-akademik';
$pageUrl = fn(int $number) => $url . '?' . http_build_query(array_filter([
    'page' => $number,
    'q' => $search ?? null,
    'per_page' => $perPageValue !== 10 ? $perPageValue : null,
]));
$displayDate = static function ($value): string {
    if ($value === null || $value === '') {
        return '-';
    }

    $timestamp = strtotime((string) $value);
    return $timestamp === false ? htmlspecialchars((string) $value) : htmlspecialchars(date('d M Y', $timestamp));
};
?>

<div class="mx-auto max-w-7xl space-y-6">
  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <h1 class="text-xl font-bold tracking-tight text-slate-800">Tahun Akademik</h1>
    <div class="rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-500 shadow-sm">Total Data: <b class="text-slate-800"><?= $totalDataValue ?></b> Tahun Akademik</div>
  </div>

  <?php if (!empty($success)): ?>
    <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <form action="<?= $url ?>" method="GET" class="w-full sm:w-80">
      <input type="text" name="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Cari tahun atau semester..." class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
      <?php if ($perPageValue !== 10): ?><input type="hidden" name="per_page" value="<?= $perPageValue ?>"><?php endif; ?>
    </form>
    <a href="<?= $url ?>/create" class="inline-flex items-center justify-center rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">Tambah Tahun Akademik</a>
  </div>

  <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
    <div class="overflow-x-auto">
      <table class="w-full border-collapse text-left text-sm">
        <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
          <tr>
            <th class="w-16 px-4 py-3.5 text-center">No</th>
            <th class="px-6 py-3.5">Tahun Akademik</th>
            <th class="px-6 py-3.5">Semester</th>
            <th class="px-6 py-3.5">Regis Sempro</th>
            <th class="px-6 py-3.5">Regis Skripsi</th>
            <th class="px-6 py-3.5">Ambang Nilai</th>
            <th class="px-6 py-3.5">Status Aktif</th>
            <th class="px-6 py-3.5 text-right">Aksi</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (empty($tahunAkademikList)): ?>
            <tr><td colspan="8" class="px-6 py-12 text-center text-slate-400"><p class="text-sm font-medium text-slate-600">Tidak ada data tahun akademik.</p></td></tr>
          <?php else: ?>
            <?php foreach ($tahunAkademikList as $i => $ta): ?>
              <tr class="transition-colors hover:bg-slate-50/50">
                <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $startIndex + $i + 1 ?></td>
                <td class="px-6 py-4 font-semibold text-slate-800"><?= htmlspecialchars((string) $ta['tahun']) ?>/<?= htmlspecialchars((string) ((int) $ta['tahun'] + 1)) ?></td>
                <td class="px-6 py-4 text-slate-700"><?= htmlspecialchars(ucfirst((string) $ta['semester'])) ?></td>
                <td class="px-6 py-4">
                  <div class="space-y-1 text-xs">
                    <p class="font-semibold text-slate-700">Buka: <?= $displayDate($ta['tanggal_buka_regis_sempro'] ?? null) ?></p>
                    <p class="text-slate-500">Tutup: <?= $displayDate($ta['tanggal_tutup_regis_sempro'] ?? null) ?></p>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div class="space-y-1 text-xs">
                    <p class="font-semibold text-slate-700">Buka: <?= $displayDate($ta['tanggal_buka_regis_skripsi'] ?? null) ?></p>
                    <p class="text-slate-500">Tutup: <?= $displayDate($ta['tanggal_tutup_regis_skripsi'] ?? null) ?></p>
                  </div>
                </td>
                <td class="px-6 py-4">
                  <div class="space-y-1 text-xs">
                    <p class="font-semibold text-slate-700">Sempro: <?= htmlspecialchars((string) ($ta['nilai_minimum_sempro'] ?? '-')) ?></p>
                    <p class="text-slate-500">Skripsi: <?= htmlspecialchars((string) ($ta['nilai_minimum_skripsi'] ?? '-')) ?></p>
                  </div>
                </td>
                <td class="px-6 py-4"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold <?= !empty($ta['is_active']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>"><?= !empty($ta['is_active']) ? 'Aktif' : 'Nonaktif' ?></span></td>
                <td class="whitespace-nowrap px-6 py-4 text-right">
                  <div class="inline-flex items-center justify-end gap-3">
                    <a href="<?= $url ?>/<?= urlencode($ta['id']) ?>/detail" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-slate-300" title="Lihat Detail" aria-label="Lihat Detail">Lihat</a>
                    <a href="<?= $url ?>/<?= urlencode($ta['id']) ?>/edit" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-primary focus:outline-none focus:ring-2 focus:ring-slate-300" title="Edit Tahun Akademik" aria-label="Edit Tahun Akademik">Edit</a>
                    <?php if (empty($ta['is_active'])): ?>
                      <form action="<?= $url ?>/<?= urlencode($ta['id']) ?>/delete" method="POST" onsubmit="return confirm('Yakin ingin menghapus data ini?')">
                        <?= Auth::csrfField() ?>
                        <button type="submit" class="rounded-lg p-1.5 text-slate-400 hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-200" title="Hapus Tahun Akademik" aria-label="Hapus Tahun Akademik">Hapus</button>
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
    <div class="flex flex-col items-center justify-between gap-4 border-t border-slate-200 px-6 py-4 sm:flex-row">
      <p class="text-xs text-slate-500">Menampilkan <?= !empty($tahunAkademikList) ? $startIndex + 1 : 0 ?> - <?= min($startIndex + $perPageValue, $totalDataValue) ?> dari <?= $totalDataValue ?> data</p>
      <?php if ($totalPagesValue > 1): ?>
        <nav class="inline-flex items-center gap-1">
          <?php for ($i = 1; $i <= $totalPagesValue; $i++): ?>
            <?= $i === $currentPage ? '<span class="flex h-8 w-8 items-center justify-center rounded-lg bg-primary text-xs font-bold text-white">' . $i . '</span>' : '<a class="flex h-8 w-8 items-center justify-center rounded-lg border border-slate-300 text-xs hover:bg-slate-50" href="' . htmlspecialchars($pageUrl($i)) . '">' . $i . '</a>' ?>
          <?php endfor; ?>
        </nav>
      <?php endif; ?>
    </div>
  </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
