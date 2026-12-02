<?php
$page = 'bimbingan-sempro';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit' : 'Ajukan') . ' Bimbingan Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$oldValue = static fn(string $key, string $default = ''): string => (string) ($old[$key] ?? $default);

$lokasiVal = $oldValue('lokasi', $bimbingan['lokasi'] ?? '');
$tujuanVal = $oldValue('tujuan', $bimbingan['tujuan'] ?? '');
$hasilVal  = $oldValue('hasil', $bimbingan['hasil'] ?? '');
$biayaVal  = $oldValue('biaya', isset($bimbingan['biaya']) ? (string) $bimbingan['biaya'] : '0');

$tglVal = '';
if (!empty($old['tanggal_bimbingan'])) {
    $tglVal = date('Y-m-d\TH:i', strtotime((string)$old['tanggal_bimbingan']));
} elseif (!empty($bimbingan['tanggal_bimbingan'])) {
    $tglVal = date('Y-m-d\TH:i', strtotime((string)$bimbingan['tanggal_bimbingan']));
} else {
    $tglVal = date('Y-m-d\TH:i');
}
?>

<div class="space-y-6 max-w-4xl mx-auto">

  <!-- Header & Back Button -->
  <div class="flex flex-col gap-4">
    <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan" class="inline-flex items-center gap-2 self-start text-sm font-semibold text-slate-500 hover:text-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-md px-1 py-0.5">
      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="19" y1="12" x2="5" y2="12"></line>
        <polyline points="12 19 5 12 12 5"></polyline>
      </svg>
      <span>Kembali ke Daftar Bimbingan</span>
    </a>
    <div class="flex items-center gap-3">
      <div class="w-10 h-10 rounded-xl bg-primary/10 text-primary flex items-center justify-center shrink-0">
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
        </svg>
      </div>
      <div>
        <h1 class="text-xl font-bold text-slate-800 tracking-tight">
          <?= $isEdit ? 'Edit Bimbingan Seminar Proposal' : 'Ajukan Bimbingan Seminar Proposal' ?>
        </h1>
        <p class="text-sm text-slate-500 mt-0.5">
          <?= $isEdit ? 'Perbarui informasi log bimbingan Anda.' : 'Lengkapi formulir untuk mencatat bimbingan seminar proposal baru.' ?>
        </p>
      </div>
    </div>
  </div>

  <!-- Flash Error / Errors -->
  <?php if (!empty($error)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center gap-2 shadow-sm" role="alert">
      <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
      </svg>
      <span><?= htmlspecialchars($error) ?></span>
    </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm" role="alert">
      <p class="font-semibold mb-2">Terdapat kesalahan pengisian data:</p>
      <ul class="list-disc list-inside space-y-1">
        <?php foreach ($errors as $msg): ?>
          <li><?= htmlspecialchars($msg) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form action="<?= $isEdit ? BASE_URL . '/mahasiswa/sempro/bimbingan/' . $bimbingan['id'] . '/update' : BASE_URL . '/mahasiswa/sempro/bimbingan/store' ?>" method="POST" class="space-y-6">
    <?= Auth::csrfField() ?>

    <!-- Card 1: Informasi Tugas Akhir -->
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
            <path d="M14 2v6h6M8 13h8M8 17h8"></path>
          </svg>
        </div>
        <h2 class="text-sm font-bold text-slate-800">Informasi Tugas Akhir</h2>
      </div>
      <div class="p-6 space-y-5">
        <div>
          <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Penelitian</p>
          <p class="mt-1 text-sm font-semibold text-slate-800 leading-relaxed"><?= htmlspecialchars($tugasAkhir['judul'] ?? '-') ?></p>
          <?php if (!empty($tugasAkhir['sub_judul'])): ?>
            <p class="mt-1 text-xs text-slate-500"><?= htmlspecialchars($tugasAkhir['sub_judul']) ?></p>
          <?php endif; ?>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-5 border-t border-slate-100">
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen Pembimbing</p>
            <p class="mt-1 text-sm font-medium text-slate-800"><?= htmlspecialchars($tugasAkhir['dosen_nama'] ?? 'Dosen Pembimbing') ?></p>
          </div>
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tipe Bimbingan</p>
            <p class="mt-1 text-sm font-medium text-slate-800">Seminar Proposal (Sempro)</p>
          </div>
        </div>
        <div class="pt-5 border-t border-slate-100">
          <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tahapan Bimbingan</p>
          <span class="mt-1.5 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary border border-primary/20">
            Bimbingan Ke-<?= htmlspecialchars((string)($isEdit ? ($bimbingan['tahapan'] ?? '1') : ($nextTahapan ?? '1'))) ?>
          </span>
        </div>
      </div>
    </section>

    <!-- Card 2: Detail Bimbingan -->
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <rect x="3" y="4" width="18" height="18" rx="2"></rect>
            <path d="M16 2v4M8 2v4M3 10h18"></path>
          </svg>
        </div>
        <h2 class="text-sm font-bold text-slate-800">Detail Bimbingan</h2>
      </div>
      <div class="p-6 space-y-5">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
          <div>
            <label for="tanggal_bimbingan" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
              Tanggal &amp; Waktu Bimbingan <span class="text-red-500">*</span>
            </label>
            <input type="datetime-local" id="tanggal_bimbingan" name="tanggal_bimbingan" required value="<?= htmlspecialchars($tglVal) ?>"
                   class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition">
            <p class="mt-1.5 text-xs text-slate-400">Waktu pelaksanaan pertemuan bimbingan.</p>
          </div>
          <div>
            <label for="biaya" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
              Biaya (Rp)
            </label>
            <input type="number" id="biaya" name="biaya" step="0.01" min="0" value="<?= htmlspecialchars($biayaVal !== '' ? $biayaVal : '0') ?>"
                   class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition">
            <p class="mt-1.5 text-xs text-slate-400">Default 0 jika tidak diisi atau tidak ada biaya.</p>
          </div>
        </div>
        <div>
          <label for="lokasi" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            Lokasi Bimbingan <span class="text-red-500">*</span>
          </label>
          <input type="text" id="lokasi" name="lokasi" required maxlength="255" value="<?= htmlspecialchars($lokasiVal) ?>" placeholder="Contoh: Ruang Dosen / Zoom Meeting"
                 class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition">
        </div>
        <div>
          <label for="tujuan" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            Tujuan Bimbingan <span class="text-red-500">*</span>
          </label>
          <textarea id="tujuan" name="tujuan" rows="3" required placeholder="Tuliskan tujuan atau materi yang ingin dikonsultasikan..."
                    class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition"><?= htmlspecialchars($tujuanVal) ?></textarea>
        </div>
        <div>
          <label for="hasil" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            Hasil Bimbingan <span class="text-red-500">*</span>
          </label>
          <textarea id="hasil" name="hasil" rows="3" required placeholder="Tuliskan hasil atau kesimpulan dari sesi bimbingan ini..."
                    class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition"><?= htmlspecialchars($hasilVal) ?></textarea>
        </div>
      </div>
    </section>

    <!-- Card 3: Status (Hanya saat Edit) -->
    <?php if ($isEdit): ?>
      <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
          <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M12 20h9"></path>
              <path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path>
            </svg>
          </div>
          <h2 class="text-sm font-bold text-slate-800">Status Bimbingan</h2>
        </div>
        <div class="p-6 grid grid-cols-1 sm:grid-cols-2 gap-5">
          <div>
            <label for="status-display" class="block text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Status</label>
            <select id="status-display" disabled
                    class="block w-full bg-slate-50 border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-600 disabled:cursor-not-allowed">
              <option selected><?= htmlspecialchars(ucfirst((string)($bimbingan['status'] ?? 'pending'))) ?></option>
            </select>
            <p class="mt-1.5 text-xs text-slate-400">Status hanya dapat diubah oleh dosen pembimbing.</p>
          </div>
        </div>
      </section>
    <?php endif; ?>

    <!-- Tombol Aksi -->
    <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
      <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan"
         class="inline-flex items-center justify-center px-5 py-2.5 bg-white border border-slate-300 text-slate-700 text-sm font-semibold rounded-lg hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 transition">
        Batal
      </a>
      <button type="submit"
              class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold px-6 py-2.5 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/50 transition-colors">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
          <polyline points="17 21 17 13 7 13 7 21"></polyline>
          <polyline points="7 3 7 8 15 8"></polyline>
        </svg>
        <?= $isEdit ? 'Simpan Perubahan' : 'Kirim Bimbingan' ?>
      </button>
    </div>

  </form>

</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
