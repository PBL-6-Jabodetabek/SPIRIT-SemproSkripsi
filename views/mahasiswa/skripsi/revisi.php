<?php
$page = 'revisi-skripsi';
$title = 'Revisi Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');

// Data mahasiswa & skripsi (dapat dari controller atau default dummy)
$studentName = (string) ($currentUser['nama_lengkap'] ?? 'Ahmad Fauzi');
$studentNim = (string) ($currentUser['nim'] ?? '2101012345');
$studentProdi = (string) ($tugasAkhir['nama_prodi'] ?? 'Teknik Informatika');
$thesisTitle = (string) ($tugasAkhir['judul'] ?? 'Rancang Bangun Sistem Informasi Manajemen Tugas Akhir dan Skripsi Berbasis Web Menggunakan Arsitektur Clean Enterprise');
$sidangDate = (string) ($tugasAkhir['tanggal_sidang'] ?? '25 November 2026');
$chairName = (string) ($tugasAkhir['ketua_penguji'] ?? 'Dr. Eng. Ir. Hendra Gunawan, S.T., M.T.');
$deadlineDate = (string) ($tugasAkhir['batas_revisi'] ?? '09 Desember 2026');

// Daftar catatan revisi dewan penilai (jika ada data asli $catatanPenguji dari DB, prioritaskan)
$revisionNotes = [];
if (!empty($catatanPenguji) && is_array($catatanPenguji)) {
    foreach ($catatanPenguji as $cp) {
        $revisionNotes[] = [
            'dosen'    => $cp['dosen_nama'] ?? ($cp['nama'] ?? 'Dosen Penguji'),
            'peran'    => $cp['peran'] ?? 'Dewan Penguji',
            'is_chair' => !empty($cp['is_chair']),
            'catatan'  => $cp['catatan'] ?? ($cp['revisi'] ?? '-'),
        ];
    }
} else {
    // Fallback dummy 4 Dosen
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
}
?>

<main class="mx-auto max-w-5xl space-y-6 font-sans">
    <!-- Breadcrumb / Tombol Kembali -->
    <div>
        <a href="<?= BASE_URL ?>/mahasiswa/skripsi/hasil" class="inline-flex items-center gap-2 text-sm font-semibold text-neutral-dark transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-light rounded-lg">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"></path>
                <path d="M20 12H9"></path>
            </svg>
            Kembali ke Hasil Sidang Skripsi
        </a>
    </div>

    <!-- Header Informasi Mahasiswa & Skripsi -->
    <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <div class="flex items-center gap-2">
                    <span class="rounded-lg bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                        Tahap Revisi Skripsi
                    </span>
                    <span class="rounded-lg bg-amber-50 border border-amber-200 px-2.5 py-1 text-xs font-semibold text-amber-800">
                        Lulus dengan Revisi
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

    <!-- CARD STATUS REVISI (OFFLINE / DI LUAR SISTEM) -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4" aria-labelledby="status-revisi-heading">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <h2 id="status-revisi-heading" class="text-base font-bold text-neutral-dark">
                Status Pelaksanaan Revisi
            </h2>
            <span class="rounded-full bg-blue-50 px-3 py-1 text-xs font-bold text-blue-700 border border-blue-200">
                Offline / Luar Sistem
            </span>
        </div>

        <!-- Banner Informasi Utama Revisi di Luar Sistem -->
        <div class="rounded-2xl border border-blue-200 bg-blue-50/70 p-5">
            <div class="flex items-start gap-4">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-blue-600 text-white shadow-xs">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                </div>
                <div class="min-w-0 flex-1 space-y-1">
                    <p class="text-sm font-bold text-blue-950">
                        Revisi sedang dikerjakan di luar sistem. Silakan hubungi Ketua Penguji untuk konfirmasi.
                    </p>
                    <p class="text-xs text-blue-800 leading-relaxed">
                        Seluruh proses perbaikan naskah, asistensi lembar revisi, dan pemeriksaan dokumen tugas akhir dilakukan secara luring/offline langsung dengan dewan penguji. Sistem ini tidak memerlukan unggah berkas (upload file).
                    </p>
                </div>
            </div>
        </div>

        <!-- Detail Informasi Kontak & Batas Waktu -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2">
            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
                <p class="text-xs font-bold uppercase tracking-wider text-neutral-muted">Ketua Penguji</p>
                <p class="mt-1 text-sm font-bold text-neutral-dark"><?= $escape($chairName) ?></p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
                <p class="text-xs font-bold uppercase tracking-wider text-neutral-muted">Tanggal Sidang</p>
                <p class="mt-1 text-sm font-bold text-neutral-dark"><?= $escape($sidangDate) ?></p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-3.5">
                <p class="text-xs font-bold uppercase tracking-wider text-neutral-muted">Batas Waktu Revisi</p>
                <p class="mt-1 text-sm font-bold text-semantic-danger"><?= $escape($deadlineDate) ?></p>
            </div>
        </div>
    </section>

    <!-- DAFTAR CATATAN REVISI DARI DEWAN PENILAI -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4" aria-labelledby="catatan-revisi-heading">
        <div class="flex items-center justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 id="catatan-revisi-heading" class="text-base font-bold text-neutral-dark">
                    Daftar Catatan Revisi Dewan Penguji
                </h2>
                <p class="text-xs text-neutral-muted mt-0.5">
                    Gunakan poin perbaikan berikut sebagai panduan konsultasi dan perbaikan dokumen offline Anda.
                </p>
            </div>
            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-neutral-dark">
                4 Dosen
            </span>
        </div>

        <div class="space-y-3 pt-1">
            <?php foreach ($revisionNotes as $index => $item): ?>
                <div class="rounded-xl border border-slate-200 bg-white p-4 transition-colors hover:border-slate-300">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2 border-b border-slate-100 pb-3">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-md <?= !empty($item['is_chair']) ? 'bg-primary text-white' : 'bg-slate-100 text-neutral-dark' ?> text-xs font-bold">
                                <?= $index + 1 ?>
                            </span>
                            <div>
                                <p class="text-sm font-bold text-neutral-dark"><?= $escape($item['dosen']) ?></p>
                                <p class="text-xs font-medium <?= !empty($item['is_chair']) ? 'text-primary font-semibold' : 'text-neutral-muted' ?>">
                                    <?= $escape($item['peran']) ?>
                                </p>
                            </div>
                        </div>
                        <?php if (!empty($item['is_chair'])): ?>
                            <span class="inline-flex items-center rounded-md bg-primary/10 px-2 py-0.5 text-xs font-bold text-primary">
                                Verifikator Akhir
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

        <!-- Petunjuk Alur Offline -->
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 mt-4">
            <h3 class="text-xs font-bold uppercase tracking-wider text-neutral-dark">Langkah Setelah Revisi Selesai Disetujui:</h3>
            <ol class="mt-2 list-decimal list-inside space-y-1 text-xs text-neutral-muted leading-relaxed">
                <li>Bawa draf skripsi dan lembar persetujuan revisi fisik ke seluruh anggota dewan penguji dan pembimbing.</li>
                <li>Setelah semua tanda tangan terpenuhi, serahkan lembar bukti kepada <strong>Ketua Penguji</strong>.</li>
                <li>Ketua Penguji akan menekan tombol konfirmasi di sistem untuk mengupdate <strong>Berita Acara</strong> dan menerbitkan <strong>Surat Keputusan (SK) Kelulusan</strong> Anda secara otomatis.</li>
            </ol>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
