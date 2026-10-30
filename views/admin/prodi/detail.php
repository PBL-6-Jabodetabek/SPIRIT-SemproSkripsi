<?php
$page = 'prodi';
// Data dummy untuk preview UI.
// Jika $prodi tersedia dari controller, data asli yang dipakai.
$prodi = $prodi ?? [
    'id'         => 'preview-prodi',
    'kode_prodi' => 'TI',
    'nama_prodi' => 'Teknik Informatika',
    'jenjang'    => 'D4',
];

$namaProdi = $prodi['nama_prodi'] ?? 'Program Studi';
$title = 'Detail Program Studi - ' . htmlspecialchars($namaProdi);
require_once __DIR__ . '/../../layout/header.php';

// Helper inisial nama
if (!function_exists('getInisialNama')) {
    function getInisialNama(string $nama): string
    {
        $kata = preg_split('/\s+/', trim($nama));
        $inisial = '';
        foreach (array_slice($kata, 0, 2) as $k) {
            $inisial .= strtoupper($k[0] ?? '');
        }
        return $inisial ?: 'PR';
    }
}

$inisial = getInisialNama($namaProdi);
?>

<div class="space-y-6 max-w-5xl mx-auto">

    <!-- 1. TOP HEADER (Navigasi & Aksi) -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2">
        <!-- Kiri: Tombol Back -->
        <a href="<?= BASE_URL ?>/admin/prodi" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary transition-colors">
            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="19" y1="12" x2="5" y2="12"></line>
                <polyline points="12 19 5 12 12 5"></polyline>
            </svg>
            <span>Kembali ke Daftar Prodi</span>
        </a>

        <!-- Kanan: Tombol Edit & Hapus Sejajar -->
        <div class="flex items-center gap-3">
            <!-- Tombol Edit -->
            <a href="<?= BASE_URL ?>/admin/prodi/<?= htmlspecialchars($prodi['id'] ?? '') ?>/edit" class="inline-flex items-center gap-2 bg-primary hover:bg-primaryhover text-white text-xs font-semibold px-4 py-2.5 rounded-xl shadow-sm transition-colors duration-150">
                <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                </svg>
                <span>Edit Prodi</span>
            </a>

            <!-- Tombol Hapus -->
            <form action="<?= BASE_URL ?>/admin/prodi/<?= htmlspecialchars($prodi['id'] ?? '') ?>/delete"
                method="POST"
                class="inline"
                data-confirm="Apakah Anda yakin ingin menghapus program studi <?= htmlspecialchars($namaProdi, ENT_QUOTES, 'UTF-8') ?>? Data yang dihapus tidak dapat dipulihkan kembali.">
                <button type="submit" class="inline-flex items-center gap-2 bg-white hover:bg-red-50 text-red-600 border border-red-300 px-4 py-2.5 rounded-xl text-xs font-semibold transition-colors duration-150">
                    <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        <line x1="10" y1="11" x2="10" y2="17"></line>
                        <line x1="14" y1="11" x2="14" y2="17"></line>
                    </svg>
                    <span>Hapus Prodi</span>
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
                    <?= htmlspecialchars($namaProdi) ?>
                </h1>

                <!-- Baris Kode & Jenjang -->
                <div class="text-sm text-slate-500 mt-1.5 flex flex-wrap items-center justify-center sm:justify-start gap-y-1 gap-x-4">
                    <span>Kode: <strong class="text-slate-700"><?= htmlspecialchars($prodi['kode_prodi'] ?? '-') ?></strong></span>
                    <span class="text-slate-300 hidden sm:inline">&bull;</span>
                    <span>Jenjang: <strong class="text-slate-700"><?= htmlspecialchars($prodi['jenjang'] ?? '-') ?></strong></span>
                </div>
            </div>

        </div>
    </div>

    <!-- 3. DETAIL INFORMASI (Grid 2 Kolom) -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        <!-- Card 1: Identitas Program Studi -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100 mb-5">
                    <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                            <polyline points="9 22 9 12 15 12 15 22"></polyline>
                        </svg>
                    </div>
                    <h2 class="text-base font-bold text-slate-800">Identitas Program Studi</h2>
                </div>

                <div class="space-y-3">
                    <!-- Kode Prodi -->
                    <div class="border-b border-slate-100 pb-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Kode Prodi</p>
                        <p class="text-sm font-medium text-slate-800 font-mono"><?= htmlspecialchars($prodi['kode_prodi'] ?? '-') ?></p>
                    </div>

                    <!-- Nama Prodi -->
                    <div class="border-b border-slate-100 pb-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Nama Prodi</p>
                        <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($namaProdi) ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 2: Informasi Akademik -->
        <div class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-2.5 pb-4 border-b border-slate-100 mb-5">
                    <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 10v6M2 10l10-5 10 5-10 5z"></path>
                            <path d="M6 12v5c3 3 9 3 12 0v-5"></path>
                        </svg>
                    </div>
                    <h2 class="text-base font-bold text-slate-800">Informasi Akademik</h2>
                </div>

                <div class="space-y-3">
                    <!-- Jenjang -->
                    <div class="border-b border-slate-100 pb-3">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-1">Jenjang</p>
                        <p class="text-sm font-medium text-slate-800"><?= htmlspecialchars($prodi['jenjang'] ?? '-') ?></p>
                    </div>
                </div>
            </div>
        </div>

    </div>

</div>

<script>
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) {
        event.preventDefault();
      }
    });
  });
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>