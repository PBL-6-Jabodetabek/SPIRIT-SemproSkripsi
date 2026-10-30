<?php
$page = 'topik';
$namaDosen = trim(($topik['gelar_depan'] ? $topik['gelar_depan'].' ' : '').($topik['nama_lengkap'] ?? '').(!empty($topik['gelar_belakang']) ? ', '.$topik['gelar_belakang'] : ''));
$tahunAkademik = ($topik['tahun_akademik'] ?? '-') . '/' . (isset($topik['tahun_akademik']) ? ((int)$topik['tahun_akademik'] + 1) : '-') . ' - ' . ($topik['semester_akademik'] ?? '-');
$title = 'Detail Topik Dosen - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$id = htmlspecialchars($topik['id'] ?? '');
?>
<div class="space-y-6 max-w-5xl mx-auto">
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2"><a href="<?= BASE_URL ?>/admin/dosen/topik" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary transition-colors">← <span>Kembali ke Daftar Topik Dosen</span></a><div class="flex items-center gap-3"><a href="<?= BASE_URL ?>/admin/dosen/topik/edit/<?= urlencode($id) ?>" class="bg-primary hover:bg-primaryhover text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm">Edit Topik</a><form action="<?= BASE_URL ?>/admin/dosen/topik/delete/<?= urlencode($id) ?>" method="POST" data-confirm="Hapus topik ini?"><button class="bg-white hover:bg-red-50 text-red-600 border border-red-300 px-4 py-2.5 rounded-xl text-xs font-semibold">Hapus Topik</button></form></div></div>
  <?php if (!empty($success)): ?><div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium shadow-sm"><?= htmlspecialchars($success) ?></div><?php endif; ?>
  <?php if (!empty($error)): ?><div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium shadow-sm"><?= htmlspecialchars($error) ?></div><?php endif; ?>
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 md:p-8"><div class="flex flex-col sm:flex-row items-center sm:items-start gap-6 text-center sm:text-left"><div class="w-24 h-24 rounded-full bg-primary/10 text-primary font-bold text-2xl flex items-center justify-center border border-primary/20 shrink-0 shadow-sm">TD</div><div class="flex-1 min-w-0"><h1 class="text-2xl font-bold text-slate-800 tracking-tight"><?= htmlspecialchars($topik['judul'] ?? 'Topik Dosen') ?></h1><div class="text-sm text-slate-500 mt-1.5 flex flex-wrap gap-y-1 gap-x-4"><span>Dosen: <strong class="text-slate-700"><?= htmlspecialchars($namaDosen) ?></strong></span><span>Tahun Akademik: <strong class="text-slate-700"><?= htmlspecialchars($tahunAkademik) ?></strong></span></div></div></div></div>
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6"><div class="pb-4 border-b border-slate-100 mb-5"><h2 class="text-base font-bold text-slate-800">Identitas Topik</h2></div><div class="space-y-3">
      <?php foreach (['Judul Topik' => $topik['judul'] ?? '-', 'Dosen' => $namaDosen, 'NIP' => $topik['nip'] ?? '-', 'NIDN' => $topik['nidn'] ?? '-', 'Program Studi' => $topik['nama_prodi'] ?? '-'] as $label => $value): ?><div class="border-b border-slate-100 pb-3"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1"><?= htmlspecialchars($label) ?></p><p class="text-sm font-medium text-slate-800"><?= htmlspecialchars((string)$value) ?></p></div><?php endforeach; ?>
    </div></section>
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6"><div class="pb-4 border-b border-slate-100 mb-5"><h2 class="text-base font-bold text-slate-800">Pengaturan Topik</h2></div><div class="space-y-3">
      <?php foreach (['Tahun Akademik' => $tahunAkademik, 'Kuota Minimum' => (string)($topik['kuota_min'] ?? '-'), 'Kuota Maksimum' => (string)($topik['kuota_max'] ?? '-'), 'Status' => !empty($topik['status']) ? 'Aktif' : 'Nonaktif', 'Dibuat' => $topik['created_at'] ?? '-', 'Diperbarui' => $topik['updated_at'] ?? '-'] as $label => $value): ?><div class="border-b border-slate-100 pb-3"><p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1"><?= htmlspecialchars($label) ?></p><p class="text-sm font-medium text-slate-800"><?= htmlspecialchars((string)$value) ?></p></div><?php endforeach; ?>
    </div></section>
    <section class="md:col-span-2 bg-white border border-slate-200 rounded-2xl shadow-sm p-6"><h2 class="text-base font-bold text-slate-800 pb-4 border-b border-slate-100 mb-5">Uraian Topik</h2><p class="text-sm leading-6 text-slate-700 whitespace-pre-line"><?= htmlspecialchars($topik['uraian'] ?? '-') ?></p></section>
  </div>
</div>
<script>document.querySelectorAll('form[data-confirm]').forEach(f=>f.addEventListener('submit',e=>{if(!confirm(f.dataset.confirm))e.preventDefault()}));</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
