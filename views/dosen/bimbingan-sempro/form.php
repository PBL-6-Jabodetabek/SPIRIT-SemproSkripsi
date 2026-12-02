<?php
$currentTipe = str_contains((string) ($basePath ?? ''), 'skripsi') ? 'skripsi' : 'sempro';
$page = $currentTipe === 'skripsi' ? 'bimbingan-skripsi' : 'bimbingan-sempro';
$routePath = rtrim((string) ($basePath ?? ($currentTipe === 'skripsi' ? '/dosen/skripsi/bimbingan' : '/dosen/sempro/bimbingan')), '/');
$isEdit = !empty($request['id']);
$title = ($isEdit ? 'Edit' : 'Tambah') . ' Bimbingan ' . ($currentTipe === 'skripsi' ? 'Skripsi' : 'Proposal') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$data = is_array($request ?? null) ? $request : [];
$old = is_array($old ?? null) ? $old : [];
$tasksList = is_array($tasks ?? null) ? $tasks : [];
$selectedTask = (string) ($old['tugas_akhir_id'] ?? $data['tugas_akhir_id'] ?? $selectedTaskId ?? '');
$selectedTaskRow = null;
foreach ($tasksList as $tRow) {
    if ($selectedTask !== '' && $selectedTask === (string) ($tRow['id'] ?? '')) {
        $selectedTaskRow = $tRow;
        break;
    }
}
$infoNama = $isEdit ? ($data['mahasiswa_nama'] ?? '-') : ($selectedTaskRow['mahasiswa_nama'] ?? '-');
$infoNim = $isEdit ? ($data['nim'] ?? '-') : ($selectedTaskRow['nim'] ?? '-');
$infoKelas = $isEdit ? ($data['kelas'] ?? '-') : ($selectedTaskRow['kelas'] ?? '-');
$infoJudul = $isEdit ? ($data['judul_penelitian'] ?? '-') : ($selectedTaskRow['judul'] ?? '-');
$jenisLabel = $currentTipe === 'skripsi' ? 'Skripsi' : 'Proposal';
$rawDate = (string) ($old['tanggal_bimbingan'] ?? $data['tanggal_bimbingan'] ?? '');
$dateValue = $rawDate !== '' ? date('Y-m-d\TH:i', strtotime($rawDate)) : date('Y-m-d\TH:i');
$status = (string) ($old['status'] ?? $data['status'] ?? 'pending');
$action = BASE_URL . $routePath . ($isEdit ? '/' . rawurlencode((string) ($data['id'] ?? '')) . '/update' : '/store');
$inputClass = 'block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition';
$labelClass = 'text-xs font-semibold uppercase tracking-wider text-slate-700';
?>

<div class="space-y-6 max-w-5xl mx-auto">

  <!-- Top Navigation -->
  <div class="flex items-center justify-between">
    <div class="flex items-center gap-3">
      <a href="<?= BASE_URL . $routePath ?>" class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300" title="Kembali">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"></path><path d="m12 19-7-7 7-7"></path></svg>
      </a>
      <div>
        <h1 class="text-xl font-bold text-slate-800 leading-tight"><?= $escape($isEdit ? 'Edit' : 'Tambah') ?> Bimbingan <?= $escape($jenisLabel) ?></h1>
        <p class="text-sm text-slate-400 mt-0.5">Lengkapi detail sesi bimbingan mahasiswa.</p>
      </div>
    </div>
  </div>

  <!-- Flash / Errors -->
  <?php if (!empty($errors)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm" role="alert">
      <p class="font-semibold mb-2">Data belum dapat disimpan:</p>
      <ul class="list-disc list-inside space-y-1">
        <?php foreach ($errors as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if (!$isEdit && $selectedTask === ''): ?>
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100">
        <h2 class="text-sm font-bold text-slate-800">Pilih Mahasiswa Bimbingan</h2>
        <p class="mt-0.5 text-xs text-slate-500">Pilih mahasiswa yang berada di bawah bimbingan Anda untuk mencatat sesi bimbingan baru (status otomatis diterima).</p>
      </div>
      <div class="p-6 space-y-3">
        <?php foreach ($tasksList as $tRow): ?>
          <a href="<?= BASE_URL . $routePath ?>/create?tugas_akhir_id=<?= rawurlencode((string) $tRow['id']) ?>" class="block rounded-xl border border-slate-200 bg-white p-4 transition hover:border-primary/40 hover:bg-violet-50/40 focus:outline-none focus:ring-2 focus:ring-primary/20">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-center">
              <div class="min-w-0">
                <p class="font-semibold text-slate-800"><?= $escape($tRow['mahasiswa_nama']) ?></p>
                <p class="mt-0.5 text-xs text-slate-500">NIM <?= $escape($tRow['nim']) ?> · Kelas <?= $escape($tRow['kelas'] ?? '-') ?></p>
                <p class="mt-2 text-sm text-slate-700"><?= $escape($tRow['judul']) ?></p>
              </div>
              <span class="inline-flex shrink-0 items-center gap-1.5 text-xs font-semibold text-primary">
                Pilih Mahasiswa
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
              </span>
            </div>
          </a>
        <?php endforeach; ?>
        <?php if (empty($tasksList)): ?>
          <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center">
            <p class="text-sm font-semibold text-slate-700">Belum ada mahasiswa bimbingan</p>
            <p class="mt-1 text-xs text-slate-500">Anda belum memiliki mahasiswa dengan tugas akhir aktif.</p>
          </div>
        <?php endif; ?>
      </div>
    </section>
  <?php else: ?>
  <form method="post" action="<?= $action ?>" class="space-y-6">
    <?= Auth::csrfField() ?>
    <?php if (!$isEdit): ?>
      <input type="hidden" name="tugas_akhir_id" value="<?= $escape($selectedTask) ?>">
    <?php endif; ?>

    <!-- Card 1: Informasi Mahasiswa -->
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
        </div>
        <h2 class="text-sm font-bold text-slate-800">Informasi Mahasiswa</h2>
      </div>
      <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="md:col-span-2">
          <p class="<?= $labelClass ?> mb-1.5">Nama Mahasiswa</p>
          <p class="text-sm font-semibold text-slate-800"><?= $escape($infoNama) ?></p>
        </div>
        <div>
          <p class="<?= $labelClass ?> mb-1.5">NIM</p>
          <p class="text-sm font-medium text-slate-700"><?= $escape($infoNim) ?></p>
        </div>
        <div>
          <p class="<?= $labelClass ?> mb-1.5">Kelas</p>
          <p class="text-sm font-medium text-slate-700"><?= $escape($infoKelas) ?></p>
        </div>
        <div class="md:col-span-2">
          <p class="<?= $labelClass ?> mb-1.5">Judul Penelitian</p>
          <p class="text-sm text-slate-700 leading-relaxed"><?= $escape($infoJudul) ?></p>
        </div>
      </div>
    </section>

    <!-- Card 2: Detail Bimbingan -->
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg>
        </div>
        <h2 class="text-sm font-bold text-slate-800">Detail Bimbingan</h2>
      </div>
      <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="flex flex-col gap-1.5">
          <label for="tanggal_bimbingan" class="<?= $labelClass ?>">Tanggal & Waktu <span class="text-red-500">*</span></label>
          <input id="tanggal_bimbingan" type="datetime-local" name="tanggal_bimbingan" required value="<?= $escape($dateValue) ?>" class="<?= $inputClass ?>">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="tahapan" class="<?= $labelClass ?>">Tahapan <?= $isEdit ? '<span class="text-red-500">*</span>' : '' ?></label>
          <?php if ($isEdit): ?>
            <input id="tahapan" type="number" min="1" name="tahapan" required value="<?= $escape($old['tahapan'] ?? $data['tahapan'] ?? '1') ?>" class="<?= $inputClass ?>">
          <?php else: ?>
            <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700">
              Tahap <?= (int) ($nextTahapan ?? 1) ?> <span class="font-normal text-slate-500">(Otomatis)</span>
            </div>
          <?php endif; ?>
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="lokasi" class="<?= $labelClass ?>">Lokasi Bimbingan <span class="text-red-500">*</span></label>
          <input id="lokasi" type="text" maxlength="255" name="lokasi" required value="<?= $escape($old['lokasi'] ?? $data['lokasi'] ?? '') ?>" placeholder="Contoh: Ruang Dosen / Zoom Meeting" class="<?= $inputClass ?>">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="biaya" class="<?= $labelClass ?>">Biaya (Rp)</label>
          <input id="biaya" type="number" step="0.01" min="0" name="biaya" value="<?= $escape(($old['biaya'] ?? $data['biaya'] ?? '0') !== '' ? ($old['biaya'] ?? $data['biaya'] ?? '0') : '0') ?>" class="<?= $inputClass ?>">
        </div>
        <div class="md:col-span-2 flex flex-col gap-1.5">
          <label for="tujuan" class="<?= $labelClass ?>">Tujuan Bimbingan <span class="text-red-500">*</span></label>
          <textarea id="tujuan" name="tujuan" rows="3" required placeholder="Tuliskan tujuan bimbingan..." class="<?= $inputClass ?>"><?= $escape($old['tujuan'] ?? $data['tujuan'] ?? '') ?></textarea>
        </div>
        <div class="md:col-span-2 flex flex-col gap-1.5">
          <label for="hasil" class="<?= $labelClass ?>">Hasil Bimbingan <span class="text-red-500">*</span></label>
          <textarea id="hasil" name="hasil" rows="3" required placeholder="Tuliskan hasil bimbingan..." class="<?= $inputClass ?>"><?= $escape($old['hasil'] ?? $data['hasil'] ?? '') ?></textarea>
        </div>
      </div>
    </section>

    <!-- Card 3: Status -->
    <?php if ($isEdit): ?>
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>
        </div>
        <h2 class="text-sm font-bold text-slate-800">Status Bimbingan</h2>
      </div>
      <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="flex flex-col gap-1.5">
          <label for="status" class="<?= $labelClass ?>">Status</label>
          <select id="status" name="status" class="<?= $inputClass ?>">
            <option value="pending" <?= $status === 'pending' ? 'selected' : '' ?>>Menunggu</option>
            <option value="diterima" <?= $status === 'diterima' ? 'selected' : '' ?>>Diterima</option>
          </select>
        </div>
      </div>
      <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-end gap-3">
        <a href="<?= BASE_URL . $routePath ?>" class="inline-flex items-center justify-center px-5 py-2.5 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 transition">Batal</a>
        <button type="submit" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold px-6 py-2.5 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/50 transition-colors">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
          Simpan Bimbingan
        </button>
      </div>
    </section>
    <?php else: ?>
      <div class="flex items-center justify-end gap-3">
        <a href="<?= BASE_URL . $routePath ?>" class="inline-flex items-center justify-center px-5 py-2.5 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 transition">Batal</a>
        <button type="submit" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold px-6 py-2.5 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/50 transition-colors">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
          Simpan Bimbingan
        </button>
      </div>
    <?php endif; ?>
  </form>
  <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
