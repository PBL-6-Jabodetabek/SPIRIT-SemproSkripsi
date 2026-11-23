<?php
$page = 'konfirmasi-hasil-skripsi';
$title = 'Konfirmasi Hasil Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');

// Data hasil sidang skripsi (dapat di-pass dari controller atau menggunakan nilai default/dummy yang rapi)
$result = is_array($result ?? null) ? $result : [];
$studentName = (string) ($result['student_name'] ?? ($result['student'] ?? 'Ahmad Fauzi'));
$studentNim = (string) ($result['student_nim'] ?? ($result['nim'] ?? '2101012345'));
$studentProdi = (string) ($result['prodi'] ?? 'Teknik Informatika');
$thesisTitle = (string) ($result['title'] ?? ($result['topic'] ?? 'Rancang Bangun Sistem Informasi Manajemen Tugas Akhir dan Skripsi Berbasis Web Menggunakan Arsitektur Clean Enterprise'));
$totalScore = (float) ($result['total_score'] ?? ($result['total'] ?? 84.50));
$maxScore = (float) ($result['max_score'] ?? 100);

// Status Final (Draft) dari Ketua Penguji
$statusFinal = (string) ($result['status_final'] ?? 'Lulus dengan Revisi');

// Catatan revisi dari 4 dewan penilai (Ketua Penguji, Anggota Penguji 1, Anggota Penguji 2, Dosen Pembimbing)
$revisionNotes = [
    [
        'dosen' => 'Dr. Eng. Ir. Hendra Gunawan, S.T., M.T.',
        'peran' => 'Ketua Penguji',
        'is_chair' => true,
        'catatan' => 'Perbaiki perumusan masalah pada Bab 1 agar lebih spesifik pada metrik performa sistem. Tambahkan analisis komparasi pengujian beban dengan arsitektur monolitik konvensional.',
    ],
    [
        'dosen' => 'Prof. Dr. Ir. Siti Nurhaliza, M.Kom.',
        'peran' => 'Anggota Penguji 1',
        'is_chair' => false,
        'catatan' => 'Diagram relasi database (ERD) pada Bab 3 belum menyertakan kardinalitas relasi untuk tabel jejak audit dan log perubahan status penilaian. Format penulisan sitasi IEEE wajib diseragamkan.',
    ],
    [
        'dosen' => 'Budi Santoso, S.Kom., M.T.',
        'peran' => 'Anggota Penguji 2',
        'is_chair' => false,
        'catatan' => 'Implementasi pengujian black-box pada form penilaian dosen perlu ditambahkan skenario validasi nilai batas bawah dan batas atas. Tambahkan tangkapan layar responsif pada tablet.',
    ],
    [
        'dosen' => 'Dr. Anita Rahmawati, S.T., M.Kom.',
        'peran' => 'Dosen Pembimbing',
        'is_chair' => false,
        'catatan' => 'Pastikan seluruh revisi dari Ketua Penguji dan Dosen Penguji 1 & 2 diselesaikan dalam jangka waktu maksimal 14 hari kalender sebelum pengajuan tanda tangan lembar pengesahan naskah.',
    ],
];

// Badge styling status final
$badgeStatus = match ($statusFinal) {
    'Lulus' => [
        'bg' => 'bg-emerald-50',
        'border' => 'border-emerald-200',
        'text' => 'text-semantic-success',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
    ],
    'Lulus dengan Revisi' => [
        'bg' => 'bg-amber-50',
        'border' => 'border-amber-200',
        'text' => 'text-amber-800',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />',
    ],
    default => [
        'bg' => 'bg-red-50',
        'border' => 'border-red-200',
        'text' => 'text-semantic-danger',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />',
    ],
};
?>

<main class="mx-auto max-w-4xl space-y-6 font-sans">
    <!-- Breadcrumb / Tombol Navigasi Kembali -->
    <div>
        <a href="<?= BASE_URL ?>/mahasiswa/skripsi/hasil" class="inline-flex items-center gap-2 text-sm font-semibold text-neutral-dark transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-light rounded-lg">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"></path>
                <path d="M20 12H9"></path>
            </svg>
            Kembali ke Halaman Hasil Skripsi
        </a>
    </div>

    <!-- Header Info Mahasiswa -->
    <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="rounded-lg bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                        Sidang Skripsi
                    </span>
                    <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-neutral-dark">
                        Semester Genap 2026/2027
                    </span>
                </div>
                <h1 class="text-2xl font-bold tracking-tight text-neutral-dark mt-2">
                    <?= $escape($studentName) ?>
                </h1>
                <p class="text-sm font-semibold text-neutral-muted">
                    NIM: <span class="text-neutral-dark"><?= $escape($studentNim) ?></span> · Prodi <?= $escape($studentProdi) ?>
                </p>
                <div class="mt-3 rounded-xl border border-slate-100 bg-slate-50/70 p-3.5">
                    <p class="text-xs font-bold uppercase tracking-wider text-neutral-muted">Judul Skripsi</p>
                    <p class="mt-1 text-sm font-medium text-neutral-dark leading-relaxed">
                        <?= $escape($thesisTitle) ?>
                    </p>
                </div>
            </div>
        </div>
    </header>

    <!-- 1. CARD HASIL SIDANG: Total Nilai, Status Final (Draft), & Catatan Revisi 4 Dosen -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-6" aria-labelledby="heading-hasil-sidang">
        <div class="border-b border-slate-100 pb-4">
            <h2 id="heading-hasil-sidang" class="text-lg font-bold text-neutral-dark">
                Hasil Evaluasi Sidang Skripsi
            </h2>
            <p class="text-xs text-neutral-muted mt-0.5">
                Rangkuman keputusan dewan penguji dan rekap catatan perbaikan tugas akhir.
            </p>
        </div>

        <!-- Banner Nilai & Status Final Draft -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Box Total Nilai -->
            <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-5 flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold uppercase tracking-wider text-neutral-muted">Total Nilai Sidang</p>
                    <div class="mt-1 flex items-baseline gap-1">
                        <span class="text-3xl font-extrabold text-neutral-dark tabular-nums"><?= number_format($totalScore, 2) ?></span>
                        <span class="text-sm font-bold text-neutral-muted">/ <?= (int)$maxScore ?></span>
                    </div>
                    <p class="text-xs text-neutral-muted mt-1">Rata-rata akumulasi dari 4 dosen penilai</p>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-primary/10 text-primary">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path>
                        <polyline points="14 2 14 8 20 8"></polyline>
                        <line x1="16" y1="13" x2="8" y2="13"></line>
                        <line x1="16" y1="17" x2="8" y2="17"></line>
                        <polyline points="10 9 9 9 8 9"></polyline>
                    </svg>
                </div>
            </div>

            <!-- Box Status Final Draft dari Ketua Penguji -->
            <div class="rounded-2xl border <?= $badgeStatus['border'] ?> <?= $badgeStatus['bg'] ?> p-5 flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-1.5">
                        <p class="text-xs font-bold uppercase tracking-wider <?= $badgeStatus['text'] ?>">Status Final (Draft)</p>
                        <span class="rounded bg-white/70 px-1.5 py-0.5 text-xs font-semibold text-neutral-dark">Ketua Penguji</span>
                    </div>
                    <p class="mt-1 text-xl font-bold <?= $badgeStatus['text'] ?>">
                        <?= $escape($statusFinal) ?>
                    </p>
                    <p class="text-xs <?= $badgeStatus['text'] ?> mt-1 opacity-90">Menunggu verifikasi dan konfirmasi dari mahasiswa</p>
                </div>
                <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-white shadow-xs <?= $badgeStatus['text'] ?>">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <?= $badgeStatus['icon'] ?>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Daftar Catatan Revisi dari Keempat Dosen -->
        <div class="space-y-4 pt-2">
            <div class="flex items-center justify-between">
                <h3 class="text-sm font-bold uppercase tracking-wider text-neutral-dark">
                    Catatan Revisi Dewan Penguji (4 Dosen)
                </h3>
                <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-semibold text-neutral-muted">
                    <?= count($revisionNotes) ?> Catatan
                </span>
            </div>

            <div class="space-y-3">
                <?php foreach ($revisionNotes as $index => $item): ?>
                    <div class="rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-slate-300">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                            <div class="flex items-center gap-2.5">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md <?= !empty($item['is_chair']) ? 'bg-primary text-white' : 'bg-slate-100 text-neutral-dark' ?> text-xs font-bold">
                                    <?= $index + 1 ?>
                                </span>
                                <div>
                                    <p class="text-sm font-bold text-neutral-dark"><?= $escape($item['dosen']) ?></p>
                                    <p class="text-xs font-medium <?= !empty($item['is_chair']) ? 'text-primary' : 'text-neutral-muted' ?>">
                                        <?= $escape($item['peran']) ?>
                                    </p>
                                </div>
                            </div>
                            <?php if (!empty($item['is_chair'])): ?>
                                <span class="inline-flex items-center rounded-md bg-primary/10 px-2 py-0.5 text-xs font-bold text-primary">
                                    Ketua Penguji
                                </span>
                            <?php endif; ?>
                        </div>
                        <div class="mt-3 pl-8 sm:pl-8.5">
                            <p class="text-xs text-neutral-dark leading-relaxed font-medium">
                                <?= nl2br($escape($item['catatan'])) ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 2. CARD KONFIRMASI: Aksi Terima / Tolak Hasil -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-5" aria-labelledby="heading-konfirmasi">
        <div class="flex items-start gap-4">
            <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-primary/10 text-primary">
                <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="12" y1="16" x2="12" y2="12"></line>
                    <line x1="12" y1="8" x2="12.01" y2="8"></line>
                </svg>
            </div>
            <div class="min-w-0 flex-1">
                <h2 id="heading-konfirmasi" class="text-base font-bold text-neutral-dark">
                    Konfirmasi Penerimaan Hasil Sidang Skripsi
                </h2>
                <p class="text-sm font-semibold text-neutral-dark mt-1">
                    Apakah Anda menerima hasil sidang ini?
                </p>
                <p class="text-xs text-neutral-muted mt-1 leading-relaxed">
                    Dengan menekan <strong>Terima Hasil</strong>, Anda menyetujui seluruh nilai akhir dan berkewajiban menyelesaikan catatan revisi dari keempat dewan penilai. Jika Anda memilih <strong>Tolak Hasil</strong>, status kelulusan akan dibatalkan.
                </p>
            </div>
        </div>

        <!-- Tombol Aksi Form Konfirmasi -->
        <form id="formKonfirmasiHasil" method="POST" action="<?= BASE_URL ?>/mahasiswa/skripsi/hasil/konfirmasi" class="flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-3 pt-3 border-t border-slate-100">
            <?= Auth::csrfField() ?>
            <input type="hidden" name="ta_id" value="<?= $escape($result['tugas_akhir_id'] ?? ($result['id'] ?? '')) ?>">
            <input type="hidden" name="action_type" id="actionTypeInput" value="terima">

            <!-- Tombol Tolak Hasil (bg-red-600) -->
            <button
                type="button"
                id="btnTolakHasil"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <line x1="15" y1="9" x2="9" y2="15"></line>
                    <line x1="9" y1="9" x2="15" y2="15"></line>
                </svg>
                Tolak Hasil
            </button>

            <!-- Tombol Terima Hasil (bg-emerald-600) -->
            <button
                type="submit"
                id="btnTerimaHasil"
                class="inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400"
            >
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="20 6 9 17 4 12"></polyline>
                </svg>
                Terima Hasil
            </button>
        </form>
    </section>
</main>

<!-- JAVASCRIPT: Logika Konfirmasi & Alert Pop-up Penolakan Hasil -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const btnTolak = document.getElementById('btnTolakHasil');
    const formKonfirmasi = document.getElementById('formKonfirmasiHasil');
    const actionInput = document.getElementById('actionTypeInput');

    if (btnTolak && formKonfirmasi) {
        btnTolak.addEventListener('click', function (e) {
            e.preventDefault();
            
            const warningMessage = "Jika Anda menolak, status Anda akan otomatis menjadi Tidak Lulus dan Anda harus mengulang dari alur bimbingan. Apakah Anda yakin?";
            
            const confirmed = window.confirm(warningMessage);
            if (confirmed) {
                if (actionInput) {
                    actionInput.value = 'tolak';
                }
                formKonfirmasi.submit();
            }
        });
    }

    if (formKonfirmasi) {
        formKonfirmasi.addEventListener('submit', function (e) {
            if (actionInput && actionInput.value === 'terima') {
                const proceed = window.confirm("Apakah Anda yakin ingin menerima hasil sidang skripsi ini dan melanjutkan ke tahap revisi?");
                if (!proceed) {
                    e.preventDefault();
                }
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
