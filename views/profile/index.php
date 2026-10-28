<?php
$profile = $profile ?? [];

$namaLengkap = trim((string) ($profile['nama_lengkap'] ?? ''));
if ($namaLengkap === '') {
    $namaLengkap = 'Pengguna';
}

$role       = strtolower((string) ($profile['role'] ?? ''));
$roleLabels = [
    'admin'     => 'Admin',
    'dosen'     => 'Dosen',
    'mahasiswa' => 'Mahasiswa',
];
$roleLabel  = $roleLabels[$role] ?? ($role !== '' ? ucfirst($role) : 'Pengguna');

$gelarDepan    = trim((string) ($profile['gelar_depan'] ?? ''));
$gelarBelakang = trim((string) ($profile['gelar_belakang'] ?? ''));

$namaTampil = $namaLengkap;
if ($role === 'dosen') {
    $namaTampil = trim(
        ($gelarDepan !== '' ? $gelarDepan . ' ' : '')
        . $namaLengkap
        . ($gelarBelakang !== '' ? ', ' . $gelarBelakang : '')
    );
}

$gelarTampil = trim(
    $gelarDepan
    . ($gelarDepan !== '' && $gelarBelakang !== '' ? ', ' : '')
    . $gelarBelakang
);
if ($gelarTampil === '') {
    $gelarTampil = '-';
}

$isActive = !empty($profile['is_active']);

$namaProdi    = trim((string) ($profile['nama_prodi'] ?? ''));
$kodeProdi    = trim((string) ($profile['kode_prodi'] ?? ''));
$jenjangProdi = trim((string) ($profile['jenjang'] ?? ''));

$labelProdi = '-';
if ($namaProdi !== '') {
    $labelProdi = ($jenjangProdi !== '' ? $jenjangProdi . ' - ' : '') . $namaProdi;
}

if (!function_exists('formatTanggalIndo')) {
    function formatTanggalIndo(?string $datetime): string
    {
        if (empty($datetime)) {
            return '-';
        }

        $bulanIndo = [
            1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
            5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
            9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
        ];

        $timestamp = strtotime($datetime);
        if (!$timestamp) {
            return htmlspecialchars($datetime);
        }

        $hari  = date('j', $timestamp);
        $bulan = $bulanIndo[(int) date('n', $timestamp)];
        $tahun = date('Y', $timestamp);
        $jam   = date('H:i', $timestamp);

        return "{$hari} {$bulan} {$tahun}, {$jam} WIB";
    }
}

if (!function_exists('getInisialNama')) {
    function getInisialNama(string $nama): string
    {
        $kata    = preg_split('/\s+/', trim($nama));
        $inisial = '';
        foreach (array_slice($kata, 0, 2) as $kataNama) {
            $inisial .= strtoupper($kataNama[0] ?? '');
        }

        return $inisial ?: 'PR';
    }
}

$inisial = getInisialNama($namaLengkap);
$title   = 'Profil Pengguna - SPIRIT Academic';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="space-y-6 max-w-5xl mx-auto">

  <!-- 1. TOP HEADER (Navigasi & Aksi) -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2">
    <!-- Kiri: Tombol Back -->
    <a href="<?= BASE_URL ?>/dashboard" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary/20 rounded-lg">
      <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="19" y1="12" x2="5" y2="12"></line>
        <polyline points="12 19 5 12 12 5"></polyline>
      </svg>
      <span>Kembali ke Dashboard</span>
    </a>

    <!-- Kanan: Tombol Edit Profil -->
    <a href="<?= BASE_URL ?>/profile/edit" class="inline-flex items-center gap-2 bg-primary hover:bg-primaryhover text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-primary/50">
      <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
      </svg>
      <span>Edit Profil</span>
    </a>
  </div>

  <!-- 2. PAGE TITLE -->
  <div>
    <h1 class="text-xl font-bold text-slate-800 tracking-tight">Profil Pengguna</h1>
    <p class="text-sm text-slate-400 mt-1">Informasi akun dan identitas diri Anda.</p>
  </div>

  <!-- Flash Notifications -->
  <?php if (!empty($success)): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between shadow-sm">
      <div class="flex items-center gap-2">
        <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
        </svg>
        <span><?= htmlspecialchars($success) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!empty($error)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center justify-between shadow-sm">
      <div class="flex items-center gap-2">
        <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
        </svg>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!empty($errors)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm">
      <div class="flex items-start gap-2.5">
        <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
        </svg>
        <div class="flex-1">
          <p class="font-bold mb-1">Terjadi kesalahan pada profil:</p>
          <ul class="list-disc list-inside space-y-1 text-xs">
            <?php foreach ($errors as $err): ?>
              <li><?= htmlspecialchars((string) $err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <!-- 3. PROFILE CARD (Bagian Atas - Full Width) -->
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 md:p-8">
    <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6 text-center sm:text-left">

      <!-- Avatar Besar Lingkaran -->
      <div class="w-24 h-24 rounded-full bg-primary/10 text-primary font-bold text-2xl flex items-center justify-center border border-primary/20 shrink-0 shadow-sm">
        <?= htmlspecialchars($inisial) ?>
      </div>

      <!-- Info Profil Utama -->
      <div class="flex-1 min-w-0">
        <h2 class="text-2xl font-bold text-slate-800 tracking-tight">
          <?= htmlspecialchars($namaTampil) ?>
        </h2>

        <!-- Baris Email -->
        <div class="text-sm text-slate-500 mt-1.5 flex flex-wrap items-center justify-center sm:justify-start gap-y-1 gap-x-4">
          <span>Email: <strong class="text-slate-700"><?= htmlspecialchars($profile['email'] ?? '-') ?></strong></span>
        </div>

        <!-- Badge Role -->
        <div class="mt-4 flex flex-wrap items-center justify-center sm:justify-start gap-2">
          <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-semibold bg-purple-100 text-primary">
            <?= htmlspecialchars($roleLabel) ?>
          </span>
        </div>
      </div>

    </div>
  </div>

  <!-- 4. DETAIL INFORMASI (Grid 2 Kolom) -->
  <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

    <!-- Card 1: Informasi Akun -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 flex flex-col justify-between">
      <div>
        <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100 mb-5">
          <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
              <circle cx="12" cy="7" r="4"></circle>
            </svg>
          </div>
          <h2 class="text-base font-bold text-slate-800">Informasi Akun</h2>
        </div>

        <div class="space-y-3">
          <!-- ID Pengguna -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">ID Pengguna</p>
            <p class="text-sm font-medium text-slate-800 font-mono break-all"><?= htmlspecialchars($profile['user_id'] ?? '-') ?></p>
          </div>

          <!-- Email -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Email</p>
            <p class="text-sm font-medium text-slate-800 break-all"><?= htmlspecialchars($profile['email'] ?? '-') ?></p>
          </div>

          <!-- Role -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Role</p>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-semibold bg-purple-100 text-primary">
              <?= htmlspecialchars($roleLabel) ?>
            </span>
          </div>

          <!-- Status Akun -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Status Akun</p>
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

          <!-- Terdaftar Pada -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Terdaftar Pada</p>
            <p class="text-sm font-medium text-slate-800"><?= formatTanggalIndo($profile['created_at'] ?? null) ?></p>
          </div>
        </div>
      </div>
    </div>

    <!-- Card 2: Data Identitas Diri -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 flex flex-col justify-between">
      <div>
        <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100 mb-5">
          <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="16" rx="2"></rect>
              <circle cx="9" cy="10" r="2"></circle>
              <path d="M15 9h3M15 13h3M7 16h10"></path>
            </svg>
          </div>
          <h2 class="text-base font-bold text-slate-800">Data Identitas Diri</h2>
        </div>

        <div class="space-y-3">
          <!-- Nama Lengkap -->
          <div class="border-b border-slate-100 pb-3">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Nama Lengkap</p>
            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($namaLengkap) ?></p>
          </div>

          <?php if ($role === 'dosen'): ?>
            <!-- NIP -->
            <div class="border-b border-slate-100 pb-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">NIP</p>
              <p class="text-sm font-medium text-slate-800 font-mono"><?= htmlspecialchars(($profile['nip'] ?? '') !== '' ? $profile['nip'] : '-') ?></p>
            </div>

            <!-- NIDN -->
            <div class="border-b border-slate-100 pb-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">NIDN</p>
              <p class="text-sm font-medium text-slate-800 font-mono"><?= htmlspecialchars(($profile['nidn'] ?? '') !== '' ? $profile['nidn'] : '-') ?></p>
            </div>

            <!-- Gelar -->
            <div class="border-b border-slate-100 pb-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Gelar</p>
              <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($gelarTampil) ?></p>
            </div>

            <!-- Program Studi -->
            <div class="border-b border-slate-100 pb-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Program Studi</p>
              <p class="text-sm font-medium text-slate-800">
                <?= htmlspecialchars($labelProdi) ?>
                <?php if ($kodeProdi !== ''): ?>
                  <span class="text-xs font-normal text-slate-400">(Kode: <?= htmlspecialchars($kodeProdi) ?>)</span>
                <?php endif; ?>
              </p>
            </div>
          <?php elseif ($role === 'mahasiswa'): ?>
            <!-- NIM -->
            <div class="border-b border-slate-100 pb-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">NIM</p>
              <p class="text-sm font-medium text-slate-800 font-mono"><?= htmlspecialchars(($profile['nim'] ?? '') !== '' ? $profile['nim'] : '-') ?></p>
            </div>

            <!-- Kelas -->
            <div class="border-b border-slate-100 pb-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Kelas</p>
              <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars(($profile['kelas'] ?? '') !== '' ? $profile['kelas'] : '-') ?></p>
            </div>

            <!-- Angkatan -->
            <div class="border-b border-slate-100 pb-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Angkatan</p>
              <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars(($profile['angkatan'] ?? '') !== '' ? $profile['angkatan'] : '-') ?></p>
            </div>

            <!-- Nama Orang Tua -->
            <div class="border-b border-slate-100 pb-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Nama Orang Tua</p>
              <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars(($profile['nama_ortu'] ?? '') !== '' ? $profile['nama_ortu'] : '-') ?></p>
            </div>

            <!-- No. Telp Orang Tua -->
            <div class="border-b border-slate-100 pb-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">No. Telp Orang Tua</p>
              <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars(($profile['no_telp_ortu'] ?? '') !== '' ? $profile['no_telp_ortu'] : '-') ?></p>
            </div>

            <!-- Program Studi -->
            <div class="border-b border-slate-100 pb-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Program Studi</p>
              <p class="text-sm font-medium text-slate-800">
                <?= htmlspecialchars($labelProdi) ?>
                <?php if ($kodeProdi !== ''): ?>
                  <span class="text-xs font-normal text-slate-400">(Kode: <?= htmlspecialchars($kodeProdi) ?>)</span>
                <?php endif; ?>
              </p>
            </div>
          <?php endif; ?>
        </div>

        <?php if ($role === 'admin'): ?>
          <p class="text-xs text-slate-400 leading-relaxed mt-4">
            Data identitas tambahan seperti NIP/NIDN atau NIM akan tampil otomatis saat akun dosen atau mahasiswa mengakses halaman ini.
          </p>
        <?php endif; ?>
      </div>
    </div>

  </div>

</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>