<?php
$profile = $profile ?? [];
$user    = $profile; // alias agar logika role konsisten dengan $user['role']

$namaLengkap = trim((string) ($user['nama_lengkap'] ?? ''));
if ($namaLengkap === '') {
    $namaLengkap = 'Pengguna';
}

$role       = strtolower((string) ($user['role'] ?? ''));
$roleLabels = [
    'admin'     => 'Admin',
    'dosen'     => 'Dosen',
    'mahasiswa' => 'Mahasiswa',
];
$roleLabel  = $roleLabels[$role] ?? ($role !== '' ? ucfirst($role) : 'Pengguna');

$gelarDepan    = trim((string) ($user['gelar_depan'] ?? ''));
$gelarBelakang = trim((string) ($user['gelar_belakang'] ?? ''));

$namaTampil = $namaLengkap;
if ($role === 'dosen') {
    $namaTampil = trim(
        ($gelarDepan !== '' ? $gelarDepan . ' ' : '')
        . $namaLengkap
        . ($gelarBelakang !== '' ? ', ' . $gelarBelakang : '')
    );
}

$isActive = !empty($user['is_active']);

/**
 * Ambil nilai profil dengan fallback "-" jika kosong / tidak tersedia.
 */
$display = static function (array $data, string $key, string $fallback = '-'): string {
    $value = trim((string) ($data[$key] ?? ''));

    return $value !== '' ? $value : $fallback;
};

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
$page    = 'profile';
$title   = 'Profil Pengguna - SPIRIT Academic';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="space-y-6 max-w-5xl mx-auto">

    <!-- 1. TOP HEADER (Navigasi & Aksi) -->
    <div class="flex items-center justify-between gap-4 pb-2">
        <!-- Kiri: Tombol Back -->
        <a href="<?= BASE_URL ?>/dashboard" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary/20 rounded-lg">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Kembali ke Dashboard</span>
        </a>

        <!-- Kanan: Tombol Edit Profil -->
        <a href="<?= BASE_URL ?>/profil/edit" class="inline-flex items-center gap-2 bg-primary hover:bg-primaryhover text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-primary/50">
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
            <div class="w-24 h-24 rounded-full bg-primary/10 text-primary font-bold text-2xl flex items-center justify-center border-2 border-primary/20 ring-4 ring-primary/10 shrink-0 shadow-sm overflow-hidden">
                <?php if (!empty($user['foto_profile_url'])): ?>
                    <img src="<?= htmlspecialchars($user['foto_profile_url']) ?>" alt="<?= htmlspecialchars($namaLengkap) ?>" class="w-full h-full object-cover">
                <?php else: ?>
                    <?= htmlspecialchars($inisial) ?>
                <?php endif; ?>
            </div>

            <!-- Info Profil Utama -->
            <div class="flex-1 min-w-0">
                <h2 class="text-2xl font-bold text-slate-800 tracking-tight">
                    <?= htmlspecialchars($namaTampil) ?>
                </h2>

                <!-- Baris Email -->
                <div class="text-sm text-slate-500 mt-1.5 flex flex-wrap items-center justify-center sm:justify-start gap-y-1 gap-x-4">
                    <span>Email: <strong class="text-slate-700"><?= htmlspecialchars($display($user, 'email')) ?></strong></span>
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
                    <!-- Email -->
                    <div class="border-b border-slate-100 pb-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Email</p>
                        <p class="text-sm font-medium text-slate-800 break-all"><?= htmlspecialchars($display($user, 'email')) ?></p>
                    </div>

                    <?php if ($role === 'mahasiswa'): ?>
                        <!-- NIM -->
                        <div class="border-b border-slate-100 pb-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">NIM</p>
                            <p class="text-sm font-medium text-slate-800 font-mono"><?= htmlspecialchars($display($user, 'nim')) ?></p>
                        </div>
                    <?php elseif ($role === 'dosen'): ?>
                        <!-- NIP -->
                        <div class="border-b border-slate-100 pb-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">NIP</p>
                            <p class="text-sm font-medium text-slate-800 font-mono"><?= htmlspecialchars($display($user, 'nip')) ?></p>
                        </div>

                        <!-- NIDN -->
                        <div class="border-b border-slate-100 pb-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">NIDN</p>
                            <p class="text-sm font-medium text-slate-800 font-mono"><?= htmlspecialchars($display($user, 'nidn')) ?></p>
                        </div>
                    <?php endif; ?>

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
                                <span>Akun Aktif</span>
                            </span>
                        <?php else: ?>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                                <span>Tidak Aktif</span>
                            </span>
                        <?php endif; ?>
                    </div>

                    <!-- Terdaftar Pada -->
                    <div class="border-b border-slate-100 pb-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Terdaftar Pada</p>
                        <p class="text-sm font-medium text-slate-800"><?= formatTanggalIndo($user['created_at'] ?? null) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Data Identitas Diri (Dinamis per Role) -->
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
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Data Identitas Diri</h2>
                        <p class="text-xs text-slate-400 mt-0.5"><?= htmlspecialchars($roleLabel) ?></p>
                    </div>
                </div>

                <div class="space-y-3">
                    <!-- Nama Lengkap (semua role) -->
                    <div class="border-b border-slate-100 pb-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Nama Lengkap</p>
                        <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($namaLengkap) ?></p>
                    </div>

                    <?php if ($role === 'dosen'): ?>
                        <!-- Gelar Depan -->
                        <div class="border-b border-slate-100 pb-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Gelar Depan</p>
                            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($display($user, 'gelar_depan')) ?></p>
                        </div>

                        <!-- Gelar Belakang -->
                        <div class="border-b border-slate-100 pb-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Gelar Belakang</p>
                            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($display($user, 'gelar_belakang')) ?></p>
                        </div>

                        <!-- Peminatan -->
                        <div class="border-b border-slate-100 pb-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Peminatan</p>
                            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($display($user, 'peminatan')) ?></p>
                        </div>
                    <?php elseif ($role === 'mahasiswa'): ?>
                        <!-- Alamat -->
                        <div class="border-b border-slate-100 pb-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Alamat</p>
                            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($display($user, 'alamat')) ?></p>
                        </div>

                        <!-- No. Telepon -->
                        <div class="border-b border-slate-100 pb-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">No. Telepon</p>
                            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($display($user, 'no_telp')) ?></p>
                        </div>

                        <!-- Nama Orang Tua / Wali -->
                        <div class="border-b border-slate-100 pb-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Nama Orang Tua / Wali</p>
                            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($display($user, 'nama_ortu')) ?></p>
                        </div>

                        <!-- No. Telepon Orang Tua / Wali -->
                        <div class="border-b border-slate-100 pb-3">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">No. Telepon Orang Tua / Wali</p>
                            <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($display($user, 'no_telp_ortu')) ?></p>
                        </div>
                    <?php else: ?>
                        <p class="text-xs text-slate-400 leading-relaxed mt-4">
                            <?= $role === 'admin' ? 'Admin tidak memiliki data tambahan.' : 'Tidak ada data identitas tambahan.' ?>
                        </p>
                    <?php endif; ?>
                </div>
            </div>
        </div>

    </div>

    <?php if ($role === 'mahasiswa'): ?>
        <!-- Card 3: Sertifikat Mahasiswa -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                            <polyline points="14 2 14 8 20 8"></polyline>
                            <line x1="16" y1="13" x2="8" y2="13"></line>
                            <line x1="16" y1="17" x2="8" y2="17"></line>
                            <polyline points="10 9 9 9 8 9"></polyline>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Sertifikat Mahasiswa</h2>
                        <p class="text-xs text-slate-400 mt-0.5">Daftar sertifikat akademik dan kompetensi yang diunggah</p>
                    </div>
                </div>
                <span class="inline-flex items-center px-2.5 py-0.5 rounded text-xs font-semibold bg-purple-50 text-primary border border-purple-200">
                    <?= count($user['sertifikat_list'] ?? []) ?> Berkas
                </span>
            </div>

            <?php $certs = $user['sertifikat_list'] ?? []; ?>
            <?php if (!empty($certs)): ?>
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($certs as $cert): ?>
                        <div class="p-4 rounded-xl border border-slate-200 bg-slate-50 flex flex-col justify-between hover:border-primary/40 hover:bg-white transition-colors group">
                            <div class="flex items-start gap-3">
                                <div class="w-9 h-9 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0 group-hover:bg-primary group-hover:text-white transition-colors">
                                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                        <polyline points="14 2 14 8 20 8"></polyline>
                                    </svg>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <p class="text-sm font-semibold text-slate-800 truncate" title="<?= htmlspecialchars($cert['name'] ?? 'Sertifikat') ?>">
                                        <?= htmlspecialchars($cert['name'] ?? 'Sertifikat') ?>
                                    </p>
                                    <div class="text-xs text-slate-400 mt-1 flex items-center gap-2">
                                        <?php if (!empty($cert['size'])): ?>
                                            <span><?= round($cert['size'] / 1024, 1) ?> KB</span>
                                            <span>•</span>
                                        <?php endif; ?>
                                        <span><?= !empty($cert['uploaded_at']) ? date('d M Y', strtotime($cert['uploaded_at'])) : 'Tersimpan' ?></span>
                                    </div>
                                </div>
                            </div>
                            <div class="mt-4 pt-3 border-t border-slate-200/60 flex items-center justify-between gap-2">
                                <a href="<?= htmlspecialchars($cert['url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-xs font-semibold text-primary hover:text-primaryhover transition-colors">
                                    <span>Lihat Dokumen</span>
                                    <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"></path>
                                        <polyline points="15 3 21 3 21 9"></polyline>
                                        <line x1="10" y1="14" x2="21" y2="3"></line>
                                    </svg>
                                </a>
                                <form action="<?= BASE_URL ?>/profil/sertifikat/delete" method="POST" class="inline"
                                      data-confirm="Apakah Anda yakin ingin menghapus sertifikat <?= htmlspecialchars($cert['name'] ?? 'ini', ENT_QUOTES, 'UTF-8') ?>? Tindakan ini tidak dapat dibatalkan.">
                                    <?= Auth::csrfField() ?>
                                    <input type="hidden" name="key" value="<?= htmlspecialchars((string) ($cert['key'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-md px-2 py-1 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-300">
                                        <span>Hapus</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div class="py-8 text-center bg-slate-50 border border-slate-200 rounded-xl">
                    <p class="text-sm font-medium text-slate-500">Belum ada sertifikat yang diunggah.</p>
                    <p class="mt-1 text-xs text-slate-400">Gunakan area unggah di bawah untuk menambahkan sertifikat Anda.</p>
                </div>
            <?php endif; ?>

            <form id="form-profile-sertifikat" action="<?= BASE_URL ?>/profil/sertifikat/upload" method="POST" enctype="multipart/form-data" class="mt-5 space-y-2.5 border-t border-slate-100 pt-5">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="return_to" value="profil">
                <span class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Tambah Sertifikat Baru</span>
                <label id="profile-sertifikat-dropzone" for="profile-sertifikat-input"
                       class="group relative flex cursor-pointer flex-col items-center justify-center gap-2.5 rounded-xl border-2 border-slate-200 bg-slate-50/70 px-6 py-6 text-center transition-all hover:border-primary/50 hover:bg-white focus-within:border-primary focus-within:bg-white focus-within:ring-2 focus-within:ring-primary/30">
                    <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-primary/10 text-primary transition-colors group-hover:bg-primary/15">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                            <polyline points="17 8 12 3 7 8"></polyline>
                            <line x1="12" y1="3" x2="12" y2="15"></line>
                        </svg>
                    </span>
                    <div class="space-y-0.5">
                        <p class="text-sm font-semibold text-slate-800">Tarik &amp; letakkan file sertifikat di sini</p>
                        <p class="text-xs text-slate-500">atau klik area ini untuk memilih file (bisa lebih dari 1 berkas)</p>
                    </div>
                    <span id="profile-sertifikat-btn" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-4 py-1.5 text-xs font-semibold text-slate-700 shadow-sm transition-colors group-hover:border-primary/40 group-hover:text-primary">
                        Pilih Berkas Sertifikat
                    </span>
                    <p id="profile-sertifikat-status" class="text-xs font-medium text-slate-500" aria-live="polite">
                        Format: PDF, JPG, PNG, atau WEBP · Maksimal 10 MB per berkas
                    </p>
                    <input id="profile-sertifikat-input" name="sertifikat[]" type="file" multiple accept=".pdf,image/jpeg,image/png,image/webp" class="sr-only">
                </label>
                <div id="profile-sertifikat-error" class="hidden flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs font-medium text-red-700" role="alert">
                    <svg class="mt-0.5 h-4 w-4 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/>
                    </svg>
                    <span id="profile-sertifikat-error-text"></span>
                </div>
            </form>
            <script>
                (() => {
                    const form = document.getElementById('form-profile-sertifikat');
                    const dropzone = document.getElementById('profile-sertifikat-dropzone');
                    const fileInput = document.getElementById('profile-sertifikat-input');
                    const uploadBtn = document.getElementById('profile-sertifikat-btn');
                    const statusText = document.getElementById('profile-sertifikat-status');
                    const errorBox = document.getElementById('profile-sertifikat-error');
                    const errorText = document.getElementById('profile-sertifikat-error-text');

                    if (!form || !dropzone || !fileInput || !uploadBtn || !statusText || !errorBox || !errorText) return;

                    const maxBytes = 10 * 1024 * 1024;
                    const allowedTypes = new Set(['application/pdf', 'image/jpeg', 'image/png', 'image/webp']);
                    const allowedExtRegex = /\.(pdf|jpe?g|png|webp)$/i;
                    let isSubmitting = false;
                    let dragDepth = 0;

                    const showError = (msg) => {
                        errorText.textContent = msg;
                        errorBox.classList.remove('hidden');
                    };

                    const clearError = () => {
                        errorText.textContent = '';
                        errorBox.classList.add('hidden');
                    };

                    const setDragActive = (active) => {
                        dropzone.classList.toggle('border-primary', active);
                        dropzone.classList.toggle('bg-primary/5', active);
                        dropzone.classList.toggle('ring-2', active);
                        dropzone.classList.toggle('ring-primary/20', active);
                        dropzone.classList.toggle('border-slate-200', !active);
                        dropzone.classList.toggle('bg-slate-50/70', !active);
                        if (!isSubmitting) {
                            statusText.textContent = active
                                ? 'Lepaskan berkas sertifikat di sini untuk mengunggah'
                                : 'Format: PDF, JPG, PNG, atau WEBP · Maksimal 10 MB per berkas';
                        }
                    };

                    const validateAndConfirm = (fileList) => {
                        if (isSubmitting || !fileList || fileList.length === 0) return;
                        clearError();

                        const files = Array.from(fileList);
                        for (const file of files) {
                            const validType = allowedTypes.has(file.type) || allowedExtRegex.test(file.name || '');
                            if (!validType) {
                                fileInput.value = '';
                                showError('Format berkas "' + (file.name || 'Sertifikat') + '" tidak valid. Gunakan PDF, JPG, PNG, atau WEBP.');
                                return;
                            }
                            if (file.size > maxBytes) {
                                fileInput.value = '';
                                showError('Ukuran berkas "' + (file.name || 'Sertifikat') + '" melebihi batas maksimal 10 MB.');
                                return;
                            }
                        }

                        const label = files.length === 1
                            ? files[0].name
                            : files.length + ' berkas sertifikat (' + files.map((f) => f.name).join(', ') + ')';
                        const confirmMessage = 'Apakah Anda yakin ingin mengunggah ' + label + ' ke profil Anda?';

                        const proceedSubmit = () => {
                            isSubmitting = true;
                            statusText.textContent = 'Mengunggah ' + (files.length === 1 ? files[0].name : files.length + ' berkas') + '...';
                            dropzone.classList.add('opacity-60', 'pointer-events-none');
                            uploadBtn.textContent = 'Mengunggah...';
                            form.requestSubmit();
                        };

                        if (typeof window.showGlobalConfirm === 'function') {
                            window.showGlobalConfirm({ message: confirmMessage }, proceedSubmit);
                            const modalCancel = document.getElementById('btnGlobalConfirmCancel');
                            const modalBackdrop = document.getElementById('modalGlobalConfirmBackdrop');
                            const resetOnCancel = () => {
                                if (!isSubmitting) fileInput.value = '';
                            };
                            modalCancel?.addEventListener('click', resetOnCancel, { once: true });
                            modalBackdrop?.addEventListener('click', resetOnCancel, { once: true });
                        } else if (window.confirm(confirmMessage)) {
                            proceedSubmit();
                        } else {
                            fileInput.value = '';
                        }
                    };

                    fileInput.addEventListener('change', () => {
                        if (fileInput.files && fileInput.files.length > 0) {
                            validateAndConfirm(fileInput.files);
                        }
                    });

                    ['dragenter', 'dragover'].forEach((evt) => {
                        dropzone.addEventListener(evt, (e) => {
                            e.preventDefault();
                            e.stopPropagation();
                            if (isSubmitting) return;
                            if (evt === 'dragenter') dragDepth++;
                            setDragActive(true);
                        });
                    });

                    dropzone.addEventListener('dragleave', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        dragDepth = Math.max(0, dragDepth - 1);
                        if (dragDepth === 0) setDragActive(false);
                    });

                    dropzone.addEventListener('drop', (e) => {
                        e.preventDefault();
                        e.stopPropagation();
                        dragDepth = 0;
                        setDragActive(false);
                        if (isSubmitting) return;

                        const files = e.dataTransfer?.files;
                        if (!files || files.length === 0) return;

                        if (typeof DataTransfer !== 'undefined') {
                            const dt = new DataTransfer();
                            Array.from(files).forEach((f) => dt.items.add(f));
                            fileInput.files = dt.files;
                        }
                        validateAndConfirm(files);
                    });
                })();
            </script>
        </div>
    <?php endif; ?>

</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
