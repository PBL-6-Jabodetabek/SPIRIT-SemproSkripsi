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
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember',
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

    <!-- 1. TOP HEADER (Navigasi) -->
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
            <div class="w-24 h-24 rounded-full bg-primary/10 text-primary font-bold text-2xl flex items-center justify-center border-2 border-primary/20 ring-4 ring-primary/10 shrink-0 shadow-sm">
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

    <!-- 4. FORM PROFIL (Grid 2 Kolom + Aksi) -->
    <form action="<?= BASE_URL ?>/profile/update" method="POST" class="space-y-6">
        <!-- Data yang tidak diubah dikirim ulang agar validasi backend tetap lolos -->
        <input type="hidden" name="email" value="<?= htmlspecialchars($profile['email'] ?? '') ?>">
        <input type="hidden" name="nama_lengkap" value="<?= htmlspecialchars($profile['nama_lengkap'] ?? '') ?>">
        <input type="hidden" name="from_page" value="profile">

        <?php if ($role === 'dosen'): ?>
            <input type="hidden" name="nip" value="<?= htmlspecialchars($profile['nip'] ?? '') ?>">
            <input type="hidden" name="nidn" value="<?= htmlspecialchars($profile['nidn'] ?? '') ?>">
            <input type="hidden" name="gelar_depan" value="<?= htmlspecialchars($gelarDepan) ?>">
            <input type="hidden" name="gelar_belakang" value="<?= htmlspecialchars($gelarBelakang) ?>">
        <?php elseif ($role === 'mahasiswa'): ?>
            <input type="hidden" name="nim" value="<?= htmlspecialchars($profile['nim'] ?? '') ?>">
            <input type="hidden" name="kelas" value="<?= htmlspecialchars($profile['kelas'] ?? '') ?>">
            <input type="hidden" name="angkatan" value="<?= htmlspecialchars($profile['angkatan'] ?? '') ?>">
            <input type="hidden" name="nama_ortu" value="<?= htmlspecialchars($profile['nama_ortu'] ?? '') ?>">
            <input type="hidden" name="no_telp_ortu" value="<?= htmlspecialchars($profile['no_telp_ortu'] ?? '') ?>">
        <?php endif; ?>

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
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                    </svg>
                                    <span>Akun Aktif</span>
                                </span>
                            <?php else: ?>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                                    <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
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

            <!-- Card 2: Keamanan Akun -->
            <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100 mb-5">
                        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </div>
                        <div>
                            <h2 class="text-base font-bold text-slate-800">Keamanan Akun</h2>
                            <p class="text-xs text-slate-400 mt-0.5">Ganti password akun Anda</p>
                        </div>
                    </div>

                    <div class="space-y-4">
                        <!-- Password Baru -->
                        <div>
                            <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                                Password Baru
                            </label>
                            <input
                                type="password"
                                id="password"
                                name="password"
                                required
                                minlength="6"
                                autocomplete="new-password"
                                aria-describedby="password-help"
                                placeholder="Minimal 6 karakter"
                                class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors">
                        </div>

                        <!-- Konfirmasi Password -->
                        <div>
                            <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                                Konfirmasi Password
                            </label>
                            <input
                                type="password"
                                id="password_confirmation"
                                name="password_confirmation"
                                required
                                minlength="6"
                                autocomplete="new-password"
                                placeholder="Ulangi password baru"
                                class="w-full px-3.5 py-2.5 text-sm bg-slate-50 border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors">
                        </div>

                        <p id="password-help" class="text-xs text-slate-400 leading-relaxed">
                            Gunakan minimal 6 karakter. Password baru akan langsung berlaku setelah disimpan.
                        </p>
                    </div>
                </div>
            </div>

        </div>

        <!-- Action Buttons -->
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3">
            <a href="<?= BASE_URL ?>/profile" class="inline-flex items-center justify-center w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-600 text-sm font-semibold hover:bg-slate-50 hover:text-slate-800 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300">
                Batal
            </a>
            <button type="submit" class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-2.5 rounded-xl bg-primary hover:bg-primaryhover text-white text-sm font-semibold shadow-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-primary/50">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span>Simpan Perubahan</span>
            </button>
        </div>
    </form>

</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>