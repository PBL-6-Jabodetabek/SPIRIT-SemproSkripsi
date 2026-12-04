<?php
$page = 'rubrik';
$title = 'Rubrik Penilaian - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$rubrikList = $rubrikList ?? [];
$search = (string) ($search ?? '');
$perPage = 10;
$currentPage = max(1, (int) ($_GET['page'] ?? 1));
$totalData = count($rubrikList);
$totalPages = max(1, (int) ceil($totalData / $perPage));
$currentPage = min($currentPage, $totalPages);
$pageRows = array_slice($rubrikList, ($currentPage - 1) * $perPage, $perPage);
$buildPageUrl = static function (int $page) use ($search): string {
    $params = ['page' => $page];
    if ($search !== '') $params['q'] = $search;
    return BASE_URL . '/admin/rubrik?' . http_build_query($params);
};
?>
<div class="font-sans max-w-7xl mx-auto space-y-6">
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div><h1 class="text-xl font-bold text-slate-800 tracking-tight">Rubrik Penilaian</h1><p class="text-sm text-slate-500 mt-1">Kelola rubrik dan komponen penilaian akademik.</p></div>
    <a href="<?= BASE_URL ?>/admin/rubrik/create" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-lg px-4 py-2.5 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/40 transition-colors">
      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>Tambah Rubrik
    </a>
  </div>

  <?php if (!empty($success)): ?><div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium shadow-sm" role="status"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium shadow-sm" role="alert"><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <form action="<?= BASE_URL ?>/admin/rubrik" method="GET" class="flex w-full min-w-0 flex-1 items-center gap-2">
      <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg></div>
      <input id="q" name="q" type="search" value="<?= htmlspecialchars($search) ?>" placeholder="Cari nama rubrik..." class="block w-full pl-10 pr-4 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 shadow-sm">
    <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
            <a href="<?= BASE_URL ?>/admin/rubrik" class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
        </form>
    <span class="text-xs text-slate-500 font-medium bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm">Total Data: <strong class="text-slate-800"><?= $totalData ?></strong> Rubrik</span>
  </div>

  <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm border-collapse">
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200"><tr>
          <th class="py-3.5 px-4 text-center w-14">No</th><th class="py-3.5 px-6">Nama Rubrik</th><th class="py-3.5 px-6">Tipe</th><th class="py-3.5 px-6">Tahun Akademik</th><th class="py-3.5 px-6 text-center">Jumlah Komponen</th><th class="py-3.5 px-6 text-right w-36">Aksi</th>
        </tr></thead>
        <tbody class="divide-y divide-slate-100">
          <?php if (!$pageRows): ?><tr><td colspan="6" class="py-12 px-6 text-center"><p class="text-sm font-medium text-slate-600">Belum ada rubrik penilaian.</p><p class="text-xs text-slate-400 mt-1">Tambahkan rubrik baru atau ubah kata kunci pencarian.</p></td></tr><?php else: ?>
            <?php foreach ($pageRows as $index => $rubrik): $isSempro = ($rubrik['tipe'] ?? '') === 'sempro'; $isTaActive = !empty($rubrik['tahun_akademik_aktif']); ?>
              <tr class="hover:bg-slate-50/50 transition-colors">
                <td class="py-4 px-4 text-center text-slate-500 font-medium"><?= ($currentPage - 1) * $perPage + $index + 1 ?></td>
                <td class="py-4 px-6"><span class="font-semibold text-slate-800"><?= htmlspecialchars($rubrik['nama'] ?? '-') ?></span></td>
                <td class="py-4 px-6"><span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold <?= $isSempro ? 'bg-violet-50 text-violet-700 ring-1 ring-inset ring-violet-600/20' : 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20' ?>"><?= htmlspecialchars(ucfirst((string) ($rubrik['tipe'] ?? '-'))) ?></span></td>
                <td class="py-4 px-6 text-slate-700 whitespace-nowrap">
                  <div class="inline-flex items-center gap-2">
                    <span><?= htmlspecialchars(($rubrik['tahun'] ?? '-') . ' / ' . ucfirst((string) ($rubrik['semester'] ?? '-'))) ?></span>
                    <?php if ($isTaActive): ?>
                      <span class="inline-flex items-center gap-1 rounded-full bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-inset ring-emerald-600/20">
                        <svg class="h-3 w-3 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
                        Aktif
                      </span>
                    <?php endif; ?>
                  </div>
                </td>
                <td class="py-4 px-6 text-center text-slate-700"><?= (int) ($rubrik['total_komponen'] ?? 0) ?></td>
                <td class="py-4 px-6 text-right whitespace-nowrap"><div class="inline-flex items-center justify-end gap-2">
                  <a href="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode((string) $rubrik['id']) ?>" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg" title="Detail" aria-label="Detail rubrik"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg></a>
                  <a href="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode((string) $rubrik['id']) ?>/edit" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg" title="Edit" aria-label="Edit rubrik"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg></a>
                  <form action="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode((string) $rubrik['id']) ?>/delete" method="POST" data-confirm="Yakin ingin menghapus rubrik <?= htmlspecialchars($rubrik['nama'] ?? '', ENT_QUOTES, 'UTF-8') ?>?"><?= Auth::csrfField() ?><button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg" title="Hapus" aria-label="Hapus rubrik"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg></button></form>
                </div></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalData > 0): ?>
      <div class="px-6 py-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
        <p class="text-xs text-slate-500">Menampilkan <strong class="text-slate-700"><?= ($currentPage - 1) * $perPage + 1 ?></strong>–<strong class="text-slate-700"><?= min($currentPage * $perPage, $totalData) ?></strong> dari <strong class="text-slate-700"><?= $totalData ?></strong> rubrik</p>
        <?php if ($totalPages > 1): ?><nav class="inline-flex items-center gap-1" aria-label="Navigasi halaman">
          <?php if ($currentPage > 1): ?><a href="<?= htmlspecialchars($buildPageUrl($currentPage - 1)) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">Sebelumnya</a><?php endif; ?>
          <?php for ($p = max(1, $currentPage - 2); $p <= min($totalPages, $currentPage + 2); $p++): ?><?php if ($p === $currentPage): ?><span class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary text-white text-xs font-bold"><?= $p ?></span><?php else: ?><a href="<?= htmlspecialchars($buildPageUrl($p)) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50"><?= $p ?></a><?php endif; ?><?php endfor; ?>
          <?php if ($currentPage < $totalPages): ?><a href="<?= htmlspecialchars($buildPageUrl($currentPage + 1)) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">Selanjutnya</a><?php endif; ?>
        </nav><?php endif; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
<script>document.querySelectorAll('form[data-confirm]').forEach(function(form){form.addEventListener('submit',function(event){if(!window.confirm(form.dataset.confirm))event.preventDefault();});});</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
