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
  <?php if (!empty($success)): ?>
    <div role="status" class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2 shadow-sm">
      <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
      </svg>
      <span><?= htmlspecialchars($success) ?></span>
    </div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div role="alert" class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center gap-2 shadow-sm">
      <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 0L7.293 8.707 8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
      </svg>
      <span><?= htmlspecialchars($error) ?></span>
    </div>
  <?php endif; ?>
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
      <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200">
        <tr>
          <th scope="col" class="py-3.5 px-4 text-center font-semibold w-16">No</th>
          <th scope="col" class="py-3.5 px-6 font-semibold">Judul Topik</th>
          <th scope="col" class="py-3.5 px-6 font-semibold">Dosen</th>
          <th scope="col" class="py-3.5 px-6 font-semibold">Tahun Akademik</th>
          <th scope="col" class="py-3.5 px-6 font-semibold">Kuota</th>
          <th scope="col" class="py-3.5 px-6 font-semibold">Terisi</th>
          <th scope="col" class="py-3.5 px-6 font-semibold text-right w-44">Aksi</th>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
      <?php if (empty($topikList)): ?>
        <tr>
          <td colspan="7" class="py-12 px-6 text-center text-slate-400">
            <p class="text-sm font-medium text-slate-600">Tidak ada topik dosen ditemukan.</p>
            <p class="text-xs mt-1">Coba ubah pencarian atau tambahkan topik baru.</p>
          </td>
        </tr>
      <?php else: foreach ($topikList as $i => $t): $nama = trim(($t['gelar_depan'] ? $t['gelar_depan'].' ' : '').$t['nama_lengkap'].($t['gelar_belakang'] ? ', '.$t['gelar_belakang'] : '')); $ta = $t['tahun_akademik'].'/'.($t['tahun_akademik']+1).' - '.$t['semester_akademik']; ?>
        <tr class="hover:bg-slate-50/50 transition-colors">
          <td class="py-4 px-4 text-center text-slate-500 font-medium"><?= $startIndex+$i+1 ?></td>
          <td class="py-4 px-6"><div class="font-semibold text-slate-800"><?= htmlspecialchars($t['judul']) ?></div></td>
          <td class="py-4 px-6 text-slate-700"><?= htmlspecialchars($nama) ?></td>
          <td class="py-4 px-6 text-slate-700"><?= htmlspecialchars($ta) ?></td>
          <td class="py-4 px-6 text-slate-700"><?= (int)$t['kuota_min'] ?> – <?= (int)$t['kuota_max'] ?></td>
          <td class="py-4 px-6 text-slate-700"><span class="font-semibold"><?= (int)($t['kuota_terisi'] ?? 0) ?></span><span class="text-slate-400"> / <?= (int)$t['kuota_max'] ?></span></td>
          <td class="py-4 px-6 text-right whitespace-nowrap">
            <div class="inline-flex items-center justify-end gap-3">
              <!-- Tombol Detail: Icon Mata -->
              <a href="<?= $baseUrl ?>/<?= urlencode($t['id']) ?>/detail"
                 class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors"
                 title="Lihat Detail">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path>
                  <circle cx="12" cy="12" r="3"></circle>
                </svg>
              </a>

              <!-- Tombol Edit: Icon Pensil -->
              <a href="<?= $baseUrl ?>/<?= urlencode($t['id']) ?>/edit" 
                 class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors" 
                 title="Edit Topik Dosen">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                  <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
              </a>

              <!-- Tombol Hapus: Icon Tempat Sampah -->
              <form action="<?= $baseUrl ?>/<?= urlencode($t['id']) ?>/delete" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus topik <?= htmlspecialchars(addslashes($t['judul'])) ?>?');">
                <?= Auth::csrfField() ?>
                <button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Topik Dosen">
                  <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    <line x1="10" y1="11" x2="10" y2="17"></line>
                    <line x1="14" y1="11" x2="14" y2="17"></line>
                  </svg>
                </button>
              </form>
            </div>
          </td>
        </tr>
      <?php endforeach; endif; ?></tbody></table></div>
    <div class="px-6 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4"><p class="text-xs text-slate-500">Menampilkan <b><?= !empty($topikList) ? $startIndex+1 : 0 ?></b> - <b><?= min($startIndex+$perPageValue,$totalDataValue) ?></b> dari <b><?= $totalDataValue ?></b> data topik</p>
      <?php if ($totalPagesValue > 1): ?><nav class="inline-flex items-center gap-1"><?php for ($i=1;$i<=$totalPagesValue;$i++): ?><?= $i === $currentPage ? '<span class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary text-white text-xs font-bold">'.$i.'</span>' : '<a class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 text-xs hover:bg-slate-50" href="'.htmlspecialchars($buildPageUrl($i)).'">'.$i.'</a>' ?><?php endfor; ?></nav><?php endif; ?></div>
  </div>
</div>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
