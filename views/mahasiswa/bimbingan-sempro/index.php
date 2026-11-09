<?php
$page = 'bimbingan-sempro';
$title = 'Bimbingan Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$statusLabels = [
    'pending'   => 'Menunggu',
    'diterima'  => 'Diterima',
    'ditolak'   => 'Ditolak',
    'dibatalkan'=> 'Dibatalkan',
];
?>

<div>

  <!-- 1. Header Halaman -->
  <div>
    <div>
      <h1>Bimbingan Seminar Proposal</h1>
      <p>Daftar riwayat dan pengajuan log bimbingan seminar proposal Anda.</p>
    </div>

    <!-- Tombol Tambah Bimbingan -->
    <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/create">
      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <line x1="5" y1="12" x2="19" y2="12"></line>
      </svg>
      <span>Ajukan Bimbingan</span>
    </a>
  </div>

  <!-- Flash Notifications -->
  <?php if (!empty($success)): ?>
    <div>
      <div>
        <svg viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
        </svg>
        <span><?= htmlspecialchars($success) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!empty($error)): ?>
    <div>
      <div>
        <svg viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
        </svg>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <!-- Ringkasan Informasi Tugas Akhir & Pembimbing -->
  <?php if (!empty($tugasAkhir)): ?>
    <div>
      <div>
        <span>Judul Penelitian</span>
        <h2><?= htmlspecialchars($tugasAkhir['judul'] ?? '-') ?></h2>
        <div>
          <span>Dosen Pembimbing: <strong><?= htmlspecialchars($tugasAkhir['dosen_nama'] ?? 'Belum Ditentukan') ?></strong></span>
          <span>&bull;</span>
          <span>Tahun Akademik: <strong><?= htmlspecialchars(($tugasAkhir['tahun_akademik_tahun'] ?? '-') . ' / ' . ucfirst((string) ($tugasAkhir['tahun_akademik_semester'] ?? '-'))) ?></strong></span>
        </div>
      </div>
      <div>
        <span>
          Total Bimbingan: <strong><?= count($bimbinganList) ?></strong>
        </span>
      </div>
    </div>
  <?php endif; ?>

  <!-- 2. Tabel Bimbingan (Sesuai Spesifikasi) -->
  <div>
    <div>
      <table>
        <thead>
          <tr>
            <th scope="col">No</th>
            <th scope="col">Topik Bimbingan</th>
            <th scope="col">Tanggal Bimbingan</th>
            <th scope="col">Tahapan</th>
            <th scope="col">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($bimbinganList)): ?>
            <tr>
              <td colspan="5">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                  <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                  <polyline points="14 2 14 8 20 8"></polyline>
                  <line x1="16" y1="13" x2="8" y2="13"></line>
                  <line x1="16" y1="17" x2="8" y2="17"></line>
                  <polyline points="10 9 9 9 8 9"></polyline>
                </svg>
                <p>Belum ada data bimbingan seminar proposal.</p>
                <p>Klik tombol "Ajukan Bimbingan" di atas untuk membuat log bimbingan baru.</p>
              </td>
            </tr>
          <?php else: ?>
            <?php $no = 0; foreach ($bimbinganList as $row): $no++; ?>
              <?php
                $tglFormatted = !empty($row['tanggal_bimbingan']) && strtotime((string)$row['tanggal_bimbingan']) !== false
                    ? date('d/m/Y H:i', strtotime((string)$row['tanggal_bimbingan']))
                    : '-';
                $st = (string)($row['status'] ?? 'pending');
                $badgeLabel = $statusLabels[$st] ?? ucfirst($st);
                $isEditable = ($st !== 'diterima');
              ?>
              <tr>
                <!-- No -->
                <td>
                  <?= $no ?>
                </td>

                <!-- Topik Bimbingan -->
                <td>
                  <div>
                    <?= htmlspecialchars($row['topik_bimbingan'] ?? '-') ?>
                  </div>
                  <div>
                    <span>
                      <?= htmlspecialchars($badgeLabel) ?>
                    </span>
                    <?php if (!empty($row['catatan'])): ?>
                      <span title="<?= htmlspecialchars($row['catatan']) ?>">
                        Catatan: <?= htmlspecialchars($row['catatan']) ?>
                      </span>
                    <?php endif; ?>
                  </div>
                </td>

                <!-- Tanggal Bimbingan (format: dd/mm/yyyy hh:ii) -->
                <td>
                  <?= htmlspecialchars($tglFormatted) ?>
                </td>

                <!-- Tahapan -->
                <td>
                  <span>
                    <?= htmlspecialchars((string)($row['tahapan'] ?? '1')) ?>
                  </span>
                </td>

                <!-- Aksi: Detail, Update, Delete -->
                <td>
                  <div>
                    <!-- Detail -->
                    <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $row['id'] ?>" title="Lihat Detail Bimbingan">
                      Detail
                    </a>

                    <?php if ($isEditable): ?>
                      <!-- Update -->
                      <a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $row['id'] ?>/edit" title="Edit Bimbingan">
                        Update
                      </a>

                      <!-- Delete -->
                      <form action="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan/<?= $row['id'] ?>/delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus bimbingan ini?');">
                        <?= Auth::csrfField() ?>
                        <button type="submit" title="Hapus Bimbingan">
                          Delete
                        </button>
                      </form>
                    <?php endif; ?>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

