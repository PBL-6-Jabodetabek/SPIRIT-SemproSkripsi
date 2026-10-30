<?php
$page = 'topik';
$title = 'Topik Dosen - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$currentPage = max(1, (int)($currentPage ?? $page ?? 1));
$perPageValue = max(1, (int)($perPage ?? 10));
$totalPagesValue = max(1, (int)($totalPages ?? 1));
$totalDataValue = max(0, (int)($totalData ?? 0));
$startIndex = ($currentPage - 1) * $perPageValue;
$baseUrl = BASE_URL . '/admin/dosen/topik';
$buildPageUrl = function (int $targetPage) use ($search, $dosenId, $tahunAkademikId, $perPageValue, $baseUrl): string {
    $params = ['page' => $targetPage];
    if (!empty($search)) $params['q'] = $search;
    if (!empty($dosenId)) $params['dosen_id'] = $dosenId;
    if (!empty($tahunAkademikId)) $params['tahun_akademik_id'] = $tahunAkademikId;
    if ($perPageValue !== 10) $params['per_page'] = $perPageValue;
    return $baseUrl . '?' . http_build_query($params);
};
?>
<div class="space-y-6 max-w-7xl mx-auto">
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <h1 class="text-xl font-bold text-slate-800 tracking-tight">Topik Dosen</h1>
    <div class="text-xs text-slate-500 font-medium bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm">Total Data: <span class="font-bold text-slate-800"><?= $totalDataValue ?></span> Topik</div>
  </div>
  <?php if (!empty($success)): ?><div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium shadow-sm"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium shadow-sm"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <div class="flex flex-col gap-4">
    <form action="<?= $baseUrl ?>" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
      <input type="text" name="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Cari judul atau nama dosen..." class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-lg text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 shadow-sm">
      <select name="dosen_id" class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-lg text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 shadow-sm">
        <option value="">Semua Dosen</option><?php foreach ($dosenList ?? [] as $d): $nama = trim(($d['gelar_depan'] ? $d['gelar_depan'].' ' : '').$d['nama_lengkap'].($d['gelar_belakang'] ? ', '.$d['gelar_belakang'] : '')); ?><option value="<?= htmlspecialchars($d['id']) ?>" <?= ($dosenId ?? '') === $d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($nama) ?></option><?php endforeach; ?>
      </select>
      <select name="tahun_akademik_id" class="w-full px-4 py-2.5 bg-white border border-slate-300 rounded-lg text-sm focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 shadow-sm">
        <option value="">Semua Tahun Akademik</option><?php foreach ($tahunAkademikList ?? [] as $ta): ?><option value="<?= htmlspecialchars($ta['id']) ?>" <?= ($tahunAkademikId ?? '') === $ta['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ta['tahun'].'/'.($ta['tahun']+1).' - '.$ta['semester']) ?></option><?php endforeach; ?>
      </select>
      <div class="flex gap-2"><button class="flex-1 px-4 py-2.5 bg-primary hover:bg-primaryhover text-white rounded-lg text-sm font-semibold shadow-sm">Cari</button><a href="<?= $baseUrl ?>" class="px-4 py-2.5 border border-slate-300 rounded-lg text-sm font-semibold text-slate-600 hover:bg-slate-50">Reset</a></div>
      <?php if ($perPageValue !== 10): ?><input type="hidden" name="per_page" value="<?= $perPageValue ?>"><?php endif; ?>
    </form>
    <div class="flex justify-end"><a href="<?= $baseUrl ?>/create" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-lg px-4 py-2.5 shadow-sm">Tambah Topik</a></div>
  </div>
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto"><table class="w-full text-left text-sm border-collapse">
      <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200"><tr><th class="py-3.5 px-4 text-center w-16">No</th><th class="py-3.5 px-6">Judul Topik</th><th class="py-3.5 px-6">Dosen</th><th class="py-3.5 px-6">Tahun Akademik</th><th class="py-3.5 px-6">Kuota</th><th class="py-3.5 px-6">Status</th><th class="py-3.5 px-6 text-right">Aksi</th></tr></thead>
      <tbody class="divide-y divide-slate-100">
      <?php if (empty($topikList)): ?><tr><td colspan="7" class="py-12 px-6 text-center text-slate-400"><p class="text-sm font-medium text-slate-600">Tidak ada topik dosen ditemukan.</p><p class="text-xs mt-1">Coba ubah pencarian atau tambahkan topik baru.</p></td></tr><?php else: foreach ($topikList as $i => $t): $nama = trim(($t['gelar_depan'] ? $t['gelar_depan'].' ' : '').$t['nama_lengkap'].($t['gelar_belakang'] ? ', '.$t['gelar_belakang'] : '')); $ta = $t['tahun_akademik'].'/'.($t['tahun_akademik']+1).' - '.$t['semester_akademik']; ?>
        <tr class="hover:bg-slate-50/50 transition-colors"><td class="py-4 px-4 text-center text-slate-500 font-medium"><?= $startIndex+$i+1 ?></td><td class="py-4 px-6"><div class="font-semibold text-slate-800"><?= htmlspecialchars($t['judul']) ?></div></td><td class="py-4 px-6 text-slate-700"><?= htmlspecialchars($nama) ?></td><td class="py-4 px-6 text-slate-700"><?= htmlspecialchars($ta) ?></td><td class="py-4 px-6 text-slate-700"><?= (int)$t['kuota_min'] ?> – <?= (int)$t['kuota_max'] ?></td><td class="py-4 px-6"><span class="inline-flex px-2.5 py-1 rounded-full text-xs font-semibold <?= !empty($t['status']) ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600' ?>"><?= !empty($t['status']) ? 'Aktif' : 'Nonaktif' ?></span></td><td class="py-4 px-6 text-right whitespace-nowrap"><div class="inline-flex items-center gap-3"><a class="text-slate-500 hover:text-primary" href="<?= $baseUrl ?>/detail/<?= urlencode($t['id']) ?>">Detail</a><a class="text-slate-500 hover:text-primary" href="<?= $baseUrl ?>/edit/<?= urlencode($t['id']) ?>">Edit</a><form action="<?= $baseUrl ?>/delete/<?= urlencode($t['id']) ?>" method="POST" data-confirm="Hapus topik ini?"><button class="text-slate-400 hover:text-red-600">Hapus</button></form></div></td></tr>
      <?php endforeach; endif; ?></tbody></table></div>
    <div class="px-6 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4"><p class="text-xs text-slate-500">Menampilkan <b><?= !empty($topikList) ? $startIndex+1 : 0 ?></b> - <b><?= min($startIndex+$perPageValue,$totalDataValue) ?></b> dari <b><?= $totalDataValue ?></b> data topik</p>
      <?php if ($totalPagesValue > 1): ?><nav class="inline-flex items-center gap-1"><?php for ($i=1;$i<=$totalPagesValue;$i++): ?><?= $i === $currentPage ? '<span class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary text-white text-xs font-bold">'.$i.'</span>' : '<a class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 text-xs hover:bg-slate-50" href="'.htmlspecialchars($buildPageUrl($i)).'">'.$i.'</a>' ?><?php endfor; ?></nav><?php endif; ?></div>
  </div>
</div>
<script>document.querySelectorAll('form[data-confirm]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm(f.dataset.confirm))e.preventDefault()}));</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
