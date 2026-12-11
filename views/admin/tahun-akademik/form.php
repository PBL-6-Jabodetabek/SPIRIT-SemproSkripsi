<?php
$page = 'tahun-akademik';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Tahun Akademik' : 'Tambah Tahun Akademik') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$old = $old ?? [];
$tahunAkademik = $tahunAkademik ?? [];
$readValue = static function (string $key, $default = '') use ($old, $tahunAkademik, $isEdit) {
    return $old[$key] ?? ($isEdit ? ($tahunAkademik[$key] ?? $default) : $default);
};
$isChecked = static function ($value): bool {
    return $value === true || $value === 1 || $value === '1' || $value === 'on';
};

$tahun = $readValue('tahun', date('Y'));
$semester = strtolower((string) $readValue('semester', 'ganjil'));
$active = isset($old['is_active'])
    ? $isChecked($old['is_active'])
    : ($isEdit ? !empty($tahunAkademik['is_active']) : false);
$formatDateTimeInput = static function ($val): string {
    if ($val === null || $val === '') {
        return '';
    }
    $ts = strtotime((string) $val);
    return $ts !== false ? date('Y-m-d\TH:i', $ts) : (string) $val;
};

$openSempro = $formatDateTimeInput($readValue('open_sempro', $readValue('tanggal_buka_regis_sempro')));
$closeSempro = $formatDateTimeInput($readValue('close_sempro', $readValue('tanggal_tutup_regis_sempro')));
$openSkripsi = $formatDateTimeInput($readValue('open_skripsi', $readValue('tanggal_buka_regis_skripsi')));
$closeSkripsi = $formatDateTimeInput($readValue('close_skripsi', $readValue('tanggal_tutup_regis_skripsi')));
$kuotaBimbinganDosen = $readValue('kuota_bimbingan_dosen');
$minSempro = $readValue('min_sempro', $readValue('nilai_minimum_sempro'));
$minSkripsi = $readValue('min_skripsi', $readValue('nilai_minimum_skripsi'));
$rubrikSemproId = (string) $readValue('rubrik_sempro_id', '');
$rubrikSkripsiId = (string) $readValue('rubrik_skripsi_id', '');
$rubrikSemproOptions = is_array($rubrikSemproOptions ?? null) ? $rubrikSemproOptions : [];
$rubrikSkripsiOptions = is_array($rubrikSkripsiOptions ?? null) ? $rubrikSkripsiOptions : [];
$formatRubrikOptionLabel = static function (array $item): string {
    $label = (string) ($item['nama'] ?? '-');
    if (isset($item['tahun'], $item['semester'])) {
        $tahunItem = (int) $item['tahun'];
        $label .= ' (' . $tahunItem . '/' . ($tahunItem + 1) . ' ' . ucfirst((string) $item['semester']) . ')';
    }
    return $label;
};
$action = $isEdit
    ? BASE_URL . '/admin/tahun-akademik/' . urlencode($id) . '/update'
    : BASE_URL . '/admin/tahun-akademik/store';
$input = 'block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition';
?>

<div class="mx-auto max-w-4xl space-y-6">
  <header class="flex items-center gap-3">
    <a href="<?= BASE_URL ?>/admin/tahun-akademik"
       class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-300"
       aria-label="Kembali ke daftar tahun akademik">
      <span aria-hidden="true">←</span>
    </a>
    <div>
      <h2 class="text-xl font-bold leading-tight text-slate-800"><?= $isEdit ? 'Edit Tahun Akademik' : 'Tambah Tahun Akademik' ?></h2>
      <p class="mt-0.5 text-sm text-slate-400">Kelola periode dan konfigurasi pendaftaran akademik.</p>
    </div>
  </header>

  <?php if (!empty($errors)): ?>
    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-sm" role="alert">
      <p class="mb-1 font-bold">Terjadi kesalahan:</p>
      <ul class="list-inside list-disc space-y-1 text-xs">
        <?php foreach ($errors as $error): ?>
          <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <!-- Struktur form: Data Utama, Pengaturan Registrasi, dan Ambang Batas Nilai. -->
  <form action="<?= $action ?>" method="POST" class="flex flex-col gap-6">
    <?= Auth::csrfField() ?>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="border-b border-slate-100 px-6 py-4">
        <h3 class="text-sm font-bold text-slate-800">Data Utama</h3>
        <p class="mt-0.5 text-xs text-slate-400">Informasi dasar periode akademik.</p>
      </div>
      <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
        <div class="flex flex-col gap-1.5">
          <label for="tahun" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Tahun <span class="text-red-500">*</span></label>
          <input class="<?= $input ?>" type="number" id="tahun" name="tahun" min="2000" max="2100" placeholder="2025" required value="<?= htmlspecialchars((string) $tahun) ?>">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="semester" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Semester <span class="text-red-500">*</span></label>
          <select class="<?= $input ?>" id="semester" name="semester" required>
            <option value="">-- Pilih Semester --</option>
            <option value="ganjil" <?= $semester === 'ganjil' ? 'selected' : '' ?>>Ganjil</option>
            <option value="genap" <?= $semester === 'genap' ? 'selected' : '' ?>>Genap</option>
          </select>
        </div>
        <div class="flex flex-col gap-1.5 md:col-span-2">
          <label for="kuota_bimbingan_dosen" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Kuota Bimbingan Dosen <span class="text-red-500">*</span></label>
          <input class="<?= $input ?>" type="number" id="kuota_bimbingan_dosen" name="kuota_bimbingan_dosen" min="1" step="1" placeholder="Contoh: 10" required value="<?= htmlspecialchars((string) $kuotaBimbinganDosen) ?>">
          <p class="text-xs text-slate-400">Maksimal jumlah mahasiswa bimbingan per dosen pada periode tahun akademik ini.</p>
        </div>
        <label class="flex cursor-pointer items-center gap-3 text-sm font-medium text-slate-700 md:col-span-2">
          <input type="checkbox" name="is_active" value="1" <?= $active ? 'checked' : '' ?> class="h-5 w-5 rounded border-slate-300 text-primary focus:ring-2 focus:ring-primary">
          <span>
            <span class="block">Status Aktif</span>
            <span class="mt-0.5 block text-xs font-normal text-slate-400">Tandai periode ini sebagai periode akademik aktif.</span>
          </span>
        </label>
      </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="border-b border-slate-100 px-6 py-4">
        <h3 class="text-sm font-bold text-slate-800">Pengaturan Registrasi</h3>
        <p class="mt-0.5 text-xs text-slate-400">Atur periode pendaftaran untuk setiap tahap akademik.</p>
      </div>
      <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
        <div class="flex flex-col gap-1.5">
          <label for="open_sempro" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Tanggal Buka Regis Sempro</label>
          <input class="<?= $input ?>" type="datetime-local" id="open_sempro" name="open_sempro" value="<?= htmlspecialchars((string) $openSempro) ?>">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="close_sempro" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Tanggal Tutup Regis Sempro</label>
          <input class="<?= $input ?>" type="datetime-local" id="close_sempro" name="close_sempro" value="<?= htmlspecialchars((string) $closeSempro) ?>">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="open_skripsi" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Tanggal Buka Regis Skripsi</label>
          <input class="<?= $input ?>" type="datetime-local" id="open_skripsi" name="open_skripsi" value="<?= htmlspecialchars((string) $openSkripsi) ?>">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="close_skripsi" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Tanggal Tutup Regis Skripsi</label>
          <input class="<?= $input ?>" type="datetime-local" id="close_skripsi" name="close_skripsi" value="<?= htmlspecialchars((string) $closeSkripsi) ?>">
        </div>
      </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="border-b border-slate-100 px-6 py-4">
        <h3 class="text-sm font-bold text-slate-800">Ambang Batas Nilai</h3>
        <p class="mt-0.5 text-xs text-slate-400">Tetapkan nilai minimum untuk setiap tahap pendaftaran.</p>
      </div>
      <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
        <div class="flex flex-col gap-1.5">
          <label for="min_sempro" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Nilai Minimum Sempro <span class="text-red-500">*</span></label>
          <input class="<?= $input ?>" type="number" id="min_sempro" name="min_sempro" min="0" placeholder="Contoh: 400" required value="<?= htmlspecialchars((string) $minSempro) ?>">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="min_skripsi" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Nilai Minimum Skripsi <span class="text-red-500">*</span></label>
          <input class="<?= $input ?>" type="number" step="any" id="min_skripsi" name="min_skripsi" min="0" placeholder="Maksimal 100" required value="<?= htmlspecialchars((string) $minSkripsi) ?>">
        </div>
      </div>
    </section>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="border-b border-slate-100 px-6 py-4">
        <h3 class="text-sm font-bold text-slate-800">Konfigurasi Rubrik</h3>
        <p class="mt-0.5 text-xs text-slate-400">Pilih rubrik penilaian Sempro dan Skripsi yang digunakan pada periode ini.</p>
      </div>
      <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
        <div class="flex flex-col gap-1.5">
          <label for="rubrik_sempro_id" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Rubrik Penilaian Sempro</label>
          <select class="<?= $input ?>" id="rubrik_sempro_id" name="rubrik_sempro_id">
            <option value="">-- Pilih Rubrik Sempro --</option>
            <?php foreach ($rubrikSemproOptions as $rubrikItem): ?>
              <?php $optId = (string) ($rubrikItem['id'] ?? ''); ?>
              <option value="<?= htmlspecialchars($optId) ?>" <?= $rubrikSemproId === $optId ? 'selected' : '' ?>>
                <?= htmlspecialchars($formatRubrikOptionLabel($rubrikItem)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="rubrik_skripsi_id" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Rubrik Penilaian Skripsi</label>
          <select class="<?= $input ?>" id="rubrik_skripsi_id" name="rubrik_skripsi_id">
            <option value="">-- Pilih Rubrik Skripsi --</option>
            <?php foreach ($rubrikSkripsiOptions as $rubrikItem): ?>
              <?php $optId = (string) ($rubrikItem['id'] ?? ''); ?>
              <option value="<?= htmlspecialchars($optId) ?>" <?= $rubrikSkripsiId === $optId ? 'selected' : '' ?>>
                <?= htmlspecialchars($formatRubrikOptionLabel($rubrikItem)) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
    </section>

    <div class="flex items-center justify-end gap-3 pb-2">
      <a href="<?= BASE_URL ?>/admin/tahun-akademik" class="rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</a>
      <button type="submit" class="rounded-lg bg-primary px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Data' ?></button>
    </div>
  </form>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
