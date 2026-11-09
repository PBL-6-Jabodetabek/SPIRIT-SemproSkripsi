<?php
$page = 'bimbingan-sempro';
$title = 'Detail Bimbingan Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$st = (string)($bimbingan['status'] ?? 'pending');
$statusLabels = [
    'pending'   => 'Menunggu Persetujuan',
    'diterima'  => 'Diterima',
    'ditolak'   => 'Ditolak',
    'dibatalkan'=> 'Dibatalkan',
];
$badgeLabel = $statusLabels[$st] ?? ucfirst($st);

$isEditable = ($st !== 'diterima');

if (!function_exists('formatTanggalIndoBimbingan')) {
    function formatTanggalIndoBimbingan(?string $datetime): string {
        if (empty($datetime)) return '-';
        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $ts = strtotime($datetime);
        if (!$ts) return htmlspecialchars($datetime);
        $hari  = date('j', $ts);
        $bulan = $bulanIndo[(int)date('n', $ts)] ?? '';
        $tahun = date('Y', $ts);
        $jam   = date('H:i', $ts);
        return "{$hari} {$bulan} {$tahun}, {$jam} WIB";
    }
}

$dosenGelar = trim(($bimbingan['gelar_depan'] ? $bimbingan['gelar_depan'] . ' ' : '') . ($bimbingan['dosen_nama'] ?? '-') . ($bimbingan['gelar_belakang'] ? ', ' . $bimbingan['gelar_belakang'] : ''));
?>

<div>

  <!-- 1. Header & Tombol Aksi -->
  <div>
    <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="19" y1="12" x2="5" y2="12"></line>
        <polyline points="12 19 5 12 12 5"></polyline>
      </svg>
      <span>Kembali ke Daftar Bimbingan</span>
    </a>

    <?php if ($isEditable): ?>
      <div>
        <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $bimbingan['id'] ?>/edit">
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
            <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
          </svg>
          <span>Edit Bimbingan</span>
        </a>

        <form action="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $bimbingan['id'] ?>/delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data bimbingan ini?');">
          <?= Auth::csrfField() ?>
          <button type="submit">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="3 6 5 6 21 6"></polyline>
              <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
              <line x1="10" y1="11" x2="10" y2="17"></line>
              <line x1="14" y1="11" x2="14" y2="17"></line>
            </svg>
            <span>Hapus</span>
          </button>
        </form>
      </div>
    <?php endif; ?>
  </div>

  <!-- 2. Card Utama: Status & Detail Bimbingan -->
  <div>
    <div>
      <div>
        <span>
          <?= htmlspecialchars($badgeLabel) ?>
        </span>
        <h1>
          Bimbingan Seminar Proposal Ke-<?= htmlspecialchars((string)($bimbingan['tahapan'] ?? '1')) ?>
        </h1>
        <p>
          Dilaksanakan pada: <strong><?= formatTanggalIndoBimbingan($bimbingan['tanggal_bimbingan'] ?? null) ?></strong>
        </p>
      </div>

    </div>

    <!-- Konten Bimbingan -->
    <div>
      <div>
        <h3>Topik Bimbingan</h3>
        <p>
          <?= htmlspecialchars($bimbingan['topik_bimbingan'] ?? '-') ?>
        </p>
      </div>

      <div>
        <h3>Catatan Dosen Pembimbing</h3>
        <?php if (!empty($bimbingan['catatan'])): ?>
          <p>
            <?= htmlspecialchars($bimbingan['catatan']) ?>
          </p>
        <?php else: ?>
          <p>
            Belum ada catatan atau revisi dari dosen pembimbing.
          </p>
        <?php endif; ?>
      </div>

      <div>
        <div>Diajukan pada: <span><?= formatTanggalIndoBimbingan($bimbingan['created_at'] ?? null) ?></span></div>
        <div>Terakhir diperbarui: <span><?= formatTanggalIndoBimbingan($bimbingan['updated_at'] ?? null) ?></span></div>
      </div>
    </div>
  </div>

  <!-- 3. Grid Kolom: Data Tugas Akhir & Tahun Akademik -->
  <div>

    <!-- Card Data Tugas Akhir (2 Kolom) -->
    <div>
      <div>
        <h2>Informasi Tugas Akhir</h2>
        <span>
          <?= htmlspecialchars(ucwords(str_replace('_', ' ', (string)($bimbingan['tugas_akhir_status'] ?? '')))) ?>
        </span>
      </div>

      <div>
        <span>Judul Penelitian</span>
        <h3><?= htmlspecialchars($bimbingan['tugas_akhir_judul'] ?? '-') ?></h3>
        <?php if (!empty($bimbingan['tugas_akhir_sub_judul'])): ?>
          <p><?= htmlspecialchars($bimbingan['tugas_akhir_sub_judul']) ?></p>
        <?php endif; ?>
      </div>

      <div>
        <span>Dosen Pembimbing</span>
        <p><?= htmlspecialchars($dosenGelar ?: 'Belum Ditentukan') ?></p>
        <?php if (!empty($bimbingan['dosen_nidn']) || !empty($bimbingan['dosen_nip'])): ?>
          <p>
            <?= !empty($bimbingan['dosen_nidn']) ? 'NIDN: ' . htmlspecialchars($bimbingan['dosen_nidn']) : '' ?>
            <?= (!empty($bimbingan['dosen_nidn']) && !empty($bimbingan['dosen_nip'])) ? ' • ' : '' ?>
            <?= !empty($bimbingan['dosen_nip']) ? 'NIP: ' . htmlspecialchars($bimbingan['dosen_nip']) : '' ?>
          </p>
        <?php endif; ?>
      </div>

      <?php if (!empty($bimbingan['tugas_akhir_abstrak'])): ?>
        <div>
          <span>Abstrak</span>
          <p>
            <?= htmlspecialchars($bimbingan['tugas_akhir_abstrak']) ?>
          </p>
        </div>
      <?php endif; ?>
    </div>

    <!-- Card Data Tahun Akademik (1 Kolom) -->
    <div>
      <div>
        <div>
          <h2>Tahun Akademik</h2>
        </div>

        <div>
          <div>
            <span>Tahun Ajaran</span>
            <div>
              <?= htmlspecialchars($bimbingan['tahun_akademik_tahun'] ?? '-') ?>
            </div>
          </div>

          <div>
            <span>Semester</span>
            <div>
              <?= htmlspecialchars(ucfirst((string)($bimbingan['tahun_akademik_semester'] ?? '-'))) ?>
            </div>
          </div>

          <div>
            <span>Jenis Sidang / Bimbingan</span>
            <div>
              Seminar Proposal (Sempro)
            </div>
          </div>
        </div>
      </div>

      <div>
        <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan">
          Lihat Semua Log Bimbingan
        </a>
      </div>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

