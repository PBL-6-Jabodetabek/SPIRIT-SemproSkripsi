<?php
// Format Nama Lengkap Beserta Gelar
$namaGelar = trim(($dosen['gelar_depan'] ? $dosen['gelar_depan'] . ' ' : '') . $dosen['nama_lengkap'] . ($dosen['gelar_belakang'] ? ', ' . $dosen['gelar_belakang'] : ''));
$title = 'Detail Akun Dosen - ' . htmlspecialchars($namaGelar);
require_once __DIR__ . '/../../layout/header.php';

// Helper format tanggal Indonesia (contoh: 28 Oktober 2026, 13:33 WIB)
if (!function_exists('formatTanggalIndo')) {
    function formatTanggalIndo(?string $datetime): string {
        if (empty($datetime)) return '-';
        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
        ];
        $timestamp = strtotime($datetime);
        if (!$timestamp) return htmlspecialchars($datetime);
        
        $hari   = date('j', $timestamp);
        $bulan  = $bulanIndo[(int)date('n', $timestamp)];
        $tahun  = date('Y', $timestamp);
        $jam    = date('H:i', $timestamp);
        return "{$hari} {$bulan} {$tahun}, {$jam} WIB";
    }
}

// Helper inisial nama
if (!function_exists('getInisialNama')) {
    function getInisialNama(string $nama): string {
        $kata = preg_split('/\s+/', trim($nama));
        $inisial = '';
        foreach (array_slice($kata, 0, 2) as $k) {
            $inisial .= strtoupper($k[0] ?? '');
        }
        return $inisial ?: 'DS';
    }
}

$inisial = getInisialNama($dosen['nama_lengkap'] ?? 'Dosen');
$isActive = !empty($dosen['is_active']);
?>

<div class="space-y-6 max-w-5xl mx-auto">

  <!-- 1. TOP HEADER (Navigasi & Aksi) -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2">
    <!-- Kiri: Tombol Back -->
    <a href="<?= BASE_URL ?>/admin/dosen" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary transition-colors">
      <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="19" y1="12" x2="5" y2="12"></line>
        <polyline points="12 19 5 12 12 5"></polyline>
      </svg>
      <span>Kembali ke Daftar Dosen</span>
    </a>

    <!-- Kanan: Tombol Edit & Hapus Sejajar -->
    <div class="flex items-center gap-3">
      <!-- Tombol Edit Akun -->
      <a href="<?= BASE_URL ?>/admin/dosen/<?= $dosen['id'] ?>/edit" class="inline-flex items-center gap-2 bg-primary hover:bg-primaryhover text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition-colors duration-150">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
          <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
        </svg>
        <span>Edit Akun</span>
      </a>

      <!-- Tombol Hapus Akun -->
      <form action="<?= BASE_URL ?>/admin/dosen/<?= $dosen['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun dosen <?= htmlspecialchars(addslashes($dosen['nama_lengkap'])) ?>? Data yang dihapus tidak dapat dipulihkan kembali.');">
        <button type="submit" class="inline-flex items-center gap-2 bg-white hover:bg-red-50 text-red-600 border border-red-300 px-4 py-2.5 rounded-xl text-xs font-semibold transition-colors duration-150">
          <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <polyline points="3 6 5 6 21 6"></polyline>
            <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
            <line x1="10" y1="11" x2="10" y2="17"></line>
            <line x1="14" y1="11" x2="14" y2="17"></line>
          </svg>
          <span>Hapus Akun</span>
        </button>
      </form>
    </div>
  </div>

  <!-- 2. PROFILE CARD (Bagian Atas - Full Width) -->
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 md:p-8">
    <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6 text-center sm:text-left">
      
      <!-- Avatar Besar Lingkaran -->
      <div class="w-24 h-24 rounded-full bg-primary/10 text-primary font-bold text-2xl flex items-center justify-center border border-primary/20 shrink-0 shadow-sm">
        <?= htmlspecialchars($inisial) ?>
      </div>

      <!-- Info Profil Utama -->
      <div class="flex-1 min-w-0">
        <h1 class="text-2xl font-bold text-slate-800 tracking-tight">
          <?= htmlspecialchars($namaGelar) ?>
        </h1>

        <!-- Baris NIP & NIDN -->
        <div class="text-sm text-slate-500 mt-1.5 flex flex-wrap items-center justify-center sm:justify-start gap-y-1 gap-x-4">
          <span>NIP: <strong class="text-slate-700"><?= htmlspecialchars($dosen['nip'] ?: '-') ?></strong></span>
          <span class="text-slate-300 hidden sm:inline">&bull;</span>
          <span>NIDN: <strong class="text-slate-700"><?= htmlspecialchars($dosen['nidn'] ?: '-') ?></strong></span>
          <span class="text-slate-300 hidden sm:inline">&bull;</span>
          <span><?= htmlspecialchars(($dosen['jenjang'] ? $dosen['jenjang'] . ' - ' : '') . ($dosen['nama_prodi'] ?? 'Program Studi -')) ?></span>
        </div>

        <!-- Badge Status Akun -->
        <div class="mt-4">
          <?php if ($isActive): ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 border border-emerald-200">
              <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
              </svg>
              <span>Akun Aktif</span>
            </span>
          <?php else: ?>
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
              <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
              </svg>
              <span>Tidak Aktif</span>
            </span>
          <?php endif; ?>
        </div>
      </div>

    </div>
  </div>

  <!-- 3. DETAIL INFORMASI (Grid 2 Kolom) -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

    <!-- Card 1: Informasi Pribadi -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 flex flex-col justify-between">
      <div>
        <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100 mb-5">
          <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
          </div>
          <h2 class="text-base font-bold text-slate-800">Informasi Pribadi</h2>
        </div>

        <div class="space-y-3">
          <!-- Nama Asli (Tanpa Gelar) -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Nama Asli (Tanpa Gelar)</p>
            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($dosen['nama_lengkap'] ?: '-') ?></p>
          </div>

          <!-- Gelar Depan -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Gelar Depan</p>
            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($dosen['gelar_depan'] ?: '-') ?></p>
          </div>

          <!-- Gelar Belakang -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Gelar Belakang</p>
            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($dosen['gelar_belakang'] ?: '-') ?></p>
          </div>

          <!-- Nomor Induk Pegawai (NIP) -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Nomor Induk Pegawai (NIP)</p>
            <p class="text-sm font-medium text-slate-800 font-mono"><?= htmlspecialchars($dosen['nip'] ?: '-') ?></p>
          </div>

          <!-- Nomor Induk Dosen Nasional (NIDN) -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Nomor Induk Dosen Nasional (NIDN)</p>
            <p class="text-sm font-medium text-slate-800 font-mono"><?= htmlspecialchars($dosen['nidn'] ?: '-') ?></p>
          </div>
        </div>
      </div>
    </div>

    <!-- Card 2: Informasi Akademik & Akun -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 flex flex-col justify-between">
      <div>
        <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100 mb-5">
          <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
              <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
            </svg>
          </div>
          <h2 class="text-base font-bold text-slate-800">Informasi Akademik &amp; Akun</h2>
        </div>

        <div class="space-y-3">
          <!-- Program Studi -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Program Studi</p>
            <p class="text-sm font-medium text-slate-800">
              <?= htmlspecialchars(($dosen['jenjang'] ? $dosen['jenjang'] . ' - ' : '') . ($dosen['nama_prodi'] ?? '-')) ?>
              <?php if (!empty($dosen['kode_prodi'])): ?>
                <span class="text-xs font-normal text-slate-400">(Kode: <?= htmlspecialchars($dosen['kode_prodi']) ?>)</span>
              <?php endif; ?>
            </p>
          </div>

          <!-- Email Akun -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Email Akun (Login)</p>
            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($dosen['email'] ?: '-') ?></p>
          </div>

          <!-- Role Pengguna -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Peran Pengguna (Role)</p>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-semibold bg-purple-100 text-primary">
              <?= htmlspecialchars(ucfirst($dosen['role'] ?? 'Dosen')) ?>
            </span>
          </div>

          <!-- Waktu Dibuat -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Waktu Dibuat</p>
            <p class="text-sm font-medium text-slate-800"><?= formatTanggalIndo($dosen['created_at'] ?? null) ?></p>
          </div>

          <!-- Terakhir Diperbarui -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Terakhir Diperbarui</p>
            <p class="text-sm font-medium text-slate-800"><?= formatTanggalIndo($dosen['updated_at'] ?? null) ?></p>
          </div>
        </div>
      </div>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
