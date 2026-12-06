<?php
$page = $page ?? 'skripsi';
$title = $title ?? 'Tahap Skripsi Terkunci - SPIRIT Academic';
require_once __DIR__ . '/../layout/header.php';

$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$status = strtolower((string) ($currentStatus ?? ''));

$statusInfoMap = [
    '' => [
        'label' => 'Belum Memiliki Pengajuan Judul',
        'desc'  => 'Anda belum mengajukan judul tugas akhir. Silakan ajukan judul terlebih dahulu sebelum memasuki tahap proposal dan skripsi.',
        'url'   => BASE_URL . '/mahasiswa/pengajuan-judul',
        'cta'   => 'Buka Pengajuan Judul',
    ],
    'pengajuan_judul' => [
        'label' => 'Pengajuan Judul',
        'desc'  => 'Pengajuan judul Anda masih menunggu persetujuan dosen pembimbing. Selesaikan tahap pengajuan judul dan seminar proposal terlebih dahulu.',
        'url'   => BASE_URL . '/mahasiswa/pengajuan-judul',
        'cta'   => 'Lihat Pengajuan Judul',
    ],
    'bimbingan_proposal' => [
        'label' => 'Bimbingan Proposal',
        'desc'  => 'Anda sedang berada pada tahap Bimbingan Proposal. Selesaikan bimbingan, ikuti Seminar Proposal, dan tuntaskan Revisi Proposal untuk membuka tahap Skripsi.',
        'url'   => BASE_URL . '/mahasiswa/sempro/bimbingan',
        'cta'   => 'Ke Bimbingan Proposal',
    ],
    'pengajuan_seminar' => [
        'label' => 'Pengajuan Sempro',
        'desc'  => 'Pengajuan Seminar Proposal Anda sedang diproses. Selesaikan persetujuan dosen dan pastikan draft tersedia agar dapat mengikuti Seminar Proposal dan membuka tahap Skripsi.',
        'url'   => BASE_URL . '/mahasiswa/sempro/pengajuan',
        'cta'   => 'Ke Pengajuan Sempro',
    ],
    'seminar_proposal' => [
        'label' => 'Seminar Proposal',
        'desc'  => 'Anda sedang berada pada tahap Seminar Proposal. Setelah hasil seminar diumumkan dan Revisi Proposal disetujui, tahap Skripsi akan terbuka.',
        'url'   => BASE_URL . '/mahasiswa/sempro/hasil',
        'cta'   => 'Lihat Hasil Sempro',
    ],
    'revisi_proposal' => [
        'label' => 'Revisi Proposal',
        'desc'  => 'Anda perlu menyelesaikan Revisi Seminar Proposal terlebih dahulu. Unggah perbaikan dan pastikan dosen menyetujui revisi Anda agar dapat melanjutkan ke tahap Skripsi.',
        'url'   => BASE_URL . '/mahasiswa/sempro/revisi',
        'cta'   => 'Ke Halaman Revisi Proposal',
    ],
];

$info = $statusInfoMap[$status] ?? [
    'label' => $status !== '' ? ucwords(str_replace('_', ' ', $status)) : 'Tahap Proposal',
    'desc'  => 'Tahap Skripsi baru dapat diakses setelah Anda menyelesaikan Seminar Proposal dan Revisi Proposal.',
    'url'   => BASE_URL . '/mahasiswa/sempro/revisi',
    'cta'   => 'Ke Modul Seminar Proposal',
];
?>

<div class="mx-auto max-w-3xl py-8 font-sans">
    <section class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm sm:p-10">
        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-amber-50 text-amber-600 ring-1 ring-amber-200/60">
            <svg class="h-8 w-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
            </svg>
        </div>

        <p class="mt-5 text-xs font-bold uppercase tracking-wider text-amber-700">Akses Tahap Skripsi Terkunci</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800"><?= $escape($gateTitle ?? 'Tahap Skripsi Belum Tersedia') ?></h1>

        <div class="mt-4 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-slate-50 px-3.5 py-1.5 text-xs font-semibold text-slate-700">
            <span class="h-2 w-2 rounded-full bg-amber-500"></span>
            <span>Status Saat Ini: <?= $escape($info['label']) ?></span>
        </div>

        <?php if (!empty($judul)): ?>
            <p class="mt-4 text-xs text-slate-500">
                Judul: <span class="font-semibold text-slate-700"><?= $escape($judul) ?></span>
            </p>
        <?php endif; ?>

        <p class="mx-auto mt-4 max-w-xl text-sm leading-relaxed text-slate-600">
            <?= $escape($info['desc']) ?>
        </p>

        <div class="mt-7 flex flex-wrap items-center justify-center gap-3">
            <a href="<?= $escape($info['url']) ?>" class="inline-flex items-center gap-2 rounded-xl bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                <span><?= $escape($info['cta']) ?></span>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
            </a>
            <a href="<?= BASE_URL ?>/dashboard" class="inline-flex items-center gap-2 rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">
                Kembali ke Dashboard
            </a>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/../layout/footer.php'; ?>
