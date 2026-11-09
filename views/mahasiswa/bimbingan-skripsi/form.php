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
?>

<div>

  <!-- Header & Back Button -->
  <div>
    <div>
      <a href="<?= BASE_URL ?>/mahasiswa/skripsi/bimbingan">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <line x1="19" y1="12" x2="5" y2="12"></line>
          <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
        <span>Kembali ke Daftar Bimbingan</span>
      </a>
      <h1>
        <?= $isEdit ? 'Edit Bimbingan Skripsi' : 'Ajukan Bimbingan Skripsi' ?>
      </h1>
      <p>
        <?= $isEdit ? 'Perbarui informasi log bimbingan skripsi Anda.' : 'Lengkapi formulir untuk mencatat log bimbingan tugas akhir / skripsi baru.' ?>
      </p>
    </div>
  </div>

  <!-- Flash Error / Errors -->
  <?php if (!empty($error)): ?>
    <div>
      <svg viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
      </svg>
      <span><?= htmlspecialchars($error) ?></span>
    </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div>
      <p>Terdapat kesalahan pengisian data:</p>
      <ul>
        <?php foreach ($errors as $msg): ?>
          <li><?= htmlspecialchars($msg) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($isEdit && ($bimbingan['status'] ?? '') === 'ditolak'): ?>
    <div>
      <svg viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
      </svg>
      <div>
        <p>Bimbingan ini sebelumnya ditolak oleh Dosen.</p>
        <p>Jika Anda memperbarui bimbingan ini, status akan otomatis kembali menjadi <strong>Menunggu (Pending)</strong> untuk ditinjau ulang oleh Dosen Pembimbing.</p>
        <?php if (!empty($bimbingan['catatan'])): ?>
          <p><strong>Catatan Dosen:</strong> <?= htmlspecialchars($bimbingan['catatan']) ?></p>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>

  <!-- Card Form -->
  <div>
    <form action="<?= $isEdit ? BASE_URL . '/mahasiswa/skripsi/bimbingan/' . $bimbingan['id'] . '/update' : BASE_URL . '/mahasiswa/skripsi/bimbingan/store' ?>" method="POST">
      <?= Auth::csrfField() ?>

      <!-- Info Tahapan & Dosen -->
      <div>
        <div>
          <span>Tahapan Bimbingan</span>
          <div>
            Bimbingan Ke-<?= htmlspecialchars((string)($isEdit ? ($bimbingan['tahapan'] ?? '1') : ($nextTahapan ?? '1'))) ?>
          </div>
        </div>
        <div>
          <span>Dosen Pembimbing</span>
          <div>
            <?= htmlspecialchars($tugasAkhir['dosen_nama'] ?? 'Dosen Pembimbing') ?>
          </div>
        </div>
        <div>
          <span>Tipe Bimbingan</span>
          <div>
            Tugas Akhir / Skripsi
          </div>
        </div>
      </div>

      <!-- Topik Bimbingan -->
      <div>
        <label for="topik_bimbingan">
          Topik Bimbingan <span>*</span>
        </label>
        <textarea id="topik_bimbingan" name="topik_bimbingan" rows="4" required maxlength="255" placeholder="Tuliskan pokok bahasan atau materi yang dibahas dalam bimbingan skripsi ini..."><?= htmlspecialchars($topikVal) ?></textarea>
        <p>Ringkasan pokok bahasan bimbingan skripsi (maksimal 255 karakter).</p>
      </div>

      <!-- Tanggal Bimbingan -->
      <div>
        <label for="tanggal_bimbingan">
          Tanggal &amp; Waktu Bimbingan <span>*</span>
        </label>
        <input type="datetime-local" id="tanggal_bimbingan" name="tanggal_bimbingan" required value="<?= htmlspecialchars($tglVal) ?>">
        <p>Waktu pelaksanaan pertemuan bimbingan dengan dosen pembimbing.</p>
      </div>

      <!-- Tombol Aksi -->
      <div>
        <a href="<?= BASE_URL ?>/mahasiswa/skripsi/bimbingan">
          Batal
        </a>
        <button type="submit">
          <?= $isEdit ? 'Simpan Perubahan' : 'Kirim Bimbingan' ?>
        </button>
      </div>

    </form>
  </div>

</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

