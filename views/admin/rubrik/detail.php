<?php
$page = 'rubrik';
$title = 'Detail Rubrik Penilaian - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$rubrik = $rubrik ?? [];
$components = $components ?? [];
$groupedComponents = is_array($groupedComponents ?? null) ? $groupedComponents : [];
$isSkripsi = ($rubrik['tipe'] ?? '') === 'skripsi';
$totalWeight = array_sum(array_map(static fn($item) => (float) ($item['bobot'] ?? 0) * 100, $components));
$totalWeight = round($totalWeight, 2);
$weightClass = abs($totalWeight - 100) < 0.000001 ? 'text-emerald-700' : 'text-red-600';
$rubrikUrl = BASE_URL . '/admin/rubrik/' . rawurlencode((string) ($rubrik['id'] ?? ''));
?>
<main class="font-sans max-w-7xl mx-auto space-y-6">
  <header class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="flex items-center gap-3">
      <a href="<?= BASE_URL ?>/admin/rubrik" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-300 transition-colors"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>Kembali ke Daftar</a>
      <div class="hidden sm:block h-8 border-l border-slate-200"></div>
      <div><h1 class="text-xl font-bold text-slate-800 tracking-tight">Detail Rubrik Penilaian</h1><p class="text-sm text-slate-500 mt-0.5">Informasi rubrik dan komponen penilaian.</p></div>
    </div>
    <a href="<?= $rubrikUrl ?>/edit" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-lg px-4 py-2.5 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/40 transition-colors self-start sm:self-auto"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>Edit Rubrik</a>
  </header>

  <?php if (!empty($success)): ?><div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2 shadow-sm" role="status"><svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center gap-2 shadow-sm" role="alert"><svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4m0 4h.01"/></svg><?= htmlspecialchars($error) ?></div><?php endif; ?>

  <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
    <div class="lg:col-span-2 space-y-6">
      <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
        <h2 class="text-base font-bold text-slate-800 pb-4 border-b border-slate-100">Informasi Rubrik</h2>
        <div class="mt-5 grid grid-cols-1 sm:grid-cols-2 gap-5">
          <div class="sm:col-span-2"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Nama Rubrik</p><p class="text-xl font-bold text-slate-800"><?= htmlspecialchars($rubrik['nama'] ?? '-') ?></p></div>
          <div><p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Tipe</p><span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold <?= $isSkripsi ? 'bg-blue-50 text-blue-700 ring-1 ring-inset ring-blue-600/20' : 'bg-violet-50 text-violet-700 ring-1 ring-inset ring-violet-600/20' ?>"><?= htmlspecialchars(ucfirst((string) ($rubrik['tipe'] ?? '-'))) ?></span></div>
          <div><p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Tahun Akademik</p><p class="text-sm font-medium text-slate-800"><?= htmlspecialchars(($rubrik['tahun'] ?? '-') . ' / ' . ucfirst((string) ($rubrik['semester'] ?? '-'))) ?></p></div>
        </div>
      </section>

      <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 pb-4 border-b border-slate-100">
          <div><h2 class="text-base font-bold text-slate-800">Daftar Komponen Penilaian</h2><p class="text-xs text-slate-500 mt-1"><?= count($components) ?> komponen</p></div>
          <a href="<?= $rubrikUrl ?>/komponen/create" class="inline-flex items-center justify-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Tambah Komponen</a>
        </div>
        <?php if (!$components): ?><div class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-8 text-center"><p class="text-sm font-medium text-slate-600">Belum ada komponen penilaian.</p><p class="text-xs text-slate-400 mt-1">Tambahkan komponen untuk melengkapi rubrik.</p></div><?php elseif ($isSkripsi && !empty($groupedComponents)): ?>
          <div class="mt-5 space-y-5">
            <?php foreach ($groupedComponents as $group): ?>
              <?php
              $groupWeight = round((float) ($group['total_bobot'] ?? 0), 2);
              $groupItems = is_array($group['components'] ?? null) ? $group['components'] : [];
              ?>
              <div class="rounded-xl border border-slate-200 bg-slate-50/50 overflow-hidden">
                <div class="flex flex-wrap items-center justify-between gap-2 bg-slate-100/80 px-4 py-3 border-b border-slate-200">
                  <div class="flex items-center gap-2">
                    <span class="inline-flex items-center rounded-md bg-blue-50 px-2.5 py-1 text-xs font-bold text-blue-700 ring-1 ring-inset ring-blue-600/20"><?= htmlspecialchars((string) ($group['label'] ?? 'Tanpa Parameter Uji')) ?></span>
                    <span class="text-xs text-slate-500"><?= count($groupItems) ?> komponen</span>
                  </div>
                  <span class="text-xs font-semibold text-slate-700">Subtotal Bobot: <?= htmlspecialchars(rtrim(rtrim(number_format($groupWeight, 2, '.', ''), '0'), '.')) ?>%</span>
                </div>
                <ol class="divide-y divide-slate-200 bg-white">
                  <?php foreach ($groupItems as $index => $component): ?>
                    <li class="p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                      <div class="flex items-start gap-3">
                        <span class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-lg bg-slate-50 border border-slate-200 text-xs font-bold text-slate-500"><?= $index + 1 ?></span>
                        <div>
                          <h3 class="text-sm font-bold text-slate-800"><?= htmlspecialchars($component['nama'] ?? '-') ?></h3>
                          <p class="text-xs text-slate-500 mt-1">Max Nilai: <?= htmlspecialchars((string) ($component['max_nilai'] ?? 100)) ?></p>
                        </div>
                      </div>
                      <div class="flex items-center justify-between sm:justify-end gap-4">
                        <span class="text-sm font-semibold text-slate-700">Bobot: <?= htmlspecialchars(rtrim(rtrim(number_format((float) ($component['bobot'] ?? 0) * 100, 2, '.', ''), '0'), '.')) ?>%</span>
                        <div class="inline-flex items-center gap-2">
                          <a href="<?= $rubrikUrl ?>/komponen/<?= rawurlencode((string) $component['id']) ?>/edit" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-50 rounded-lg" title="Edit komponen" aria-label="Edit <?= htmlspecialchars($component['nama'] ?? 'komponen') ?>"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg></a>
                          <form action="<?= $rubrikUrl ?>/komponen/<?= rawurlencode((string) $component['id']) ?>/delete" method="POST" data-confirm="Hapus komponen ini?"><?= Auth::csrfField() ?><button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus komponen" aria-label="Hapus komponen <?= htmlspecialchars($component['nama'] ?? '') ?>"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg></button></form>
                        </div>
                      </div>
                    </li>
                  <?php endforeach; ?>
                </ol>
              </div>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <ol class="mt-5 space-y-3">
            <?php foreach ($components as $index => $component): ?>
              <li class="bg-slate-50 border border-slate-100 rounded-lg p-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div class="flex items-start gap-3"><span class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-lg bg-white border border-slate-200 text-xs font-bold text-slate-500"><?= $index + 1 ?></span><div><h3 class="text-sm font-bold text-slate-800"><?= htmlspecialchars($component['nama'] ?? '-') ?></h3><p class="text-xs text-slate-500 mt-1">Max Nilai: <?= htmlspecialchars((string) ($component['max_nilai'] ?? 100)) ?></p></div></div>
                <div class="flex items-center justify-between sm:justify-end gap-4">
                  <?php if ($isSkripsi): ?><span class="text-sm font-semibold text-slate-700">Bobot: <?= htmlspecialchars(rtrim(rtrim(number_format((float) ($component['bobot'] ?? 0) * 100, 2, '.', ''), '0'), '.')) ?>%</span><?php endif; ?>
                  <div class="inline-flex items-center gap-2"><a href="<?= $rubrikUrl ?>/komponen/<?= rawurlencode((string) $component['id']) ?>/edit" class="p-1.5 text-slate-400 hover:text-primary hover:bg-white rounded-lg" title="Edit komponen" aria-label="Edit <?= htmlspecialchars($component['nama'] ?? 'komponen') ?>"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg></a><form action="<?= $rubrikUrl ?>/komponen/<?= rawurlencode((string) $component['id']) ?>/delete" method="POST" data-confirm="Hapus komponen ini?"><?= Auth::csrfField() ?><button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus komponen" aria-label="Hapus komponen <?= htmlspecialchars($component['nama'] ?? '') ?>"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg></button></form></div>
                </div>
              </li>
            <?php endforeach; ?>
          </ol>
        <?php endif; ?>
      </section>
    </div>

    <?php if ($isSkripsi): ?>
      <aside class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
        <h2 class="text-base font-bold text-slate-800 text-center">Total Bobot</h2>
        <p class="mt-5 text-center text-4xl font-bold <?= $weightClass ?>"><?= htmlspecialchars(rtrim(rtrim(number_format($totalWeight, 2, '.', ''), '0'), '.')) ?>%</p>
        <p class="mt-2 text-center text-sm <?= $weightClass ?>"><?= abs($totalWeight - 100) < 0.000001 ? 'Total bobot sudah sesuai.' : ($totalWeight < 100 ? 'Total bobot masih kurang dari 100%.' : 'Total bobot melebihi 100%.') ?></p>
      </aside>
    <?php endif; ?>
  </div>
</main>
<script>document.querySelectorAll('form[data-confirm]').forEach(function(form){form.addEventListener('submit',function(event){if(!window.confirm(form.dataset.confirm))event.preventDefault();});});</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
