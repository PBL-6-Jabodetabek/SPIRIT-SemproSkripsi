<?php
$profile = $profile ?? [];
$old     = $old ?? [];
$user    = $profile; // alias agar logika role konsisten dengan $user['role']

$role = strtolower((string) ($user['role'] ?? ''));

/**
 * Ambil nilai form: prioritaskan input lama ($old), lalu data profil.
 */
$value = static function (string $key, string $fallback = '') use ($old, $profile): string {
    $oldValue = trim((string) ($old[$key] ?? ''));
    if ($oldValue !== '') {
        return $oldValue;
    }

    return trim((string) ($profile[$key] ?? $fallback));
};

$title = 'Edit Profil Pengguna - SPIRIT Academic';
$page  = 'profile';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <!-- Header Navigasi -->
    <div class="flex items-center justify-between gap-4">
        <a href="<?= BASE_URL ?>/profil" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary/20 rounded-lg">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Kembali ke Profil</span>
        </a>
    </div>

    <!-- Judul Halaman -->
    <div>
        <h1 class="text-xl font-bold text-slate-800 tracking-tight">Edit Profil Pengguna</h1>
        <p class="text-sm text-slate-400 mt-1">Perbarui informasi akun dan identitas diri Anda.</p>
    </div>

    <!-- Flash Notifications -->
    <?php if (!empty($success)): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
            <?= htmlspecialchars($success) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium">
            <?= htmlspecialchars($error) ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm">
            <p class="font-bold mb-1">Terjadi kesalahan pada profil:</p>
            <ul class="list-disc list-inside space-y-1">
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars((string) $err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <!-- Form Edit Profil -->
    <form action="<?= BASE_URL ?>/profil/update" method="POST" enctype="multipart/form-data" class="bg-white rounded-2xl border border-slate-200 p-6 md:p-8">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="from_page" value="edit">

        <?php if ($role === 'dosen'): ?>
            <!-- NIP/NIDN tetap dikirim agar validasi backend terpenuhi -->
            <input type="hidden" name="nip" value="<?= htmlspecialchars($value('nip')) ?>">
            <input type="hidden" name="nidn" value="<?= htmlspecialchars($value('nidn')) ?>">
        <?php endif; ?>

        <div class="grid md:grid-cols-2 gap-6">
            <!-- Email (readonly) -->
            <div>
                <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    value="<?= htmlspecialchars($value('email')) ?>"
                    readonly
                    autocomplete="email"
                    class="w-full px-3.5 py-2.5 text-sm bg-slate-100 border border-slate-300 rounded-lg text-slate-500 cursor-not-allowed"
                >
                <p class="text-xs text-slate-400 mt-1.5">Email tidak dapat diubah dari halaman ini.</p>
            </div>

            <!-- Nama Lengkap -->
            <div>
                <label for="nama_lengkap" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Nama Lengkap</label>
                <input
                    type="text"
                    id="nama_lengkap"
                    name="nama_lengkap"
                    value="<?= htmlspecialchars($value('nama_lengkap')) ?>"
                    required
                    maxlength="150"
                    autocomplete="name"
                    class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                >
            </div>

            <?php if ($role === 'dosen'): ?>
                <!-- Gelar Depan -->
                <div>
                    <label for="gelar_depan" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Gelar Depan</label>
                    <input
                        type="text"
                        id="gelar_depan"
                        name="gelar_depan"
                        value="<?= htmlspecialchars($value('gelar_depan')) ?>"
                        maxlength="50"
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                    >
                </div>

                <!-- Gelar Belakang -->
                <div>
                    <label for="gelar_belakang" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Gelar Belakang</label>
                    <input
                        type="text"
                        id="gelar_belakang"
                        name="gelar_belakang"
                        value="<?= htmlspecialchars($value('gelar_belakang')) ?>"
                        maxlength="50"
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                    >
                </div>

                <!-- Peminatan -->
                <div class="md:col-span-2">
                    <label for="peminatan" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Peminatan</label>
                    <input
                        type="text"
                        id="peminatan"
                        name="peminatan"
                        value="<?= htmlspecialchars($value('peminatan')) ?>"
                        maxlength="150"
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                    >
                </div>
            <?php elseif ($role === 'mahasiswa'): ?>
                <!-- NIM (readonly) -->
                <div>
                    <label for="nim" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">NIM</label>
                    <input
                        type="text"
                        id="nim"
                        name="nim"
                        value="<?= htmlspecialchars($value('nim')) ?>"
                        readonly
                        class="w-full px-3.5 py-2.5 text-sm bg-slate-100 border border-slate-300 rounded-lg text-slate-500 cursor-not-allowed"
                    >
                    <p class="text-xs text-slate-400 mt-1.5">NIM tidak dapat diubah dari halaman ini.</p>
                </div>

                <!-- Kelas -->
                <div>
                    <label for="kelas" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Kelas</label>
                    <input
                        type="text"
                        id="kelas"
                        name="kelas"
                        value="<?= htmlspecialchars($value('kelas')) ?>"
                        required
                        maxlength="20"
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                    >
                </div>

                <!-- Angkatan -->
                <div>
                    <label for="angkatan" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Angkatan</label>
                    <input
                        type="text"
                        id="angkatan"
                        name="angkatan"
                        value="<?= htmlspecialchars($value('angkatan')) ?>"
                        required
                        maxlength="20"
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                    >
                </div>

                <!-- Alamat -->
                <div class="md:col-span-2">
                    <label for="alamat" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Alamat</label>
                    <textarea
                        id="alamat"
                        name="alamat"
                        rows="3"
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors resize-y"
                    ><?= htmlspecialchars($value('alamat')) ?></textarea>
                </div>

                <!-- No. Telepon -->
                <div>
                    <label for="no_telp" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">No. Telepon</label>
                    <input
                        type="text"
                        id="no_telp"
                        name="no_telp"
                        value="<?= htmlspecialchars($value('no_telp')) ?>"
                        maxlength="20"
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                    >
                </div>

                <!-- Nama Orang Tua / Wali -->
                <div>
                    <label for="nama_ortu" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Nama Orang Tua / Wali</label>
                    <input
                        type="text"
                        id="nama_ortu"
                        name="nama_ortu"
                        value="<?= htmlspecialchars($value('nama_ortu')) ?>"
                        required
                        maxlength="150"
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                    >
                </div>

                <!-- No. Telepon Orang Tua / Wali -->
                <div>
                    <label for="no_telp_ortu" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">No. Telepon Orang Tua / Wali</label>
                    <input
                        type="text"
                        id="no_telp_ortu"
                        name="no_telp_ortu"
                        value="<?= htmlspecialchars($value('no_telp_ortu')) ?>"
                        required
                        maxlength="20"
                        class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                    >
                </div>

                <!-- Foto Profil -->
                <div class="md:col-span-2">
                    <label for="foto_profile" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Foto Profil</label>
                    <?php if (!empty($profile['foto_profile_url'])): ?>
                        <div class="flex items-center gap-4 mb-3 p-3 bg-slate-50 border border-slate-200 rounded-xl">
                            <img src="<?= htmlspecialchars($profile['foto_profile_url']) ?>" alt="Foto Profil Saat Ini" class="w-14 h-14 rounded-full object-cover border border-slate-300 shadow-sm shrink-0">
                            <div class="text-xs text-slate-600">
                                <p class="font-medium text-slate-800">Foto profil saat ini sudah terpasang.</p>
                                <p class="text-slate-400 mt-0.5">Unggah file baru di bawah ini jika ingin mengganti foto profil.</p>
                            </div>
                        </div>
                    <?php endif; ?>
                    <input
                        type="file"
                        id="foto_profile"
                        name="foto_profile"
                        accept="image/jpeg,image/png,image/webp"
                        class="w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 file:cursor-pointer border border-slate-300 rounded-lg cursor-pointer bg-white focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                    >
                    <p class="text-xs text-slate-400 mt-1.5">Format: JPG, PNG, atau WEBP. Ukuran maksimal 5MB.</p>
                </div>

                <!-- Sertifikat (Upload banyak, minimal 1) -->
                <div class="md:col-span-2">
                    <label for="sertifikat" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">
                        Sertifikat <span class="text-red-500">*</span>
                    </label>

                    <?php $existingCerts = $profile['sertifikat_list'] ?? []; ?>
                    <?php if (!empty($existingCerts)): ?>
                        <div class="mb-3 space-y-2">
                            <p class="text-xs font-medium text-slate-600">Sertifikat yang sudah tersimpan (centang jika ingin menghapus):</p>
                            <div class="divide-y divide-slate-100 border border-slate-200 rounded-xl bg-slate-50 overflow-hidden">
                                <?php foreach ($existingCerts as $cert): ?>
                                    <div class="p-3 flex items-center justify-between gap-3 text-xs">
                                        <div class="flex items-center gap-2.5 min-w-0">
                                            <svg class="w-4 h-4 text-primary shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                                                <polyline points="14 2 14 8 20 8"></polyline>
                                            </svg>
                                            <a href="<?= htmlspecialchars($cert['url'] ?? '#') ?>" target="_blank" rel="noopener noreferrer" class="font-medium text-primary hover:underline truncate">
                                                <?= htmlspecialchars($cert['name'] ?? 'Sertifikat') ?>
                                            </a>
                                            <?php if (!empty($cert['size'])): ?>
                                                <span class="text-slate-400 shrink-0">(<?= round($cert['size'] / 1024, 1) ?> KB)</span>
                                            <?php endif; ?>
                                        </div>
                                        <label class="inline-flex items-center gap-1.5 text-red-600 cursor-pointer shrink-0 font-medium hover:text-red-700">
                                            <input type="checkbox" name="hapus_sertifikat[]" value="<?= htmlspecialchars($cert['key'] ?? '') ?>" class="rounded border-slate-300 text-red-600 focus:ring-red-500">
                                            <span>Hapus</span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <input
                        type="file"
                        id="sertifikat"
                        name="sertifikat[]"
                        multiple
                        accept=".pdf,image/jpeg,image/png,image/webp"
                        <?= empty($existingCerts) ? 'required' : '' ?>
                        class="w-full text-sm text-slate-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-primary/10 file:text-primary hover:file:bg-primary/20 file:cursor-pointer border border-slate-300 rounded-lg cursor-pointer bg-white focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary"
                    >
                    <p class="text-xs text-slate-400 mt-1.5">
                        Bisa memilih lebih dari 1 file sekaligus (tekan Ctrl/Cmd saat memilih). Format: PDF, JPG, PNG, atau WEBP. Maksimal 10MB per file. Minimal harus ada 1 sertifikat tersimpan.
                    </p>
                </div>
            <?php endif; ?>

            <!-- Password Saat Ini -->
            <div class="md:col-span-2">
                <label for="current_password" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Password Saat Ini</label>
                <input
                    type="password"
                    id="current_password"
                    name="current_password"
                    autocomplete="current-password"
                    aria-describedby="current-password-help"
                    class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                >
                <p id="current-password-help" class="text-xs text-slate-400 mt-1.5">Wajib diisi jika Anda ingin mengubah email atau password.</p>
            </div>

            <!-- Password Baru -->
            <div>
                <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Password Baru</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    minlength="8"
                    autocomplete="new-password"
                    aria-describedby="password-help"
                    class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                >
                <p id="password-help" class="text-xs text-slate-400 mt-1.5">Kosongkan jika tidak ingin mengubah password (minimal 8 karakter).</p>
            </div>

            <!-- Konfirmasi Password Baru -->
            <div>
                <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1.5">Konfirmasi Password Baru</label>
                <input
                    type="password"
                    id="password_confirmation"
                    name="password_confirmation"
                    minlength="8"
                    autocomplete="new-password"
                    class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-300 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors"
                >
            </div>
        </div>

        <!-- Tombol Action -->
        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 mt-8 pt-6 border-t border-slate-100">
            <a href="<?= BASE_URL ?>/profil" class="inline-flex items-center justify-center w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-600 text-sm font-semibold hover:bg-slate-50 hover:text-slate-800 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300">
                Batal
            </a>
            <button type="submit" class="inline-flex items-center justify-center gap-2 w-full sm:w-auto px-5 py-2.5 rounded-xl bg-primary hover:bg-primaryhover text-white text-sm font-semibold shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary/50">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                <span>Simpan Profil</span>
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
