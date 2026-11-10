<?php
$page = 'sempro';
$title = 'Pendaftaran Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

// Mockup UI: seluruh status dan data anggota belum terhubung ke backend.
$statusBimbinganCukup = true;
$pernahDitolakPenguji = true;
$draftTersedia = false;
$statusPersetujuanDosen = 'belum_diajukan'; // belum_diajukan | menunggu | disetujui | ditolak
$semuaAnggotaTerverifikasi = false;
$anggotaKelompok = [
    ['nama' => 'Alya Putri', 'nim' => '2507411000', 'terverifikasi' => true],
    ['nama' => 'Bima Pratama', 'nim' => '2507411999', 'terverifikasi' => false],
];
$anggotaSiap = count(array_filter($anggotaKelompok, static fn ($anggota) => $anggota['terverifikasi']));
$bolehPilihAnggota = $semuaAnggotaTerverifikasi;
$bolehAjukanKeDosen = $statusBimbinganCukup && $draftTersedia && $statusPersetujuanDosen === 'belum_diajukan';
$bolehDaftarSeminar = $statusBimbinganCukup && $draftTersedia && $statusPersetujuanDosen === 'disetujui' && $semuaAnggotaTerverifikasi;
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Header dan topik proposal -->
    <header class="space-y-4">
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Pendaftaran Seminar Proposal</h1>
            <p class="mt-1 text-sm text-slate-500">Selesaikan verifikasi dan persetujuan pembimbing sebelum mendaftarkan jadwal seminar.</p>
        </div>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="topik-title">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <p id="topik-title" class="text-xs font-semibold uppercase tracking-wider text-slate-500">Topik / Judul Proposal</p>
                    <h2 class="mt-2 text-base font-bold leading-relaxed text-slate-800 sm:text-lg">Sistem Informasi Monitoring dan Evaluasi Kinerja Akademik Mahasiswa</h2>
                    <p class="mt-2 text-sm text-slate-500">Topik: Sistem Informasi Akademik · Tahun Akademik 2025/2026</p>
                </div>
                <span class="inline-flex shrink-0 items-center gap-2 self-start rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800">
                    <span class="h-2 w-2 rounded-full bg-amber-500" aria-hidden="true"></span>
                    <?= $pernahDitolakPenguji ? 'Pengajuan ulang diperlukan' : 'Persiapan pendaftaran' ?>
                </span>
            </div>
        </section>
    </header>

    <!-- Layout utama: status alur dan panel aksi -->
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:col-span-2" aria-labelledby="checklist-title">
            <div class="border-b border-slate-100 pb-4">
                <h2 id="checklist-title" class="text-base font-bold text-slate-800">Alur & Verifikasi Persyaratan</h2>
                <p class="mt-1 text-sm text-slate-500">Sistem memeriksa syarat berdasarkan tahun akademik yang sama.</p>
            </div>

            <ol class="space-y-3">
                <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-emerald-50 text-sm font-bold text-emerald-700" aria-hidden="true">1</span>
                    <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-slate-800">Pemeriksaan bimbingan dan histori seminar</p><p class="mt-1 text-xs text-emerald-700"><?= $statusBimbinganCukup ? 'Bimbingan minimum 3 kali terpenuhi untuk tahun akademik ini.' : 'Jumlah bimbingan belum mencapai minimum 3 kali.' ?></p>
                    <?php if ($pernahDitolakPenguji): ?><p class="mt-2 text-xs font-medium text-amber-800">Ada hasil seminar sebelumnya yang ditolak penguji. Proses harus diulang dengan bimbingan tambahan, draft terbaru, dan pengajuan ulang ke pembimbing.</p><?php endif; ?></div>
                </li>
                <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= $draftTersedia ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?> text-sm font-bold" aria-hidden="true">2</span>
                    <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-slate-800">Unggah draft proposal</p><p class="mt-1 text-xs <?= $draftTersedia ? 'text-emerald-700' : 'text-slate-500' ?>"><?= $draftTersedia ? 'Draft proposal sudah diunggah.' : 'Draft proposal terbaru belum diunggah.' ?></p></div>
                </li>
                <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= $statusPersetujuanDosen === 'disetujui' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?> text-sm font-bold" aria-hidden="true">3</span>
                    <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-slate-800">Persetujuan dosen pembimbing</p><p class="mt-1 text-xs text-slate-500">
                        <?php if ($statusPersetujuanDosen === 'menunggu'): ?>Menunggu keputusan dosen pembimbing. Notifikasi pengajuan sudah dikirim.<?php elseif ($statusPersetujuanDosen === 'disetujui'): ?>Pengajuan maju seminar disetujui pembimbing.<?php elseif ($statusPersetujuanDosen === 'ditolak'): ?>Pengajuan ditolak. Diskusikan tindak lanjut dengan pembimbing di luar sistem, lalu ajukan kembali setelah siap.<?php else: ?>Ajukan permohonan maju seminar agar pembimbing menerima notifikasi.<?php endif; ?>
                    </p></div>
                </li>
                <li class="flex items-start gap-3 rounded-xl border border-slate-200 p-4">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full <?= $bolehDaftarSeminar ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-500' ?> text-sm font-bold" aria-hidden="true">4</span>
                    <div class="min-w-0 flex-1"><p class="text-sm font-semibold text-slate-800">Pendaftaran jadwal seminar</p><p class="mt-1 text-xs text-slate-500"><?= $bolehDaftarSeminar ? 'Persyaratan dan verifikasi selesai. Pendaftaran jadwal dapat dilakukan.' : 'Terbuka setelah syarat dan persetujuan pembimbing diverifikasi sistem.' ?></p></div>
                </li>
            </ol>

            <div class="space-y-3 border-t border-slate-100 pt-5">
                <label for="draft-proposal" class="inline-flex cursor-pointer items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:border-slate-400 hover:bg-slate-50 focus-within:outline-none focus-within:ring-2 focus-within:ring-primary/30">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                    Upload Draft Proposal
                    <input id="draft-proposal" type="file" accept=".pdf" class="sr-only" aria-label="Pilih file draft proposal PDF">
                </label>
                <p class="text-xs text-slate-500">Gunakan draft terbaru dalam format PDF. Mockup ini belum menyimpan file.</p>
            </div>

            <div class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900" role="note">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-8-4a1 1 0 100 2 1 1 0 000-2zm-1 4a1 1 0 000 2h.5v2a1 1 0 002 0v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                <p>Jika hasil seminar ditolak penguji, ulangi proses dari pemenuhan bimbingan tambahan, unggah draft terbaru, dan minta persetujuan pembimbing kembali.</p>
            </div>
        </section>

        <aside class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="aksi-title">
            <div class="border-b border-slate-100 pb-4">
                <h2 id="aksi-title" class="text-base font-bold text-slate-800">Pengajuan & Peserta</h2>
                <p class="mt-1 text-sm text-slate-500">Satu anggota kelompok mengajukan untuk satu sesi bersama.</p>
            </div>

            <div class="space-y-3">
                <div class="flex items-center justify-between gap-3 text-sm">
                    <span class="text-slate-500">Status proses</span>
                    <span class="font-bold text-slate-800"><?= $statusPersetujuanDosen === 'disetujui' ? 'Siap daftar' : 'Tahap persiapan' ?></span>
                </div>
                <div class="h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-label="Progres alur pendaftaran" aria-valuemin="0" aria-valuemax="4" aria-valuenow="<?= $bolehDaftarSeminar ? 4 : ($draftTersedia ? 2 : 1) ?>">
                    <div class="h-full rounded-full bg-primary transition-all <?= $bolehDaftarSeminar ? 'w-full' : ($draftTersedia ? 'w-1/2' : 'w-1/4') ?>"></div>
                </div>
            </div>

            <fieldset class="space-y-3">
                <legend class="text-sm font-semibold text-slate-800">Anggota kelompok yang maju</legend>
                <p class="text-xs leading-relaxed text-slate-500">Centang peserta untuk sesi ini. Pilihan dibuka setelah seluruh komponen tiap anggota diverifikasi sistem.</p>
                <?php foreach ($anggotaKelompok as $index => $anggota): ?>
                    <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-3 <?= $bolehPilihAnggota ? 'cursor-pointer hover:bg-slate-50' : 'cursor-not-allowed bg-slate-50' ?> focus-within:ring-2 focus-within:ring-primary/30">
                        <input type="checkbox" name="anggota_kelompok[]" value="<?= htmlspecialchars($anggota['nim']) ?>" <?= $anggota['terverifikasi'] ? 'checked' : '' ?> <?= $bolehPilihAnggota ? '' : 'disabled' ?> class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary focus:ring-2 focus:ring-primary/30 disabled:cursor-not-allowed">
                        <span class="min-w-0 flex-1"><span class="block text-sm font-semibold text-slate-800"><?= htmlspecialchars($anggota['nama']) ?></span><span class="mt-1 block text-xs text-slate-500"><?= htmlspecialchars($anggota['nim']) ?></span></span>
                        <span class="shrink-0 text-xs font-semibold <?= $anggota['terverifikasi'] ? 'text-emerald-700' : 'text-amber-700' ?>"><?= $anggota['terverifikasi'] ? 'Terverifikasi' : 'Menunggu verifikasi' ?></span>
                    </label>
                <?php endforeach; ?>
                <?php if (!$bolehPilihAnggota): ?><p class="text-xs font-medium text-amber-800" role="status">Checklist peserta terkunci sampai semua anggota kelompok lolos verifikasi.</p><?php endif; ?>
                <p class="text-xs text-slate-500">Peserta terverifikasi: <?= $anggotaSiap ?>/<?= count($anggotaKelompok) ?> anggota</p>
            </fieldset>

            <?php if ($statusPersetujuanDosen === 'belum_diajukan' || $statusPersetujuanDosen === 'ditolak'): ?>
                <button type="button" <?= $bolehAjukanKeDosen ? '' : 'disabled' ?> class="inline-flex w-full items-center justify-center gap-2 rounded-lg px-4 py-3 text-sm font-semibold shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary/40 <?= $bolehAjukanKeDosen ? 'bg-primary text-white hover:bg-primaryhover' : 'cursor-not-allowed bg-slate-200 text-slate-500' ?>">Ajukan Maju Seminar ke Dosen Pembimbing</button>
            <?php elseif ($statusPersetujuanDosen === 'menunggu'): ?>
                <button type="button" disabled class="inline-flex w-full cursor-not-allowed items-center justify-center rounded-lg bg-slate-200 px-4 py-3 text-sm font-semibold text-slate-500">Menunggu Persetujuan Pembimbing</button>
            <?php endif; ?>

            <?php if (!$bolehAjukanKeDosen && $statusPersetujuanDosen !== 'menunggu' && $statusPersetujuanDosen !== 'disetujui'): ?>
                <p class="flex items-start gap-2 text-xs font-medium text-amber-800" role="status">
                    <svg class="mt-0.5 h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.72-1.36 3.486 0l6.518 11.59C19.02 16.04 18.045 18 16.518 18H3.482c-1.527 0-2.502-1.96-1.743-3.311l6.518-11.59zM11 14a1 1 0 11-2 0 1 1 0 012 0zm-1-2a1 1 0 01-1-1V8a1 1 0 112 0v3a1 1 0 01-1 1z" clip-rule="evenodd"/></svg>
                    <span>Pastikan bimbingan minimum terpenuhi dan draft terbaru sudah diunggah sebelum mengirim permohonan kepada pembimbing.</span>
                </p>
            <?php endif; ?>

            <?php if ($statusPersetujuanDosen === 'disetujui'): ?>
                <button type="button" <?= $bolehDaftarSeminar ? '' : 'disabled' ?> class="inline-flex w-full items-center justify-center rounded-lg px-4 py-3 text-sm font-semibold shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary/40 <?= $bolehDaftarSeminar ? 'bg-primary text-white hover:bg-primaryhover' : 'cursor-not-allowed bg-slate-200 text-slate-500' ?>">Daftar Jadwal Seminar</button>
            <?php endif; ?>

            <p class="border-t border-slate-100 pt-4 text-xs leading-relaxed text-slate-500">Mahasiswa cukup mengirim satu pengajuan untuk kelompok. Anggota yang tidak maju pada sesi ini tidak perlu dipilih.</p>
        </aside>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
