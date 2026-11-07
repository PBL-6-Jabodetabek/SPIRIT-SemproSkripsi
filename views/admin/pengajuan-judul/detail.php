<?php
$page = 'pengajuan-judul';
$title = 'Detail Pengajuan Judul - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$pengajuan = $pengajuan ?? [];
$decodedReferences = json_decode((string) ($pengajuan['sumber_referensi_json'] ?? '[]'), true);
$references = is_array($decodedReferences) ? $decodedReferences : [];
$typeLabels = [
    'topik_dosen' => 'Judul dosen',
    'topik_sendiri' => 'Judul sendiri',
    'judul_dosen' => 'Judul dosen',
    'judul_sendiri' => 'Judul sendiri',
];
$statusLabels = [
    'pengajuan_judul' => 'Menunggu',
    'disetujui' => 'Disetujui',
    'bimbingan_proposal' => 'Bimbingan Proposal',
    'seminar_proposal' => 'Seminar Proposal',
    'revisi_proposal' => 'Revisi Proposal',
    'bimbingan_skripsi' => 'Bimbingan Skripsi',
    'sidang_skripsi' => 'Sidang Skripsi',
    'revisi_skripsi' => 'Revisi Skripsi',
    'lulus' => 'Lulus',
    'tidak_lulus' => 'Tidak Lulus',
];
$statusClasses = [
    'pengajuan_judul' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
    'disetujui' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    'lulus' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    'tidak_lulus' => 'bg-red-50 text-red-700 ring-red-600/20',
];
$status = (string) ($pengajuan['status'] ?? '');
$statusLabel = $statusLabels[$status] ?? ucwords(str_replace('_', ' ', $status ?: 'Belum ditentukan'));
$statusClass = $statusClasses[$status] ?? 'bg-slate-100 text-slate-700 ring-slate-500/10';
$type = (string) ($pengajuan['type'] ?? '');
$typeLabel = $typeLabels[$type] ?? ucwords(str_replace('_', ' ', $type ?: '-'));
$tahunAkademik = isset($pengajuan['tahun'])
    ? $pengajuan['tahun'] . ' / ' . ($pengajuan['semester'] ?? '-')
    : '-';
$dosenPilihan = $pengajuan['dosen_pilihan'] ?? $pengajuan['pilihan_dosen'] ?? [];
if (!is_array($dosenPilihan)) $dosenPilihan = [];
$dosenPilihanByOrder = [];
foreach ($dosenPilihan as $index => $pilihan) {
    $urutanPilihan = (int) (is_array($pilihan) ? ($pilihan['urutan'] ?? $index + 1) : $index + 1);
    if ($urutanPilihan >= 1 && $urutanPilihan <= 3) $dosenPilihanByOrder[$urutanPilihan] = $pilihan;
}
$detailUrl = BASE_URL . '/admin/pengajuan-judul/' . rawurlencode((string) ($pengajuan['id'] ?? ''));
?>

<main class="font-sans max-w-7xl mx-auto space-y-6">
    <!-- Header halaman: navigasi, judul, dan aksi utama -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="<?= BASE_URL ?>/admin/pengajuan-judul" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-300 transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 19l-7-7 7-7"></path></svg>
                Kembali ke Daftar
            </a>
            <div class="hidden sm:block h-8 border-l border-slate-200"></div>
            <div>
                <h1 class="text-xl font-bold text-slate-800 tracking-tight">Detail Pengajuan Judul</h1>
                <p class="text-sm text-slate-500 mt-0.5">Informasi lengkap pengajuan tugas akhir.</p>
            </div>
        </div>
        <div class="flex items-center gap-2 self-start sm:self-auto">
            <a href="<?= $detailUrl ?>/edit" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-lg px-4 py-2.5 shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/40 transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Edit Pengajuan
            </a>
            <form action="<?= $detailUrl ?>/delete" method="POST" data-confirm="Yakin ingin menghapus pengajuan ini?">
                <?= Auth::csrfField() ?>
                <button type="submit" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg border border-red-200 bg-white text-sm font-semibold text-red-600 hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200 transition-colors">
                    <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                    Hapus
                </button>
            </form>
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between shadow-sm" role="status">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center justify-between shadow-sm" role="alert">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        </div>
    <?php endif; ?>

    <!-- Layout utama: konten penelitian dua pertiga, ringkasan sepertiga -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 items-start">
        <div class="lg:col-span-2 space-y-6">
            <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <div class="flex items-start justify-between gap-4 mb-5">
                    <div>
                        <p class="text-xs font-bold uppercase tracking-wider text-slate-400 mb-2">Informasi Penelitian</p>
                        <h2 class="text-xl font-bold text-slate-800 leading-snug"><?= htmlspecialchars($pengajuan['judul'] ?? '-') ?></h2>
                        <p class="text-slate-500 mt-1"><?= htmlspecialchars($pengajuan['sub_judul'] ?? '-') ?></p>
                    </div>
                    <span class="shrink-0 inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusClass ?>">
                        <span class="mr-1.5" aria-hidden="true"><?= in_array($status, ['pengajuan_judul'], true) ? '◷' : (in_array($status, ['disetujui', 'lulus'], true) ? '✓' : '•') ?></span>
                        <?= htmlspecialchars($statusLabel) ?>
                    </span>
                </div>
                <div class="space-y-5">
                    <div>
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-2">Abstrak</h3>
                        <p class="text-sm text-slate-600 leading-relaxed whitespace-pre-line"><?= htmlspecialchars($pengajuan['abstrak'] ?? '-') ?></p>
                    </div>
                </div>
            </section>

            <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <div class="flex items-center justify-between gap-4 mb-5">
                    <div>
                        <h2 class="text-base font-bold text-slate-800">Sumber Referensi</h2>
                        <p class="text-xs text-slate-400 mt-1">Daftar sumber yang dilampirkan pada pengajuan.</p>
                    </div>
                    <span class="text-xs font-semibold text-slate-500 bg-slate-100 rounded-full px-2.5 py-1"><?= count($references) ?> Referensi</span>
                </div>
                <?php if (empty($references)): ?>
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 px-4 py-8 text-center">
                        <p class="text-sm font-medium text-slate-600">Belum ada sumber referensi.</p>
                    </div>
                <?php else: ?>
                    <ol class="space-y-3">
                        <?php foreach ($references as $index => $reference): ?>
                            <?php
                            if (is_array($reference)) {
                                $referenceTitle = (string) ($reference['judul'] ?? 'Referensi tanpa judul');
                                $referenceAuthor = (string) ($reference['penulis'] ?? '');
                                $referenceYear = (string) ($reference['tahun'] ?? '');
                                $referenceDoi = trim((string) ($reference['doi'] ?? ''));
                            } else {
                                $referenceTitle = (string) $reference;
                                $referenceAuthor = '';
                                $referenceYear = '';
                                $referenceDoi = '';
                            }
                            $doiUrl = '';
                            if ($referenceDoi !== '') {
                                $doiUrl = preg_match('#^https?://#i', $referenceDoi)
                                    ? $referenceDoi
                                    : 'https://doi.org/' . ltrim($referenceDoi, '/');
                            }
                            ?>
                            <li class="bg-slate-50 border border-slate-100 rounded-lg p-4 flex gap-4">
                                <span class="shrink-0 inline-flex items-center justify-center w-8 h-8 rounded-full bg-white border border-slate-200 text-xs font-bold text-slate-500"><?= $index + 1 ?></span>
                                <div class="min-w-0 flex-1">
                                    <h3 class="text-sm font-bold text-slate-800"><?= htmlspecialchars($referenceTitle) ?></h3>
                                    <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-slate-500">
                                        <?php if ($referenceAuthor !== ''): ?><span>Penulis: <?= htmlspecialchars($referenceAuthor) ?></span><?php endif; ?>
                                        <?php if ($referenceYear !== ''): ?><span>Tahun: <?= htmlspecialchars($referenceYear) ?></span><?php endif; ?>
                                    </div>
                                    <?php if ($doiUrl !== ''): ?>
                                        <a href="<?= htmlspecialchars($doiUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 mt-2 text-xs font-semibold text-blue-600 hover:text-blue-800 focus:outline-none focus:underline break-all">
                                            DOI / Link
                                            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3h7v7"></path><path d="M10 14 21 3"></path><path d="M21 14v6a1 1 0 0 1-1 1H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h6"></path></svg>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </section>

            <?php if (!empty($pengajuan['anggota_kelompok'])): ?>
            <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <h2 class="text-base font-bold text-slate-800 mb-4">Anggota Kelompok</h2>
                <ol class="space-y-3">
                    <?php foreach ($pengajuan['anggota_kelompok'] as $index => $anggota): ?>
                        <li class="flex items-center gap-3 rounded-lg bg-slate-50 border border-slate-100 p-3">
                            <span class="inline-flex items-center justify-center w-7 h-7 rounded-full bg-white border border-slate-200 text-xs font-bold text-slate-500"><?= $index + 1 ?></span>
                            <div>
                                <p class="text-sm font-semibold text-slate-700"><?= htmlspecialchars($anggota['nama_lengkap']) ?></p>
                                <p class="text-xs text-slate-500">NIM <?= htmlspecialchars($anggota['nim']) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </section>
            <?php endif; ?>
        </div>

        <aside class="space-y-6">
            <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <h2 class="text-base font-bold text-slate-800 mb-5">Informasi Mahasiswa</h2>
                <dl class="space-y-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Nama Mahasiswa</dt>
                        <dd class="text-sm font-bold text-slate-800"><?= htmlspecialchars($pengajuan['mahasiswa_nama'] ?? 'Mahasiswa tidak tersedia') ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">NIM</dt>
                        <dd class="text-sm font-medium text-slate-700"><?= htmlspecialchars($pengajuan['nim'] ?? '-') ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Program Studi</dt>
                        <dd class="text-sm font-medium text-slate-700"><?= htmlspecialchars($pengajuan['nama_prodi'] ?? '-') ?></dd>
                    </div>
                </dl>
            </section>

            <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <h2 class="text-base font-bold text-slate-800 mb-5">Status &amp; Jadwal</h2>
                <dl class="space-y-4">
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1.5">Status Pengajuan</dt>
                        <dd><span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Jenis Pengajuan</dt>
                        <dd class="text-sm font-medium text-slate-700"><?= htmlspecialchars($typeLabel) ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Topik Dosen</dt>
                        <dd class="text-sm font-medium text-slate-700"><?= htmlspecialchars($pengajuan['topik_dosen_judul'] ?? 'Topik tidak tersedia') ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Tahun Akademik</dt>
                        <dd class="text-sm font-medium text-slate-700"><?= htmlspecialchars($tahunAkademik) ?></dd>
                    </div>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400 mb-1">Dosen Pembimbing</dt>
                        <dd class="text-sm font-medium text-slate-700"><?= htmlspecialchars($pengajuan['pembimbing_nama'] ?? 'Belum ditentukan') ?></dd>
                    </div>
                </dl>
            </section>

            <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
                <h2 class="text-base font-bold text-slate-800 mb-4">Dosen Pembimbing Pilihan</h2>
                <ol class="space-y-3">
                    <?php for ($urutan = 1; $urutan <= 3; $urutan++): ?>
                        <?php
                        $pilihan = $dosenPilihanByOrder[$urutan] ?? null;
                        $namaDosen = is_array($pilihan)
                            ? (string) ($pilihan['dosen_nama'] ?? $pilihan['nama_lengkap'] ?? 'Belum dipilih')
                            : (is_string($pilihan) ? $pilihan : 'Belum dipilih');
                        $statusPilihan = is_array($pilihan) ? (string) ($pilihan['status'] ?? '') : '';
                        $statusPilihanLabel = [
                            'pending' => 'Pending',
                            'diterima' => 'Diterima',
                            'ditolak' => 'Ditolak',
                        ][$statusPilihan] ?? 'Belum ditentukan';
                        $statusPilihanClass = [
                            'pending' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
                            'diterima' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
                            'ditolak' => 'bg-red-50 text-red-700 ring-red-600/20',
                        ][$statusPilihan] ?? 'bg-slate-100 text-slate-600 ring-slate-500/10';
                        ?>
                        <li class="flex items-start gap-3">
                            <span class="shrink-0 inline-flex items-center justify-center w-7 h-7 rounded-full bg-slate-100 text-xs font-bold text-slate-600"><?= $urutan ?></span>
                            <div class="flex-1 min-w-0">
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-400">Prioritas <?= $urutan ?></p>
                                <div class="mt-0.5 flex flex-wrap items-center gap-2">
                                    <p class="text-sm font-medium <?= $namaDosen === 'Belum dipilih' ? 'text-slate-400' : 'text-slate-700' ?>"><?= htmlspecialchars($namaDosen) ?></p>
                                    <span class="inline-flex items-center rounded-full px-2 py-0.5 text-xs font-semibold ring-1 ring-inset <?= $statusPilihanClass ?>"><?= htmlspecialchars($statusPilihanLabel) ?></span>
                                </div>
                            </div>
                        </li>
                    <?php endfor; ?>
                </ol>
            </section>
        </aside>
    </div>
</main>

<script>
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
