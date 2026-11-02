<?php
$page = 'topik';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Topik Dosen' : 'Tambah Topik Dosen') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$val = fn($key, $default = '') => $old[$key] ?? ($isEdit ? ($topik[$key] ?? $default) : $default);
$actionUrl = $isEdit ? BASE_URL . '/admin/dosen/topik/' . urlencode($id) . '/update' : BASE_URL . '/admin/dosen/topik/store';
$control = 'block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition';
?>
<div class="space-y-6 max-w-4xl mx-auto">
  <div class="flex items-center justify-between"><div class="flex items-center gap-3"><a href="<?= BASE_URL ?>/admin/dosen/topik" class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 transition-colors">←</a><div><h2 class="text-xl font-bold text-slate-800 leading-tight"><?= $isEdit ? 'Edit Topik Dosen' : 'Tambah Topik Dosen' ?></h2><p class="text-sm text-slate-400 mt-0.5">Kelola informasi topik dan kuota dosen.</p></div></div></div>
  <?php if (!empty($errors)): ?><div role="alert" class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm"><p class="font-bold mb-1">Terjadi kesalahan pada pengisian form:</p><ul class="list-disc list-inside space-y-1 text-xs"><?php foreach ($errors as $err): ?><li><?= htmlspecialchars($err) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form action="<?= $actionUrl ?>" method="POST" class="flex flex-col gap-6">
    <?= Auth::csrfField() ?>
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden"><div class="px-6 py-4 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-800">Data Utama</h3></div><div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="md:col-span-2 flex flex-col gap-1.5"><label for="judul" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Judul Topik <span class="text-red-500">*</span></label><input class="<?= $control ?>" id="judul" name="judul" maxlength="255" required value="<?= htmlspecialchars($val('judul')) ?>" placeholder="Judul topik penelitian"></div>
      <div class="md:col-span-2 flex flex-col gap-1.5"><label for="uraian" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Uraian <span class="text-red-500">*</span></label><textarea class="<?= $control ?>" id="uraian" name="uraian" rows="6" required placeholder="Uraian topik dosen..." style="resize:vertical"><?= htmlspecialchars($val('uraian')) ?></textarea></div>
    </div></section>
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden"><div class="px-6 py-4 border-b border-slate-100"><h3 class="text-sm font-bold text-slate-800">Pengaturan</h3></div><div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
      <div class="flex flex-col gap-1.5"><label for="dosen_id" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Dosen <span class="text-red-500">*</span></label><select class="<?= $control ?>" id="dosen_id" name="dosen_id" required><option value="">-- Pilih Dosen --</option><?php foreach ($dosenList ?? [] as $d): $nama = trim(($d['gelar_depan'] ? $d['gelar_depan'].' ' : '').$d['nama_lengkap'].($d['gelar_belakang'] ? ', '.$d['gelar_belakang'] : '')); ?><option value="<?= htmlspecialchars($d['id']) ?>" <?= (string)$val('dosen_id') === (string)$d['id'] ? 'selected' : '' ?>><?= htmlspecialchars($nama) ?></option><?php endforeach; ?></select></div>
      <div class="flex flex-col gap-1.5"><label for="tahun_akademik_id" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Tahun Akademik <span class="text-red-500">*</span></label><select class="<?= $control ?>" id="tahun_akademik_id" name="tahun_akademik_id" required><option value="">-- Pilih Tahun Akademik --</option><?php foreach ($tahunAkademikList ?? [] as $ta): ?><option value="<?= htmlspecialchars($ta['id']) ?>" <?= (string)$val('tahun_akademik_id') === (string)$ta['id'] ? 'selected' : '' ?>><?= htmlspecialchars($ta['tahun'].'/'.($ta['tahun']+1).' - '.$ta['semester']) ?></option><?php endforeach; ?></select></div>
      <div class="flex flex-col gap-1.5"><label for="kuota_min" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Kuota Min <span class="text-red-500">*</span></label><input class="<?= $control ?>" type="number" id="kuota_min" name="kuota_min" min="1" required value="<?= htmlspecialchars((string)$val('kuota_min', '1')) ?>"></div>
      <div class="flex flex-col gap-1.5"><label for="kuota_max" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Kuota Max <span class="text-red-500">*</span></label><input class="<?= $control ?>" type="number" id="kuota_max" name="kuota_max" min="1" required value="<?= htmlspecialchars((string)$val('kuota_max', '3')) ?>"></div>
    </div></section>
    <div class="flex items-center justify-end gap-3 pb-2"><a href="<?= BASE_URL ?>/admin/dosen/topik" class="px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50">Batal</a><button type="submit" class="bg-primary hover:bg-primaryhover text-white font-semibold text-sm px-6 py-2.5 rounded-lg shadow-sm"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Data' ?></button></div>
  </form>
</div>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
