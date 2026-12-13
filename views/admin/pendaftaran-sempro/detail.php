<?php
$page = 'pendaftaran-sempro';
$registration = is_array($registration ?? null) ? $registration : [];
$id = (string) ($registration['id'] ?? '');
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/sempro/pendaftaran'), '/');
$title = 'Detail Pendaftaran Sempro - ' . htmlspecialchars((string) ($registration['nama'] ?? '-'), ENT_QUOTES, 'UTF-8');
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$displayDate = static function (?string $value): string {
    if ($value === null || trim($value) === '') {
        return '-';
    }
    $ts = strtotime($value);
    return $ts ? date('d M Y, H:i', $ts) . ' WIB' : '-';
};

$status = (string) ($registration['status'] ?? 'Menunggu Verifikasi');
$statusClass = match ($status) {
    'Siap Dijadwalkan'    => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'Belum Daftar Sempro' => 'border-sky-200 bg-sky-50 text-sky-800',
    'Jadwal Ditentukan'   => 'border-primary/20 bg-primary/10 text-primary',
    default               => 'border-amber-200 bg-amber-50 text-amber-800',
};

$hasActiveJadwal = !empty($registration['has_active_jadwal']);
$canDelete = !$hasActiveJadwal && !in_array((string) ($registration['status_ta'] ?? ''), ['revisi_proposal', 'bimbingan_skripsi', 'sidang_skripsi', 'revisi_skripsi', 'lulus'], true);
$anggotaKelompok = is_array($registration['anggota_kelompok'] ?? null) ? $registration['anggota_kelompok'] : [];
$logs = is_array($registration['logs'] ?? null) ? $registration['logs'] : [];
// Hilangkan entri duplikat (log disimpan per-penerima notifikasi) agar riwayat aktivitas tidak tampil ganda.
$dedupedLogs = [];
$seenLogKeys = [];
foreach ($logs as $log) {
    $key = implode('|', [
        (string) ($log['aktivitas'] ?? ''),
        (string) ($log['keterangan'] ?? ''),
        (string) ($log['status_lama'] ?? ''),
        (string) ($log['status_baru'] ?? ''),
        (string) ($log['created_at'] ?? ''),
        (string) ($log['actor_email'] ?? ''),
    ]);
    if (isset($seenLogKeys[$key])) {
        continue;
    }
    $seenLogKeys[$key] = true;
    $dedupedLogs[] = $log;
}
$logs = $dedupedLogs;
$jadwal = is_array($registration['jadwal'] ?? null) ? $registration['jadwal'] : null;
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <!-- Navigasi & aksi -->
    <header class="flex flex-col gap-4 pb-2 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Kembali ke Daftar Pendaftaran</span>
        </a>

        <div class="flex flex-wrap items-center gap-3">
            <a href="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/edit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-4 py-2.5 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                <span>Edit Pendaftaran</span>
            </a>

            <?php if ($canDelete): ?>
                <form action="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/delete" method="POST" class="inline" data-confirm="Apakah Anda yakin ingin menghapus data pendaftaran seminar proposal ini? Tindakan ini tidak dapat dibatalkan.">
                    <?= Auth::csrfField() ?>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl border border-red-300 bg-white px-4 py-2.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                        <span>Hapus</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <!-- Flash Notifications -->
    <?php if (!empty($success)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
            </svg>
            <span><?= $escape($success) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
            </svg>
            <span><?= $escape($error) ?></span>
        </div>
    <?php endif; ?>

    <!-- Ringkasan Mahasiswa -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mahasiswa Pendaftar</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800"><?= $escape($registration['nama'] ?? '-') ?></h1>
                <p class="mt-1 text-sm text-slate-500">
                    NIM <?= $escape($registration['nim'] ?? '-') ?> · <?= $escape($registration['nama_prodi'] ?? '-') ?> · Tahun Akademik <?= $escape($registration['tahun_akademik'] ?? '-') ?>
                </p>
            </div>
            <span class="inline-flex shrink-0 self-start rounded-full border px-3 py-1.5 text-xs font-semibold <?= $statusClass ?>">
                <?= $escape($status) ?>
            </span>
        </div>

        <?php if (count($anggotaKelompok) > 1): ?>
            <div class="mt-5 border-t border-slate-100 pt-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Anggota Kelompok</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <?php foreach ($anggotaKelompok as $anggota): ?>
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-700">
                            <span class="font-semibold"><?= $escape($anggota['nama'] ?? '-') ?></span>
                            <span class="text-slate-500">(<?= $escape($anggota['nim'] ?? '-') ?>)</span>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
        <!-- Informasi Proposal -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-800">Informasi Proposal</h2>
            </div>
            <dl class="space-y-4">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Judul Proposal</dt>
                    <dd class="mt-1 text-sm font-bold leading-relaxed text-slate-800"><?= $escape($registration['judul'] ?? '-') ?></dd>
                </div>
                <?php if (!empty($registration['topik_judul'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Topik</dt>
                        <dd class="mt-1 text-sm text-slate-700"><?= $escape($registration['topik_judul']) ?></dd>
                    </div>
                <?php endif; ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Dosen Pembimbing</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($registration['pembimbing'] ?? '-') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Draft Proposal (S3)</dt>
                    <dd class="mt-1">
                        <?php if (!empty($registration['draft_proposal_url'])): ?>
                            <a href="<?= htmlspecialchars((string) $registration['draft_proposal_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 text-sm font-semibold text-primary underline underline-offset-2 hover:text-primaryhover">
                                Lihat / Unduh Draft Proposal (PDF)
                            </a>
                        <?php elseif (!empty($registration['draft_tersedia'])): ?>
                            <span class="text-sm text-slate-600">File tersimpan di S3 (tautan sementara tidak tersedia)</span>
                        <?php else: ?>
                            <span class="text-sm text-slate-500">Draft proposal belum diunggah</span>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </section>

        <!-- Status Verifikasi & Penjadwalan -->
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-800">Status Verifikasi & Jadwal</h2>
            </div>
            <dl class="space-y-4">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Bimbingan Sempro (Tahun Ini)</dt>
                    <dd class="mt-1 text-sm font-semibold <?= !empty($registration['bimbingan_cukup']) ? 'text-emerald-700' : 'text-amber-700' ?>">
                        <?= $escape($registration['bimbingan'] ?? '-') ?>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Histori Penolakan</dt>
                    <dd class="mt-1 text-sm text-slate-700">
                        <?php if ((int) ($registration['jumlah_penolakan'] ?? 0) > 0): ?>
                            Total <?= (int) $registration['jumlah_penolakan'] ?>x ditolak (<?= (int) ($registration['jumlah_penolakan_dosen'] ?? 0) ?>x pembimbing, <?= (int) ($registration['jumlah_penolakan_penguji'] ?? 0) ?>x penguji)
                        <?php else: ?>
                            Tidak ada riwayat penolakan
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Persetujuan Dosen Pembimbing</dt>
                    <dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($registration['persetujuan'] ?? '-') ?></dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Jadwal Seminar Proposal</dt>
                    <dd class="mt-1 text-sm text-slate-700">
                        <?php if ($jadwal !== null): ?>
                            <?php
                            $lokasiLabel = trim((string) ($jadwal['gedung'] ?? '') . ' - ' . (string) ($jadwal['ruangan'] ?? ''), ' -');
                            ?>
                            <p class="font-semibold text-primary">
                                <?= $escape(!empty($jadwal['tanggal']) ? date('d M Y', strtotime((string) $jadwal['tanggal'])) : '-') ?>
                                (<?= $escape($jadwal['waktu_mulai'] ?? '-') ?> - <?= $escape($jadwal['waktu_selesai'] ?? '-') ?>)
                            </p>
                            <p class="mt-0.5 text-xs text-slate-500">Lokasi: <?= $escape($lokasiLabel !== '' ? $lokasiLabel : '-') ?></p>
                        <?php else: ?>
                            <span>Belum dijadwalkan</span>
                            <?php if ($status === 'Siap Dijadwalkan'): ?>
                                <div class="mt-2">
                                    <a href="<?= BASE_URL ?>/admin/sempro/penjadwalan" class="inline-flex items-center justify-center rounded-lg bg-primary px-3.5 py-2 text-xs font-semibold text-white shadow-sm hover:bg-primaryhover">
                                        Buka Halaman Penjadwalan
                                    </a>
                                </div>
                            <?php endif; ?>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </section>
    </div>

    <!-- Riwayat Log Sempro -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 border-b border-slate-100 pb-4">
            <h2 class="text-base font-bold text-slate-800">Riwayat Aktivitas Sempro</h2>
        </div>
        <?php if (empty($logs)): ?>
            <p class="text-sm text-slate-500">Belum ada riwayat aktivitas seminar proposal.</p>
        <?php else: ?>
            <ol class="space-y-3">
                <?php foreach ($logs as $log): ?>
                    <li class="flex flex-col gap-1 rounded-xl border border-slate-200 bg-slate-50/50 p-3.5 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-semibold text-slate-800"><?= $escape($log['aktivitas'] ?? '-') ?></p>
                            <?php if (!empty($log['keterangan'])): ?>
                                <p class="mt-1 text-xs text-slate-600"><?= $escape($log['keterangan']) ?></p>
                            <?php endif; ?>
                            <p class="mt-1 text-xs text-slate-400">
                                Status: <?= $escape($log['status_lama'] ?? '-') ?> &rarr; <?= $escape($log['status_baru'] ?? '-') ?>
                                <?php if (!empty($log['actor_email'])): ?>
                                    · Oleh <?= $escape($log['actor_email']) ?>
                                <?php endif; ?>
                            </p>
                        </div>
                        <span class="shrink-0 text-xs text-slate-500"><?= $escape($displayDate($log['created_at'] ?? null)) ?></span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

