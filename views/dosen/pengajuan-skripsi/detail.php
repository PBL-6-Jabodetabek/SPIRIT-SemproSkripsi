<?php
$page = 'pengajuan-skripsi';
$request = is_array($request ?? null) ? $request : [];
$id = (string) ($request['id'] ?? '');
$baseRoute = rtrim((string) ($baseRoute ?? '/dosen/skripsi/pengajuan'), '/');
$title = 'Detail Pengajuan Sidang Skripsi - ' . htmlspecialchars((string) ($request['nama'] ?? '-'), ENT_QUOTES, 'UTF-8');
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$formatDate = static function (?string $date): string {
    if ($date === null || trim($date) === '') {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y, H:i', $ts) . ' WIB' : '-';
};

$statusLabel = (string) ($request['status_label'] ?? 'Belum Mengajukan');
$statusBadge = (string) ($request['status_badge_class'] ?? 'border-slate-200 bg-slate-50 text-slate-700');
$canApprove = !empty($request['can_approve']);
$canReject = !empty($request['can_reject']);
$bimbinganList = is_array($request['bimbingan_list'] ?? null) ? $request['bimbingan_list'] : [];
$bimbinganCount = (int) ($request['bimbingan_count'] ?? 0);
$minBimbingan = (int) ($request['min_bimbingan'] ?? 10);
$bimbinganCukup = !empty($request['bimbingan_cukup']);

$certList = is_array($request['sertifikat_list'] ?? null) ? $request['sertifikat_list'] : [];
$certSummary = is_array($request['sertifikat_summary'] ?? null) ? $request['sertifikat_summary'] : [
    'total'          => count($certList),
    'has_minimum'    => count($certList) >= 1,
    'valid_count'    => 0,
    'rejected_count' => 0,
    'pending_count'  => count($certList),
    'status_label'   => 'Menunggu Validasi Admin',
];

$logs = is_array($request['logs'] ?? null) ? $request['logs'] : [];
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <!-- Navigasi Kembali -->
    <header class="flex flex-col gap-4 pb-2 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Kembali ke Daftar Pengajuan</span>
        </a>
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

    <!-- Identitas Mahasiswa -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mahasiswa Bimbingan</p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800"><?= $escape($request['nama'] ?? '-') ?></h1>
                <p class="mt-1 text-sm text-slate-500">
                    NIM <?= $escape($request['nim'] ?? '-') ?> · <?= $escape($request['nama_prodi'] ?? '-') ?>
                    · No Telp: <?= $escape($request['no_telp'] ?? '-') ?>
                </p>
            </div>
            <span class="inline-flex shrink-0 self-start rounded-full border px-3 py-1.5 text-xs font-semibold <?= $statusBadge ?>">
                <?= $escape($statusLabel) ?>
            </span>
        </div>
    </section>

    <!-- Topik & Judul Skripsi -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 border-b border-slate-100 pb-3">
            <h2 class="text-base font-bold text-slate-800">Judul & Abstrak Skripsi</h2>
        </div>
        <dl class="space-y-4">
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Judul Skripsi</dt>
                <dd class="mt-1 text-base font-bold leading-relaxed text-slate-800"><?= $escape($request['judul'] ?? '-') ?></dd>
            </div>
            <?php if (!empty($request['sub_judul'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Sub Judul</dt>
                    <dd class="mt-1 text-sm text-slate-700"><?= $escape($request['sub_judul']) ?></dd>
                </div>
            <?php endif; ?>
            <?php if (!empty($request['abstrak'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-400">Abstrak</dt>
                    <dd class="mt-1 text-sm leading-relaxed text-slate-600 bg-slate-50 p-4 rounded-xl border border-slate-100 whitespace-pre-line"><?= $escape($request['abstrak']) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
    </section>

    <!-- Pengecekan Sertifikat Mahasiswa -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-bold text-slate-800">Pengecekan Sertifikat Mahasiswa</h2>
                <p class="text-xs text-slate-500">Persyaratan minimum 1 sertifikat akademik/kompetensi yang diunggah mahasiswa.</p>
            </div>
            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold <?= $certSummary['has_minimum'] ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-red-200 bg-red-50 text-red-700' ?>">
                <?= $certSummary['has_minimum'] ? 'Persyaratan Jumlah Terpenuhi (' . count($certList) . ' berkas)' : 'Belum Ada Sertifikat' ?>
            </span>
        </div>

        <?php if (!empty($certList)): ?>
            <div class="space-y-3">
                <?php foreach ($certList as $cert): ?>
                    <?php
                    $cStatus = $cert['status'] ?? 'menunggu';
                    $cBadge = match ($cStatus) {
                        'valid'       => 'border-emerald-200 bg-emerald-50 text-emerald-700',
                        'tidak_valid' => 'border-red-200 bg-red-50 text-red-700',
                        default       => 'border-amber-200 bg-amber-50 text-amber-800',
                    };
                    $cLabel = match ($cStatus) {
                        'valid'       => 'Valid (Diterima Admin)',
                        'tidak_valid' => 'Tidak Valid (Ditolak Admin)',
                        default       => 'Menunggu Validasi Admin',
                    };
                    ?>
                    <div class="flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50/50 p-4 sm:flex-row sm:items-center sm:justify-between">
                        <div class="min-w-0 flex-1">
                            <p class="font-bold text-sm text-slate-800 truncate" title="<?= $escape($cert['name'] ?? 'Sertifikat') ?>">
                                <?= $escape($cert['name'] ?? 'Sertifikat') ?>
                            </p>
                            <p class="text-xs text-slate-400 mt-0.5">
                                Diunggah: <?= $formatDate($cert['uploaded_at'] ?? null) ?>
                            </p>
                            <?php if (!empty($cert['catatan'])): ?>
                                <p class="mt-1 text-xs text-red-600 bg-red-50 p-2 rounded-lg border border-red-100">
                                    Catatan Admin: <?= $escape($cert['catatan']) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                        <div class="flex items-center gap-2 self-start sm:self-center">
                            <span class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $cBadge ?>">
                                <?= $cLabel ?>
                            </span>
                            <?php if (!empty($cert['url'])): ?>
                                <a href="<?= $escape($cert['url']) ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-primary shadow-2xs hover:bg-slate-50">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                    Buka File
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <p class="text-sm text-slate-400 py-3 text-center">Mahasiswa belum mengunggah sertifikat apa pun.</p>
        <?php endif; ?>
    </section>

    <!-- Riwayat Bimbingan Skripsi -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between border-b border-slate-100 pb-3">
            <div>
                <h2 class="text-base font-bold text-slate-800">Riwayat Bimbingan Skripsi</h2>
                <p class="text-xs text-slate-500">Total bimbingan yang telah diterima: <span class="font-bold text-slate-800"><?= $bimbinganCount ?> / <?= $minBimbingan ?> kali</span></p>
            </div>
            <span class="inline-flex rounded-full border px-2.5 py-1 text-xs font-semibold <?= $bimbinganCukup ? 'border-emerald-200 bg-emerald-50 text-emerald-700' : 'border-amber-200 bg-amber-50 text-amber-700' ?>">
                <?= $bimbinganCukup ? 'Syarat Bimbingan Terpenuhi' : 'Belum Memenuhi Syarat Minimum' ?>
            </span>
        </div>

        <?php if (!empty($bimbinganList)): ?>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-slate-600">
                    <thead class="border-b border-slate-200 bg-slate-50 font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-4 py-3">Sesi</th>
                            <th scope="col" class="px-4 py-3">Tanggal</th>
                            <th scope="col" class="px-4 py-3">Tujuan Bimbingan</th>
                            <th scope="col" class="px-4 py-3">Hasil Bimbingan</th>
                            <th scope="col" class="px-4 py-3">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <?php foreach ($bimbinganList as $bim): ?>
                            <?php
                            $isAcc = ($bim['status'] ?? '') === 'diterima';
                            $bimBadge = $isAcc ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-amber-50 text-amber-700 border-amber-200';
                            ?>
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-4 py-3 font-bold text-slate-800">#<?= (int) ($bim['tahapan'] ?? 1) ?></td>
                                <td class="px-4 py-3"><?= $formatDate($bim['tanggal_bimbingan'] ?? $bim['tanggal'] ?? null) ?></td>
                                <td class="px-4 py-3 font-medium text-slate-800"><?= $escape($bim['tujuan'] ?? $bim['bab'] ?? '-') ?></td>
                                <td class="px-4 py-3 max-w-xs">
                                    <span class="block truncate" title="<?= $escape($bim['hasil'] ?? '-') ?>"><?= $escape($bim['hasil'] ?? '-') ?></span>
                                    <?php if (trim((string) ($bim['hasil'] ?? '')) !== '' && ($bim['hasil'] ?? '-') !== '-'): ?>
                                        <button type="button" class="js-lihat-hasil mt-1 text-xs font-semibold text-primary hover:underline" data-hasil="<?= $escape($bim['hasil']) ?>">Lihat Detail</button>
                                    <?php endif; ?>
                                </td>
                                <td class="px-4 py-3">
                                    <span class="inline-flex rounded-md border px-2 py-0.5 text-xs font-semibold <?= $bimBadge ?>">
                                        <?= ucfirst((string) ($bim['status'] ?? '-')) ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p class="text-sm text-slate-400 py-3 text-center">Belum ada riwayat bimbingan skripsi tercatat.</p>
        <?php endif; ?>
    </section>

    <!-- Keputusan Dosen Pembimbing -->
    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="mb-4 border-b border-slate-100 pb-3">
            <h2 class="text-base font-bold text-slate-800">Keputusan Dosen Pembimbing</h2>
            <p class="text-xs text-slate-500">Tentukan persetujuan bagi mahasiswa untuk maju ke sidang skripsi.</p>
        </div>

        <?php if ($canApprove || $canReject): ?>
            <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                <!-- Form Setujui -->
                <div class="rounded-xl border border-emerald-200 bg-emerald-50/40 p-5">
                    <h3 class="text-sm font-bold text-emerald-900">Setujui Pengajuan Sidang Skripsi</h3>
                    <p class="mt-1 text-xs text-emerald-700">Mahasiswa telah memenuhi bimbingan dan sertifikat. Mahasiswa akan diizinkan untuk mendaftar sidang skripsi.</p>
                    <form action="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/setujui" method="POST" class="mt-4 space-y-3">
                        <?= Auth::csrfField() ?>
                        <div>
                            <label for="catatan-approve" class="block text-xs font-semibold text-slate-700 mb-1">Catatan Persetujuan (Opsional)</label>
                            <input id="catatan-approve" name="catatan" type="text" placeholder="Catatan pesan untuk mahasiswa..." class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 shadow-sm focus:border-emerald-500 focus:outline-none focus:ring-2 focus:ring-emerald-200">
                        </div>
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            Setujui Pengajuan Sidang
                        </button>
                    </form>
                </div>

                <!-- Form Tolak -->
                <div class="rounded-xl border border-red-200 bg-red-50/40 p-5">
                    <h3 class="text-sm font-bold text-red-900">Tolak Pengajuan Sidang Skripsi</h3>
                    <p class="mt-1 text-xs text-red-700">Pengajuan akan ditolak dan mahasiswa harus berkonsultasi kembali pada bimbingan sebelum mengajukan ulang.</p>
                    <form action="<?= BASE_URL . $baseRoute ?>/<?= urlencode($id) ?>/tolak" method="POST" class="mt-4 space-y-3">
                        <?= Auth::csrfField() ?>
                        <div>
                            <label for="catatan-reject" class="block text-xs font-semibold text-slate-700 mb-1">Alasan Penolakan <span class="text-red-500">*</span></label>
                            <input id="catatan-reject" name="catatan" type="text" required placeholder="Tuliskan alasan / hal yang harus diperbaiki..." class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs text-slate-800 shadow-sm focus:border-red-500 focus:outline-none focus:ring-2 focus:ring-red-200">
                        </div>
                        <button type="submit" class="w-full inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            Tolak Pengajuan
                        </button>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status Persetujuan Pembimbing</p>
                <p class="mt-1 text-sm font-bold text-slate-800"><?= $escape($statusLabel) ?></p>
                <p class="mt-1 text-xs text-slate-500">Pengajuan ini saat ini tidak membutuhkan keputusan lebih lanjut.</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- Log Aktivitas Skripsi -->
    <?php if (!empty($logs)): ?>
        <?php
        // Helper: format status slug → label yang readable
        $formatStatus = static function (string $slug): string {
            $map = [
                'pengajuan_judul'    => 'Pengajuan Judul',
                'bimbingan_skripsi'  => 'Bimbingan Skripsi',
                'sidang_skripsi'     => 'Sidang Skripsi',
                'revisi_skripsi'     => 'Revisi Skripsi',
                'lulus'              => 'Lulus',
                'tidak_lulus'        => 'Tidak Lulus',
            ];
            return $map[$slug] ?? ucwords(str_replace('_', ' ', $slug));
        };
        // Helper: render keterangan — JSON → human-readable rows, plain string → teks biasa
        $renderKeterangan = static function (string $raw) use ($escape): string {
            $decoded = json_decode($raw, true);
            if (!is_array($decoded)) {
                return '<p class="mt-1 text-slate-600">' . $escape($raw) . '</p>';
            }
            // Hanya tampilkan key yang relevan dan skip key yang sangat panjang/teknikal
            $skip = [
                'id', 'tugas_akhir_id', 'user_id', 'created_at', 'updated_at', 'deleted_at',
                'event', 'jadwal_id', 'jadwal_ids', 'started_by_dosen_id', 'closed_by_dosen_id',
                'started_at', 'closed_at', 'assessor_count', 'total_sum_4_assessors', 'assessors', 'revisions'
            ];
            $labelMap = [
                'event'            => 'Event',
                'session'          => 'Sesi',
                'jadwal_id'        => 'ID Jadwal',
                'started_by_dosen_id' => 'Dimulai oleh Dosen',
                'started_at'       => 'Waktu Mulai',
                'closed_at'        => 'Waktu Tutup',
                'closed_by'        => 'Ditutup oleh',
                'total_score'      => 'Total Nilai',
                'min_score'        => 'Nilai Minimum',
                'bimbingan_sebelum' => 'Jml Bimbingan',
                'min_bimbingan_baru' => 'Min. Bimbingan Baru',
                'catatan_lewat'    => 'Catatan',
                'scores'           => 'Detail Nilai',
                'nama'             => 'Nama',
                'skor'             => 'Skor',
                'status'           => 'Status',
            ];
            $rows = [];
            foreach ($decoded as $k => $v) {
                if (in_array($k, $skip, true)) {
                    continue;
                }
                $label = $labelMap[$k] ?? ucwords(str_replace('_', ' ', $k));
                if (is_array($v)) {
                    // Render nested array sebagai list ringkas
                    $items = [];
                    foreach ($v as $item) {
                        if (is_array($item)) {
                            $nama = $item['nama'] ?? ($item['name'] ?? null);
                            $skor = $item['skor'] ?? ($item['score'] ?? null);
                            if ($nama !== null && $skor !== null) {
                                $items[] = $escape((string) $nama) . ': ' . $escape((string) $skor);
                            }
                        } else {
                            $items[] = $escape((string) $item);
                        }
                    }
                    if (!empty($items)) {
                        $rows[] = '<span class="font-medium text-slate-700">' . $escape($label) . ':</span> ' . implode(', ', $items);
                    }
                } elseif (is_bool($v)) {
                    $rows[] = '<span class="font-medium text-slate-700">' . $escape($label) . ':</span> ' . ($v ? 'Ya' : 'Tidak');
                } elseif ($v !== null && $v !== '') {
                    $rows[] = '<span class="font-medium text-slate-700">' . $escape($label) . ':</span> ' . $escape((string) $v);
                }
            }
            if (empty($rows)) {
                return '';
            }
            return '<ul class="mt-1.5 space-y-0.5 text-slate-600">'
                . implode('', array_map(fn($r) => '<li>' . $r . '</li>', $rows))
                . '</ul>';
        };
        ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-4 border-b border-slate-100 pb-3">
                <h2 class="text-base font-bold text-slate-800">Riwayat Log Skripsi</h2>
                <p class="text-xs text-slate-500">Rekam jejak perubahan status dan aktivitas proses skripsi.</p>
            </div>
            <ol class="relative border-l-2 border-slate-100 pl-5 space-y-5">
                <?php foreach ($logs as $log): ?>
                    <?php
                    $logAktivitas = (string) ($log['aktivitas'] ?? '-');
                    $logKet       = (string) ($log['keterangan'] ?? '');
                    $logStatusL   = (string) ($log['status_lama'] ?? '');
                    $logStatusB   = (string) ($log['status_baru'] ?? '');
                    $logUser      = (string) ($log['user_name'] ?? '');
                    $logRole      = (string) ($log['user_role'] ?? '');
                    $logDate      = $formatDate($log['created_at'] ?? null);

                    // Dot color berdasarkan jenis aktivitas
                    $dotClass = 'bg-slate-400';
                    $aLower = strtolower($logAktivitas);
                    if (str_contains($aLower, 'disetujui') || str_contains($aLower, 'lulus') || str_contains($aLower, 'diterima')) {
                        $dotClass = 'bg-emerald-500';
                    } elseif (str_contains($aLower, 'ditolak') || str_contains($aLower, 'tidak lulus') || str_contains($aLower, 'tidak diterima')) {
                        $dotClass = 'bg-red-500';
                    } elseif (str_contains($aLower, 'revisi')) {
                        $dotClass = 'bg-amber-500';
                    } elseif (str_contains($aLower, 'mulai') || str_contains($aLower, 'dimulai') || str_contains($aLower, 'sidang')) {
                        $dotClass = 'bg-primary';
                    }
                    ?>
                    <li class="relative text-xs">
                        <!-- Dot -->
                        <span class="absolute -left-6 top-1 flex h-3.5 w-3.5 items-center justify-center">
                            <span class="h-2.5 w-2.5 rounded-full <?= $dotClass ?> ring-2 ring-white"></span>
                        </span>

                        <!-- Header log entry -->
                        <div class="flex flex-wrap items-baseline justify-between gap-x-2 gap-y-0.5">
                            <span class="font-bold text-slate-800"><?= $escape($logAktivitas) ?></span>
                            <span class="shrink-0 text-slate-400"><?= $logDate ?></span>
                        </div>

                        <!-- Pelaku -->
                        <?php if ($logUser !== ''): ?>
                            <p class="mt-0.5 text-slate-400">
                                oleh <span class="font-medium text-slate-600"><?= $escape($logUser) ?></span>
                                <?php if ($logRole !== ''): ?>
                                    <span class="text-slate-300">(<?= $escape(ucfirst($logRole)) ?>)</span>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>

                        <!-- Perubahan status -->
                        <?php if ($logStatusL !== '' || $logStatusB !== ''): ?>
                            <p class="mt-1 inline-flex items-center gap-1 rounded-full bg-slate-100 px-2.5 py-0.5 text-slate-600">
                                <?php if ($logStatusL !== ''): ?>
                                    <span class="font-medium"><?= $escape($formatStatus($logStatusL)) ?></span>
                                    <svg class="h-3 w-3 shrink-0 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>
                                <?php endif; ?>
                                <?php if ($logStatusB !== ''): ?>
                                    <span class="font-semibold text-slate-800"><?= $escape($formatStatus($logStatusB)) ?></span>
                                <?php endif; ?>
                            </p>
                        <?php endif; ?>

                        <!-- Keterangan (JSON atau plain) -->
                        <?php if ($logKet !== ''): ?>
                            <div class="mt-1.5 rounded-lg bg-slate-50 px-3 py-2 text-slate-600 border border-slate-100">
                                <?= $renderKeterangan($logKet) ?>
                            </div>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ol>
        </section>
    <?php endif; ?>
</div>

<!-- Modal Detail Hasil Bimbingan -->
<div id="modalHasil" class="fixed inset-0 z-50 hidden items-center justify-center bg-slate-900/50 p-4" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="modalHasilJudul">
    <div class="w-full max-w-lg rounded-2xl bg-white shadow-xl">
        <header class="flex items-center justify-between border-b border-slate-200 px-5 py-4">
            <h3 id="modalHasilJudul" class="text-sm font-bold text-slate-800">Detail Hasil Bimbingan</h3>
            <button id="modalHasilTutup" type="button" class="rounded-lg p-1.5 text-slate-500 hover:bg-slate-100" aria-label="Tutup">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </header>
        <div class="p-5">
            <p id="modalHasilText" class="text-sm leading-relaxed text-slate-700 whitespace-pre-wrap break-words"></p>
        </div>
    </div>
</div>

<script>
(() => {
    const modal = document.getElementById('modalHasil');
    const tutup = document.getElementById('modalHasilTutup');
    const textNode = document.getElementById('modalHasilText');
    let prev = null;

    const buka = (text) => {
        textNode.textContent = text || '-';
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        modal.setAttribute('aria-hidden', 'false');
        document.body.classList.add('overflow-hidden');
        tutup.focus();
    };

    const tutupModal = () => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        modal.setAttribute('aria-hidden', 'true');
        document.body.classList.remove('overflow-hidden');
        if (prev) prev.focus();
    };

    document.querySelectorAll('.js-lihat-hasil').forEach((btn) => {
        btn.addEventListener('click', () => {
            prev = btn;
            buka(btn.dataset.hasil || '');
        });
    });

    tutup.addEventListener('click', tutupModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) tutupModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.classList.contains('hidden')) tutupModal();
    });
})();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
