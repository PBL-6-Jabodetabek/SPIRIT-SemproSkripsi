<?php
$page = 'skripsi';
$title = 'Pendaftaran Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$user = is_array($currentUser ?? null) ? $currentUser : (Auth::user() ?? []);
$ta = is_array($tugasAkhir ?? null) ? $tugasAkhir : [];
$mahasiswa = is_array($mahasiswa ?? null) ? $mahasiswa : [];
$nama = trim((string) ($mahasiswa['nama_lengkap'] ?? $user['nama_lengkap'] ?? 'Mahasiswa'));
$nim = (string) ($mahasiswa['nim'] ?? $user['nim'] ?? '-');
$judul = (string) ($ta['judul'] ?? $ta['judul_topik'] ?? 'Judul skripsi belum tersedia');
$jumlahBimbingan = (int) ($jumlahBimbingan ?? $ta['jumlah_bimbingan_skripsi'] ?? 10);
$minimumBimbingan = 10;
$bimbinganTercapai = $jumlahBimbingan >= $minimumBimbingan;
$baseRoute = rtrim((string) ($baseRoute ?? '/mahasiswa/skripsi/pendaftaran'), '/');
$isCertificateVerified = isset($isCertificateVerified) ? (bool) $isCertificateVerified : true;
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <?php if (!empty($success)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
            <p><?= $escape($success) ?></p>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/></svg>
            <p><?= $escape($error) ?></p>
        </div>
    <?php endif; ?>

    <header>
        <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Pendaftaran Sidang Skripsi</h1>
        <p class="mt-1 text-sm text-slate-500">Pastikan persyaratan sidang telah terpenuhi sebelum mengajukan pendaftaran.</p>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="informasi-mahasiswa-title">
        <div class="mb-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Informasi Mahasiswa</p>
            <h2 id="informasi-mahasiswa-title" class="mt-1 text-base font-bold text-slate-800">Data Tugas Akhir</h2>
        </div>
        <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($nama) ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">NIM</dt>
                <dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($nim) ?></dd>
            </div>
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Judul Skripsi</dt>
                <dd class="mt-1 text-sm font-semibold leading-relaxed text-slate-800"><?= $escape($judul) ?></dd>
            </div>
        </dl>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="persyaratan-title">
        <div class="mb-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Checklist</p>
            <h2 id="persyaratan-title" class="mt-1 text-base font-bold text-slate-800">Persyaratan Sidang</h2>
        </div>
        <ul class="space-y-3">
            <li class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-800">Log bimbingan skripsi</p>
                    <p class="mt-1 text-sm text-slate-500">Minimal <?= $minimumBimbingan ?> kali bimbingan diterima (saat ini <?= $jumlahBimbingan ?> kali).</p>
                </div>
                <?php if ($bimbinganTercapai): ?>
                    <span class="inline-flex items-center gap-1.5 self-start rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-700 sm:self-auto">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 5.29a1 1 0 010 1.415l-7.2 7.2a1 1 0 01-1.415 0l-3.6-3.6a1 1 0 011.415-1.415l2.892 2.893 6.493-6.493a1 1 0 011.415 0z" clip-rule="evenodd"/></svg>
                        Tercapai
                    </span>
                <?php else: ?>
                    <span class="inline-flex self-start rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 sm:self-auto">Belum tercapai</span>
                <?php endif; ?>
            </li>
            <li class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-semibold text-slate-800">Sertifikat persyaratan</p>
                    <p class="mt-1 text-sm text-slate-500">Status verifikasi sertifikat oleh Admin.</p>
                </div>
                <span id="certificate-status" class="inline-flex items-center gap-1.5 self-start rounded-lg border px-3 py-1.5 text-xs font-semibold sm:self-auto"></span>
            </li>
        </ul>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="form-pendaftaran-title">
        <div class="mb-5">
            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Pengajuan</p>
            <h2 id="form-pendaftaran-title" class="mt-1 text-base font-bold text-slate-800">Pernyataan Pendaftaran</h2>
        </div>
        <form method="POST" action="<?= BASE_URL . $escape($baseRoute) ?>/store" class="space-y-5">
            <?= Auth::csrfField() ?>
            <label for="pernyataan-sidang" class="flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <input id="pernyataan-sidang" name="pernyataan" type="checkbox" value="1" required class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary focus:ring-primary/50">
                <span class="text-sm leading-relaxed text-slate-700">Saya menyatakan bahwa persyaratan pendaftaran sidang skripsi telah dipenuhi dan data yang disampaikan benar.</span>
            </label>
            <div class="flex flex-col items-start justify-between gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center">
                <p id="certificate-warning" class="hidden text-sm font-medium text-red-700" role="alert">Sertifikat Anda belum diverifikasi oleh Admin.</p>
                <button id="submit-registration" type="submit" class="inline-flex w-full items-center justify-center rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600 disabled:shadow-none sm:ml-auto sm:w-auto">
                    Ajukan Sidang Skripsi
                </button>
            </div>
        </form>
    </section>
</main>

<script>
    // Demo UI: ubah ke false untuk memperlihatkan status sertifikat belum terverifikasi.
    let isCertificateVerified = <?= $isCertificateVerified ? 'true' : 'false' ?>;

    const certificateStatus = document.getElementById('certificate-status');
    const submitButton = document.getElementById('submit-registration');
    const certificateWarning = document.getElementById('certificate-warning');
    const declarationCheckbox = document.getElementById('pernyataan-sidang');
    const hasEnoughGuidance = <?= $bimbinganTercapai ? 'true' : 'false' ?>;

    function updateRegistrationState() {
        const canSubmit = isCertificateVerified && hasEnoughGuidance && declarationCheckbox.checked;
        submitButton.disabled = !canSubmit;
        certificateWarning.classList.toggle('hidden', isCertificateVerified);

        certificateStatus.className = 'inline-flex items-center gap-1.5 self-start rounded-lg border px-3 py-1.5 text-xs font-semibold sm:self-auto';
        if (isCertificateVerified) {
            certificateStatus.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-700');
            certificateStatus.innerHTML = '<svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 5.29a1 1 0 010 1.415l-7.2 7.2a1 1 0 01-1.415 0l-3.6-3.6a1 1 0 011.415-1.415l2.892 2.893 6.493-6.493a1 1 0 011.415 0z" clip-rule="evenodd"/></svg>Terverifikasi';
        } else {
            certificateStatus.classList.add('border-red-200', 'bg-red-50', 'text-red-700');
            certificateStatus.textContent = 'Belum diverifikasi';
        }
    }

    declarationCheckbox.addEventListener('change', updateRegistrationState);
    updateRegistrationState();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
