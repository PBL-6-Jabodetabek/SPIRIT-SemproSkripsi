<?php
$profile = $profile ?? [];
$old     = $old ?? [];
$role    = strtolower((string) ($profile['role'] ?? ''));
$title   = 'Edit Profil Pengguna - SPIRIT Academic';
require_once __DIR__ . '/../layout/header.php';
?>

<div class="max-w-3xl mx-auto space-y-6">
    <div class="flex items-center justify-between gap-4">
        <a href="<?= BASE_URL ?>/profile" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary/20 rounded-lg">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Kembali ke Profil</span>
        </a>
    </div>

    <div>
        <h1 class="text-xl font-bold text-slate-800 tracking-tight">Edit Profil Pengguna</h1>
        <p class="text-sm text-slate-400 mt-1">Perbarui informasi akun dan identitas diri Anda.</p>
    </div>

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

    <form action="<?= BASE_URL ?>/profile/update" method="POST" class="bg-white rounded-2xl border border-slate-200 p-6 md:p-8">
        <input type="hidden" name="from_page" value="edit">
        <input type="hidden" name="email" value="<?= htmlspecialchars($old['email'] ?? $profile['email'] ?? '') ?>">

        <?php if ($role === 'dosen'): ?>
            <input type="hidden" name="nip" value="<?= htmlspecialchars($old['nip'] ?? $profile['nip'] ?? '') ?>">
            <input type="hidden" name="nidn" value="<?= htmlspecialchars($old['nidn'] ?? $profile['nidn'] ?? '') ?>">
            <input type="hidden" name="gelar_depan" value="<?= htmlspecialchars($old['gelar_depan'] ?? $profile['gelar_depan'] ?? '') ?>">
            <input type="hidden" name="gelar_belakang" value="<?= htmlspecialchars($old['gelar_belakang'] ?? $profile['gelar_belakang'] ?? '') ?>">
        <?php elseif ($role === 'mahasiswa'): ?>
            <input type="hidden" name="nim" value="<?= htmlspecialchars($old['nim'] ?? $profile['nim'] ?? '') ?>">
            <input type="hidden" name="kelas" value="<?= htmlspecialchars($old['kelas'] ?? $profile['kelas'] ?? '') ?>">
            <input type="hidden" name="angkatan" value="<?= htmlspecialchars($old['angkatan'] ?? $profile['angkatan'] ?? '') ?>">
            <input type="hidden" name="nama_ortu" value="<?= htmlspecialchars($old['nama_ortu'] ?? $profile['nama_ortu'] ?? '') ?>">
            <input type="hidden" name="no_telp_ortu" value="<?= htmlspecialchars($old['no_telp_ortu'] ?? $profile['no_telp_ortu'] ?? '') ?>">
        <?php endif; ?>

        <div class="grid md:grid-cols-2 gap-6">
            <div>
                <label for="email" class="block text-sm font-semibold text-slate-700 mb-2">Email</label>
                <input type="email" id="email" value="<?= htmlspecialchars($old['email'] ?? $profile['email'] ?? '') ?>" disabled class="w-full px-3.5 py-2.5 text-sm bg-slate-100 border border-slate-200 rounded-lg text-slate-500 cursor-not-allowed">
                <p class="text-xs text-slate-400 mt-1.5">Email tidak dapat diubah dari halaman ini.</p>
            </div>

            <div>
                <label for="nama_lengkap" class="block text-sm font-semibold text-slate-700 mb-2">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= htmlspecialchars($old['nama_lengkap'] ?? $profile['nama_lengkap'] ?? '') ?>" required maxlength="150" class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors">
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold text-slate-700 mb-2">Password Baru</label>
                <input type="password" id="password" name="password" minlength="6" autocomplete="new-password" aria-describedby="password-help" class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors">
                <p id="password-help" class="text-xs text-slate-400 mt-1.5">Kosongkan jika tidak ingin mengubah password.</p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-sm font-semibold text-slate-700 mb-2">Konfirmasi Password Baru</label>
                <input type="password" id="password_confirmation" name="password_confirmation" minlength="6" autocomplete="new-password" class="w-full px-3.5 py-2.5 text-sm bg-white border border-slate-200 rounded-lg text-slate-800 placeholder:text-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition-colors">
            </div>
        </div>

        <div class="flex flex-col-reverse sm:flex-row sm:items-center sm:justify-end gap-3 mt-8 pt-6 border-t border-slate-100">
            <a href="<?= BASE_URL ?>/profile" class="inline-flex items-center justify-center w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-600 text-sm font-semibold hover:bg-slate-50 hover:text-slate-800 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300">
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
