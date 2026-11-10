<?php
$page = 'tahun-akademik';
$title = 'Detail Tahun Akademik - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$ta = $ta ?? [];
$id = htmlspecialchars((string) ($ta['id'] ?? ''));
$tahun = $ta['tahun'] ?? null;
$semester = $ta['semester'] ?? null;
$labelTahun = $tahun !== null && $tahun !== '' ? (string) $tahun . '/' . ((int) $tahun + 1) : '-';
$display = static function ($value): string {
    return $value === null || $value === '' ? '-' : htmlspecialchars((string) $value);
};
$displayDate = static function ($value): string {
    if ($value === null || $value === '') {
        return '-';
    }

    $timestamp = strtotime((string) $value);
    return $timestamp === false ? htmlspecialchars((string) $value) : htmlspecialchars(date('d M Y', $timestamp));
};
$rubrikSempro = $ta['rubrik_sempro'] ?? ($ta['rubrik_sempro_id'] ?? null);
$rubrikSkripsi = $ta['rubrik_skripsi'] ?? ($ta['rubrik_skripsi_id'] ?? null);
?>

<div class="mx-auto max-w-5xl space-y-6">
  <header class="flex flex-col gap-4 pb-2 sm:flex-row sm:items-center sm:justify-between">
    <a href="<?= BASE_URL ?>/admin/tahun-akademik" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 transition-colors hover:text-primary">← <span>Kembali ke Daftar Tahun Akademik</span></a>
    <div class="flex items-center gap-3">
      <a href="<?= BASE_URL ?>/admin/tahun-akademik/<?= urlencode($id) ?>/edit" class="rounded-xl bg-primary px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">Edit</a>
      <?php if (empty($isReferenced)): ?>
        <form action="<?= BASE_URL ?>/admin/tahun-akademik/<?= urlencode($id) ?>/delete" method="POST" data-confirm="Hapus tahun akademik ini?">
          <?= Auth::csrfField() ?>
          <button type="submit" class="rounded-xl border border-red-300 bg-white px-4 py-2.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">Hapus</button>
        </form>
      <?php endif; ?>
    </div>
  </header>

  <?php if (!empty($success)): ?>
    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm"><?= htmlspecialchars($success) ?></div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm"><?= htmlspecialchars($error) ?></div>
  <?php endif; ?>

  <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
    <div class="flex flex-col items-center gap-5 text-center sm:flex-row sm:items-start sm:text-left">
      <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-2xl border border-primary/20 bg-primary/10 text-xl font-bold text-primary">TA</div>
      <div class="min-w-0 flex-1">
        <h1 class="text-2xl font-bold tracking-tight text-slate-800">Tahun Akademik <?= $display($labelTahun) ?></h1>
        <p class="mt-1.5 text-sm text-slate-500">Semester <?= $display($semester !== null ? ucfirst((string) $semester) : null) ?></p>
      </div>
    </div>
  </section>

  <!-- Struktur detail: empat card konfigurasi dengan format label dan value. -->
  <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
      <div class="mb-5 border-b border-slate-100 pb-4">
        <h2 class="text-base font-bold text-slate-800">Data Utama</h2>
      </div>
      <dl class="space-y-4">
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tahun Akademik</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($labelTahun) ?></dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Semester</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($semester !== null ? ucfirst((string) $semester) : null) ?></dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Status Aktif</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= array_key_exists('is_active', $ta) ? (!empty($ta['is_active']) ? 'Aktif' : 'Nonaktif') : '-' ?></dd></div>
      </dl>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
      <div class="mb-5 border-b border-slate-100 pb-4">
        <h2 class="text-base font-bold text-slate-800">Pengaturan Registrasi</h2>
      </div>
      <dl class="space-y-4">
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tanggal Buka Regis Sempro</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $displayDate($ta['tanggal_buka_regis_sempro'] ?? null) ?></dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tanggal Tutup Regis Sempro</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $displayDate($ta['tanggal_tutup_regis_sempro'] ?? null) ?></dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tanggal Buka Regis Skripsi</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $displayDate($ta['tanggal_buka_regis_skripsi'] ?? null) ?></dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Tanggal Tutup Regis Skripsi</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $displayDate($ta['tanggal_tutup_regis_skripsi'] ?? null) ?></dd></div>
      </dl>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
      <div class="mb-5 border-b border-slate-100 pb-4">
        <h2 class="text-base font-bold text-slate-800">Ambang Batas Nilai</h2>
      </div>
      <dl class="space-y-4">
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Nilai Minimum Sempro</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($ta['nilai_minimum_sempro'] ?? null) ?></dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Nilai Minimum Skripsi</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($ta['nilai_minimum_skripsi'] ?? null) ?></dd></div>
      </dl>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
      <div class="mb-5 border-b border-slate-100 pb-4">
        <h2 class="text-base font-bold text-slate-800">Konfigurasi Rubrik</h2>
      </div>
      <dl class="space-y-4">
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Rubrik Penilaian Sempro</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($rubrikSempro) ?></dd></div>
        <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Rubrik Penilaian Skripsi</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($rubrikSkripsi) ?></dd></div>
      </dl>
    </section>
  </div>

  <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <div class="mb-5 border-b border-slate-100 pb-4">
      <h2 class="text-base font-bold text-slate-800">Informasi Sistem</h2>
    </div>
    <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
      <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Dibuat</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($ta['created_at'] ?? null) ?></dd></div>
      <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Diperbarui</dt><dd class="mt-1 text-sm font-bold text-slate-800"><?= $display($ta['updated_at'] ?? null) ?></dd></div>
    </dl>
    <?php if (!empty($isReferenced)): ?>
      <p class="mt-5 text-xs text-amber-700">Periode ini sedang digunakan dan tidak dapat dihapus.</p>
    <?php endif; ?>
  </section>
</div>

<script>
document.querySelectorAll('form[data-confirm]').forEach((form) => {
  form.addEventListener('submit', (event) => {
    if (!confirm(form.dataset.confirm)) event.preventDefault();
  });
});
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
