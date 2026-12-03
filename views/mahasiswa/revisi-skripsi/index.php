<?php
$page = 'revisi-skripsi';
$title = 'Revisi Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');

$ta = is_array($tugasAkhir ?? null) ? $tugasAkhir : null;
$revisi = is_array($revisiSkripsi ?? null) ? $revisiSkripsi : null;
$pengujiNotes = is_array($catatanPenguji ?? null) ? $catatanPenguji : [];
$success = $success ?? Auth::pullFlash('success');
$error = $error ?? Auth::pullFlash('error');

$statusTa = (string) ($ta['status_ta'] ?? '');
$eligible = !empty($isEligible) || in_array($statusTa, ['revisi_skripsi', 'lulus'], true);
$isDone = ($revisi !== null && !empty($revisi['is_accepted'])) || $statusTa === 'lulus';
$isRejected = ($revisi !== null && empty($revisi['is_accepted']) && !empty($revisi['catatan_dosen']));
$isWaiting = ($revisi !== null && empty($revisi['is_accepted']) && empty($revisi['catatan_dosen']));

$studentName = trim((string) ($ta['nama_mahasiswa'] ?? ($currentUser['nama_lengkap'] ?? '-')));
$studentNim = trim((string) ($ta['nim'] ?? ($currentUser['nim'] ?? '-')));
$studentProdi = trim((string) ($ta['nama_prodi'] ?? '-'));
$thesisTitle = trim((string) ($ta['judul'] ?? '-'));
$advisorName = trim((string) ($ta['pembimbing_lengkap'] ?? '-'));
$chairExaminerName = trim((string) ($ta['ketua_penguji_lengkap'] ?? '-'));
$academicYear = trim(
    (string) ($ta['tahun_akademik_tahun'] ?? '')
    . (!empty($ta['tahun_akademik_semester']) ? ' / ' . ucfirst((string) $ta['tahun_akademik_semester']) : '')
);

$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    return strtoupper(substr($parts[0] ?? '', 0, 1) . substr($parts[1] ?? '', 0, 1)) ?: 'DS';
};
?>

<main class="mx-auto max-w-5xl space-y-6 font-sans">
    <?php if (!empty($success)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800 shadow-sm" role="status">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/>
            </svg>
            <p><?= $escape($success) ?></p>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 shadow-sm" role="alert">
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd"/>
            </svg>
            <p><?= $escape($error) ?></p>
        </div>
    <?php endif; ?>

    <!-- Breadcrumb & Header Halaman -->
    <div class="space-y-4">
        <a href="<?= BASE_URL ?>/mahasiswa/skripsi/hasil" class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-slate-600 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="m15 18-6-6 6-6"></path>
                <path d="M20 12H9"></path>
            </svg>
            <span>Kembali ke Hasil Sidang Skripsi</span>
        </a>

        <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-primary">Sidang Skripsi</p>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Revisi Sidang Skripsi</h1>
                <p class="mt-1 text-sm text-slate-500">Tinjau catatan dewan penguji, selesaikan perbaikan naskah secara luring, lalu ajukan ringkasan revisi ke Ketua Penguji.</p>
            </div>
            <?php if ($isDone): ?>
                <span class="inline-flex self-start rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-xs font-semibold text-emerald-800 sm:self-center">
                    Revisi Disetujui (Lulus)
                </span>
            <?php elseif ($isRejected): ?>
                <span class="inline-flex self-start rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-xs font-semibold text-red-800 sm:self-center">
                    Perlu Perbaikan
                </span>
            <?php elseif ($isWaiting): ?>
                <span class="inline-flex self-start rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800 sm:self-center">
                    Menunggu Review Ketua Penguji
                </span>
            <?php elseif ($eligible): ?>
                <span class="inline-flex self-start rounded-lg border border-slate-200 bg-slate-100 px-3 py-1.5 text-xs font-semibold text-slate-700 sm:self-center">
                    Tahap Revisi
                </span>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($ta === null): ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <h2 class="text-base font-bold text-slate-800">Data Tugas Akhir Belum Tersedia</h2>
            <p class="mt-1.5 text-sm text-slate-500">Anda belum memiliki data tugas akhir aktif pada sistem.</p>
        </section>
    <?php elseif (!$eligible): ?>
        <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-amber-900 shadow-sm" role="status">
            <h2 class="text-base font-bold">Tahap Revisi Skripsi Belum Terbuka</h2>
            <p class="mt-2 text-sm leading-relaxed">
                Halaman revisi skripsi hanya dapat diakses setelah sidang skripsi dinyatakan selesai dan berstatus <strong>Revisi Skripsi</strong> atau <strong>Lulus</strong>.
            </p>
            <div class="mt-4 flex flex-wrap gap-3">
                <a href="<?= BASE_URL ?>/mahasiswa/skripsi/hasil" class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                    <span>Lihat Hasil Sidang Skripsi</span>
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"></path></svg>
                </a>
            </div>
        </section>
    <?php else: ?>
        <!-- Header Informasi Mahasiswa & Tugas Akhir -->
        <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm space-y-4">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="space-y-1">
                    <h2 class="text-lg font-bold text-slate-800"><?= $escape($studentName) ?></h2>
                    <p class="text-sm font-medium text-slate-500">
                        NIM: <span class="font-semibold text-slate-800"><?= $escape($studentNim) ?></span>
                        · Prodi <?= $escape($studentProdi) ?>
                        <?= $academicYear !== '' ? ' · TA ' . $escape($academicYear) : '' ?>
                    </p>
                </div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-2.5 text-xs">
                    <p class="font-semibold uppercase tracking-wider text-slate-500">Dosen Pembimbing (Penutup Revisi)</p>
                    <p class="mt-0.5 text-sm font-bold text-slate-800"><?= $escape($advisorName !== '' ? $advisorName : '-') ?></p>
                    <p class="mt-1 text-xs text-slate-500">Ketua Penguji: <?= $escape($chairExaminerName !== '' ? $chairExaminerName : '-') ?></p>
                </div>
            </div>

            <div class="rounded-xl border border-slate-100 bg-slate-50/70 p-4">
                <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Judul Skripsi</p>
                <p class="mt-1 text-sm font-medium leading-relaxed text-slate-800"><?= $escape($thesisTitle) ?></p>
            </div>
        </header>

        <!-- Catatan Revisi Dewan Penguji & Pembimbing -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="catatan-revisi-heading">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
                <div>
                    <h2 id="catatan-revisi-heading" class="text-base font-bold text-slate-800">Catatan Revisi Dosen (Penguji &amp; Pembimbing)</h2>
                    <p class="mt-0.5 text-sm text-slate-500">Seluruh arahan perbaikan dari Ketua Penguji, Penguji 2, Penguji 3, dan Dosen Pembimbing.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">
                    <?= count($pengujiNotes) ?> Dosen
                </span>
            </div>

            <div class="p-5 sm:p-6">
                <?php if (empty($pengujiNotes)): ?>
                    <div class="rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center">
                        <p class="text-sm italic text-slate-500">Belum ada catatan revisi dari dewan penguji di database.</p>
                    </div>
                <?php else: ?>
                    <ol class="space-y-3">
                        <?php foreach ($pengujiNotes as $cp): ?>
                            <?php
                            $lecturerName = (string) ($cp['penguji'] ?? ($cp['dosen_nama'] ?? '-'));
                            $lecturerRole = (string) ($cp['peran'] ?? 'Dewan Penguji');
                            $noteDate = (string) ($cp['tanggal'] ?? '');
                            $noteText = (string) ($cp['catatan'] ?? '-');
                            ?>
                            <li class="rounded-xl border border-slate-200 bg-slate-50 p-4 sm:p-5">
                                <div class="flex flex-wrap items-start justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary" aria-hidden="true">
                                            <?= $escape($initials($lecturerName)) ?>
                                        </span>
                                        <div>
                                            <p class="text-sm font-semibold text-slate-800"><?= $escape($lecturerName) ?></p>
                                            <p class="mt-0.5 text-xs text-slate-500"><?= $escape($lecturerRole) ?></p>
                                        </div>
                                    </div>
                                    <?php if ($noteDate !== ''): ?>
                                        <span class="text-xs text-slate-500"><?= $escape($noteDate) ?></span>
                                    <?php endif; ?>
                                </div>
                                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-slate-700"><?= $escape($noteText) ?></p>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            </div>
        </section>

        <!-- Status Pengajuan Revisi Saat Ini (Jika Sudah Pernah Mengajukan) -->
        <?php if ($revisi !== null): ?>
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="status-pengajuan-heading">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div>
                        <h2 id="status-pengajuan-heading" class="text-base font-bold text-slate-800">Status Pengajuan Revisi Anda</h2>
                        <p class="mt-0.5 text-xs text-slate-500">
                            Diajukan pada: <?= $escape($revisi['tanggal_submit'] ?? '-') ?>
                            <?php if (!empty($revisi['deadline_formatted']) && $revisi['deadline_formatted'] !== '-'): ?>
                                · Batas waktu: <span class="font-semibold text-slate-700"><?= $escape($revisi['deadline_formatted']) ?></span>
                            <?php endif; ?>
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-lg border px-3 py-1 text-xs font-semibold <?= $escape($revisi['status_badge'] ?? 'border-slate-200 bg-slate-100 text-slate-700') ?>">
                        <?= $escape($revisi['status_label'] ?? 'Menunggu Review') ?>
                    </span>
                </div>

                <div class="space-y-4 p-5 sm:p-6">
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Ringkasan Perubahan yang Diajukan</p>
                        <p class="mt-1.5 whitespace-pre-line text-sm leading-relaxed text-slate-700"><?= $escape($revisi['catatan'] ?? '-') ?></p>
                    </div>

                    <?php if (!empty($revisi['approvals']) && is_array($revisi['approvals'])): ?>
                        <?php $allExaminersApproved = !empty($revisi['all_examiners_approved']); ?>
                        <div class="rounded-xl border border-slate-200 bg-white p-4 space-y-3">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-600">Progres Persetujuan Revisi</p>
                                <span class="text-xs font-semibold text-slate-500">
                                    Penguji: <?= (int) ($revisi['examiner_approved_count'] ?? 0) ?>/<?= (int) ($revisi['examiner_total_count'] ?? 3) ?> · Pembimbing: <?= !empty($revisi['pembimbing_approved']) ? 'Disetujui' : ($allExaminersApproved ? 'Menunggu' : 'Menunggu 3 Penguji') ?>
                                </span>
                            </div>
                            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
                                <?php foreach ($revisi['approvals'] as $app): ?>
                                    <?php
                                    $appApproved = !empty($app['approved']);
                                    $appRejected = !empty($app['rejected']);
                                    $appIsExaminer = !empty($app['is_examiner']);
                                    if ($appApproved) {
                                        $appStatusText = $appIsExaminer ? 'Disetujui' : 'Disetujui (Lulus)';
                                        $appBadgeClass = 'border-emerald-200 bg-emerald-50 text-emerald-700';
                                    } elseif ($appRejected) {
                                        $appStatusText = 'Ditolak (Perlu Kirim Ulang)';
                                        $appBadgeClass = 'border-red-200 bg-red-50 text-red-700';
                                    } else {
                                        $appStatusText = $appIsExaminer ? 'Menunggu Persetujuan' : ($allExaminersApproved ? 'Menunggu Pembimbing' : 'Menunggu 3 Penguji');
                                        $appBadgeClass = ($appIsExaminer || $allExaminersApproved) ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-slate-200 bg-slate-100 text-slate-500';
                                    }
                                    ?>
                                    <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-slate-50/80 px-3 py-2.5">
                                        <div class="min-w-0">
                                            <p class="text-xs font-bold text-slate-800"><?= $escape($app['peran_label'] ?? '-') ?></p>
                                            <p class="truncate text-xs text-slate-500"><?= $escape($app['nama_lengkap'] ?? '-') ?></p>
                                        </div>
                                        <span class="shrink-0 rounded-md border px-2 py-0.5 text-[11px] font-semibold <?= $appBadgeClass ?>">
                                            <?= $escape($appStatusText) ?>
                                        </span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($revisi['has_rejection']) || !empty($revisi['catatan_dosen'])): ?>
                        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-red-900">
                            <p class="text-xs font-bold uppercase tracking-wider text-red-700">Revisi Ditolak — Wajib Kirim Ulang Catatan Revisi</p>
                            <?php if (!empty($revisi['rejections']) && is_array($revisi['rejections'])): ?>
                                <ul class="mt-2 space-y-1.5 text-sm">
                                    <?php foreach ($revisi['rejections'] as $rj): ?>
                                        <li>
                                            <span class="font-bold"><?= $escape($rj['peran_label'] ?? 'Dosen') ?></span>
                                            (<?= $escape($rj['nama_lengkap'] ?? '-') ?>):
                                            <span class="font-medium"><?= $escape($rj['keterangan'] ?? 'Revisi ditolak.') ?></span>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            <?php else: ?>
                                <p class="mt-1.5 whitespace-pre-line text-sm font-medium leading-relaxed"><?= $escape($revisi['catatan_dosen']) ?></p>
                            <?php endif; ?>
                            <p class="mt-2.5 text-xs text-red-700">
                                Silakan perbaiki kembali naskah Anda lalu klik tombol <strong>Kirim Ulang Catatan Revisi</strong> di bawah ini. Status dosen yang menolak akan kembali menjadi <strong>Menunggu</strong> tanpa memengaruhi status persetujuan dosen lainnya.
                            </p>
                        </div>
                    <?php endif; ?>

                    <?php if ($isDone): ?>
                        <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-emerald-900" role="status">
                            <p class="text-sm font-bold">Selamat! Revisi sidang skripsi Anda telah disetujui.</p>
                            <p class="mt-1 text-xs leading-relaxed text-emerald-800">Status tugas akhir Anda telah resmi dinyatakan <strong>Lulus</strong>.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </section>
        <?php elseif ($isDone): ?>
            <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-5 text-emerald-900 shadow-sm" role="status">
                <p class="text-sm font-bold">Selamat! Tugas Akhir Anda sudah berstatus Lulus.</p>
                <p class="mt-1 text-xs text-emerald-800">Anda dinyatakan Lulus tanpa kewajiban Revisi Skripsi. Seluruh tahapan sidang telah diselesaikan.</p>
            </section>
        <?php endif; ?>

        <!-- Formulir Pengajuan / Update Revisi Skripsi -->
        <?php if (!$isDone && $statusTa === 'revisi_skripsi'): ?>
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="form-revisi-heading">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 id="form-revisi-heading" class="text-base font-bold text-slate-800">
                        <?= $revisi !== null ? 'Perbarui Pengajuan Revisi Skripsi' : 'Formulir Pengajuan Revisi Skripsi' ?>
                    </h2>
                    <p class="mt-1 text-sm text-slate-500">
                        Pemeriksaan dokumen fisik dilakukan secara luring bersama dewan penguji dan pembimbing. Tuliskan ringkasan perubahan yang sudah Anda kerjakan untuk ditinjau.
                    </p>
                </div>

                <form action="<?= BASE_URL ?>/mahasiswa/skripsi/revisi/ajukan" method="POST" class="space-y-5 p-5 sm:p-6">
                    <?= Auth::csrfField() ?>

                    <div>
                        <label for="change-notes" class="mb-1.5 block text-sm font-semibold text-slate-700">
                            Catatan Perubahan (Apa Saja yang Diubah) <span class="text-red-500">*</span>
                        </label>
                        <textarea id="change-notes" name="catatan_perubahan" rows="5" required
                                  placeholder="Jelaskan bagian/bab yang telah diperbaiki sesuai arahan dewan penguji..."
                                  class="block w-full resize-y rounded-lg border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><?= $revisi !== null ? $escape($revisi['catatan'] ?? '') : '' ?></textarea>
                        <p class="mt-1.5 text-xs text-slate-500">Ringkasan ini akan ditinjau oleh Ketua Penguji, Penguji 2, Penguji 3, dan Dosen Pembimbing (status dosen yang sudah menyetujui tidak akan berubah saat dikirim ulang).</p>
                    </div>

                    <div class="flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-slate-500">Pastikan seluruh revisi dari dewan penguji sudah diselesaikan sebelum mengajukan.</p>
                        <button type="submit"
                                class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 disabled:cursor-not-allowed disabled:opacity-50">
                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                            <span><?= $revisi !== null ? 'Kirim Ulang Catatan Revisi' : 'Ajukan Revisi Skripsi' ?></span>
                        </button>
                    </div>
                </form>
            </section>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
