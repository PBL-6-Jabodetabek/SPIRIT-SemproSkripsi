<?php
$page = 'bimbingan-skripsi';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit' : 'Ajukan') . ' Bimbingan Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$oldValue = static fn(string $key, string $default = ''): string => (string) ($old[$key] ?? $default);

$topikVal = $oldValue('topik_bimbingan', $bimbingan['topik_bimbingan'] ?? '');

$tglVal = '';
if (!empty($old['tanggal_bimbingan'])) {
    $tglVal = date('Y-m-d\TH:i', strtotime((string)$old['tanggal_bimbingan']));
} elseif (!empty($bimbingan['tanggal_bimbingan'])) {
    $tglVal = date('Y-m-d\TH:i', strtotime((string)$bimbingan['tanggal_bimbingan']));
} else {
    $tglVal = date('Y-m-d\TH:i');
}

$inputClass = 'block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
$labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-700';
?>

<div class="space-y-6 max-w-4xl mx-auto font-sans">

  <!-- Header & Back Button -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2">
    <div>
      <a href="<?= BASE_URL ?>/mahasiswa/skripsi/bimbingan" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary transition-colors">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
        <span>Kembali ke Daftar Bimbingan</span>
      </a>
      <h1 class="text-xl font-bold text-slate-800 tracking-tight mt-2">
        <?= $isEdit ? 'Edit Bimbingan Skripsi' : 'Ajukan Bimbingan Skripsi' ?>
      </h1>
      <p class="text-sm text-slate-500 mt-0.5">
        <?= $isEdit ? 'Perbarui informasi dan dokumen lampiran log bimbingan skripsi Anda.' : 'Lengkapi formulir untuk mencatat log bimbingan tugas akhir / skripsi baru.' ?>
      </p>
    </div>
  </div>

  <!-- Flash Error / Errors -->
  <?php if (!empty($error)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center gap-2.5 shadow-sm">
      <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
      </svg>
      <span><?= htmlspecialchars($error) ?></span>
    </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="p-4 rounded-xl border border-red-200 bg-red-50 text-sm text-red-800 shadow-sm">
      <p class="mb-1 font-bold">Terdapat kesalahan pengisian data:</p>
      <ul class="list-inside list-disc space-y-1">
        <?php foreach ($errors as $msg): ?>
          <li><?= htmlspecialchars($msg) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($isEdit && ($bimbingan['status'] ?? '') === 'ditolak'): ?>
    <div class="p-4 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-sm font-medium flex items-start gap-3 shadow-sm">
      <svg class="w-5 h-5 text-amber-600 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
      </svg>
      <div>
        <p class="font-bold">Bimbingan ini sebelumnya ditolak oleh Dosen.</p>
        <p class="mt-0.5 text-xs text-amber-700">Jika Anda memperbarui bimbingan ini, status akan otomatis kembali menjadi <strong>Menunggu (Pending)</strong> untuk ditinjau ulang oleh Dosen Pembimbing.</p>
        <?php if (!empty($bimbingan['catatan'])): ?>
          <p class="mt-2 text-xs text-slate-700 bg-white/80 p-2.5 rounded-lg border border-amber-200"><strong>Catatan Dosen:</strong> <?= htmlspecialchars($bimbingan['catatan']) ?></p>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Card Form -->
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden p-6 sm:p-8">
    <form action="<?= $isEdit ? BASE_URL . '/mahasiswa/skripsi/bimbingan/' . $bimbingan['id'] . '/update' : BASE_URL . '/mahasiswa/skripsi/bimbingan/store' ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
      <?= Auth::csrfField() ?>

      <!-- Info Tahapan & Dosen -->
      <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
        <div>
          <span class="text-slate-400 font-medium uppercase tracking-wider">Tahapan Bimbingan</span>
          <div class="text-sm font-bold text-slate-800 mt-0.5">
            Bimbingan Ke-<?= htmlspecialchars((string)($isEdit ? ($bimbingan['tahapan'] ?? '1') : ($nextTahapan ?? '1'))) ?>
          </div>
        </div>
        <div>
          <span class="text-slate-400 font-medium uppercase tracking-wider">Dosen Pembimbing</span>
          <div class="text-sm font-bold text-slate-800 mt-0.5">
            <?= htmlspecialchars($tugasAkhir['dosen_nama'] ?? 'Dosen Pembimbing') ?>
          </div>
        </div>
        <div>
          <span class="text-slate-400 font-medium uppercase tracking-wider">Tipe Bimbingan</span>
          <div class="text-sm font-bold text-primary mt-0.5">
            Tugas Akhir / Skripsi
          </div>
        </div>
      </div>

      <!-- Topik Bimbingan -->
      <div>
        <label for="topik_bimbingan" class="<?= $labelClass ?>">
          Topik Bimbingan <span class="text-red-500">*</span>
        </label>
        <textarea id="topik_bimbingan" name="topik_bimbingan" rows="4" required maxlength="255" placeholder="Tuliskan pokok bahasan atau materi yang dibahas dalam bimbingan skripsi ini..." class="<?= $inputClass ?> resize-y"><?= htmlspecialchars($topikVal) ?></textarea>
        <p class="mt-1.5 text-xs text-slate-400">Ringkasan pokok bahasan bimbingan skripsi (maksimal 255 karakter).</p>
      </div>

      <!-- Tanggal Bimbingan -->
      <div>
        <label for="tanggal_bimbingan" class="<?= $labelClass ?>">
          Tanggal &amp; Waktu Bimbingan <span class="text-red-500">*</span>
        </label>
        <input type="datetime-local" id="tanggal_bimbingan" name="tanggal_bimbingan" required value="<?= htmlspecialchars($tglVal) ?>" class="<?= $inputClass ?> sm:max-w-md">
        <p class="mt-1.5 text-xs text-slate-400">Waktu pelaksanaan pertemuan bimbingan dengan dosen pembimbing.</p>
      </div>

      <!-- File Lampiran (Upload ke S3) -->
      <div>
        <label for="file_lampiran" class="<?= $labelClass ?>">
          File Lampiran <?= $isEdit ? '<span class="text-slate-400 font-normal normal-case">(opsional, biarkan kosong jika tidak diganti)</span>' : '<span class="text-red-500">*</span>' ?>
        </label>
        <input type="file" id="file_lampiran" name="file_lampiran" <?= $isEdit ? '' : 'required' ?> accept=".pdf,.doc,.docx,.zip,.rar" class="block w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 file:transition-colors file:cursor-pointer border border-slate-300 rounded-xl bg-white p-1.5 focus:outline-none focus:border-primary">
        <p class="mt-1.5 text-xs text-slate-400">Format yang didukung: PDF, DOC, DOCX, ZIP, atau RAR (Maksimal 10MB). Berkas akan disimpan di server cloud S3.</p>

        <?php if ($isEdit && !empty($bimbingan['file_lampiran'])): ?>
          <div class="mt-2.5 flex items-center gap-2 text-xs">
            <span class="text-slate-500">File saat ini:</span>
            <a href="<?= htmlspecialchars($bimbingan['file_lampiran']) ?>" target="_blank" rel="noopener noreferrer" class="font-semibold text-primary hover:underline inline-flex items-center gap-1">
              <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path>
                <circle cx="12" cy="12" r="3"></circle>
              </svg>
              <span>Lihat Dokumen Terlampir</span>
            </a>
          </div>
        <?php endif; ?>
      </div>

      <!-- Tombol Aksi -->
      <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
        <a href="<?= BASE_URL ?>/mahasiswa/skripsi/bimbingan" class="px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-sm font-semibold text-slate-700 hover:bg-slate-50 transition-colors">
          Batal
        </a>
        <button type="submit" class="inline-flex items-center justify-center rounded-xl bg-primary px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
          <?= $isEdit ? 'Simpan Perubahan' : 'Kirim Bimbingan' ?>
        </button>
      </div>

    </form>
  </div>

</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

