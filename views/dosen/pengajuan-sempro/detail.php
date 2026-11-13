<?php
$page = 'pengajuan-sempro';
$title = 'Tinjau Pengajuan Sempro - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/dosen/sempro/pengajuan'), '/');
require_once __DIR__ . '/../../layout/header.php';

$request = is_array($request ?? null) ? $request : [];
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');

$status = (string) ($request['status'] ?? 'Menunggu Tinjauan');
$statusKey = (string) ($request['status_key'] ?? 'menunggu');
$isPending = ($statusKey === 'menunggu');

$statusClass = match ($statusKey) {
    'disetujui', 'terdaftar' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
    'ditolak'                => 'border-red-200 bg-red-50 text-red-800',
    'ulang'                  => 'border-orange-200 bg-orange-50 text-orange-800',
    'menunggu'               => 'border-amber-200 bg-amber-50 text-amber-800',
    default                  => 'border-slate-200 bg-slate-100 text-slate-700',
};

$bimbinganCukup = !empty($request['bimbingan_cukup']);
$pernahDitolak = !empty($request['pernah_ditolak']);
$pernahDitolakPenguji = !empty($request['pernah_ditolak_penguji']);
$draftTersedia = !empty($request['draft_tersedia']);
$draftTerbaru = !empty($request['draft_terbaru']);
$bisaDisetujui = $isPending && $bimbinganCukup && (!$pernahDitolak || $draftTerbaru);

$anggotaKelompok = is_array($request['anggota_kelompok'] ?? null) ? $request['anggota_kelompok'] : [];
$draftUrl = $request['draft_proposal_url'] ?? null;
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <?php if (!empty($success)): ?>
        <div class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="alert">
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

    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"></path></svg>
            Kembali ke Daftar Pengajuan
        </a>
        <span class="inline-flex self-start rounded-full border px-3 py-1.5 text-xs font-semibold <?= $statusClass ?> sm:self-auto">
            <?= $escape($status) ?>
        </span>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800"><?= $escape($request['nama'] ?? null) ?></h1>
        <p class="mt-1 text-sm text-slate-500">
            NIM <?= $escape($request['nim'] ?? null) ?> · Kelas <?= $escape($request['kelas'] ?? null) ?> · Tahun Akademik <?= $escape($request['tahun_akademik'] ?? null) ?>
        </p>

        <?php if (count($anggotaKelompok) > 1): ?>
            <div class="mt-4 border-t border-slate-100 pt-4">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Anggota Kelompok Tugas Akhir</p>
                <div class="mt-2 flex flex-wrap gap-2">
                    <?php foreach ($anggotaKelompok as $anggota): ?>
                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-slate-50 px-3 py-1.5 text-xs text-slate-700">
                            <span class="font-semibold"><?= $escape($anggota['nama']) ?></span>
                            <span class="text-slate-500">(<?= $escape($anggota['nim']) ?>)</span>
                        </span>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-800">Informasi Proposal</h2>
            </div>
            <dl class="space-y-4">
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Proposal</dt>
                    <dd class="mt-1 text-sm font-semibold leading-relaxed text-slate-800"><?= $escape($request['judul'] ?? null) ?></dd>
                </div>
                <?php if (!empty($request['topik_judul'])): ?>
                    <div>
                        <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Topik</dt>
                        <dd class="mt-1 text-sm text-slate-700"><?= $escape($request['topik_judul']) ?></dd>
                    </div>
                <?php endif; ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jumlah Bimbingan Tahun Ini</dt>
                    <dd class="mt-1 text-sm font-semibold <?= $bimbinganCukup ? 'text-emerald-700' : 'text-amber-700' ?>">
                        <?= (int) ($request['jumlah_bimbingan'] ?? 0) ?> / <?= (int) ($request['min_bimbingan'] ?? 3) ?> kali (diterima)
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Histori Seminar</dt>
                    <dd class="mt-1 text-sm font-semibold <?= $pernahDitolak ? 'text-amber-800' : 'text-slate-800' ?>">
                        <?= $escape($request['histori_seminar'] ?? null) ?>
                    </dd>
                </div>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Draft Proposal</dt>
                    <dd class="mt-1">
                        <?php if (!empty($draftUrl)): ?>
                            <a href="<?= htmlspecialchars((string) $draftUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-2 text-sm font-semibold text-primary underline underline-offset-2 hover:text-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">
                                Lihat Draft Proposal (PDF)
                            </a>
                            <?php if ($pernahDitolak && !$draftTerbaru): ?>
                                <p class="mt-1 text-xs font-medium text-amber-800">Draft yang tersedia adalah draft lama. Mahasiswa wajib mengunggah draft terbaru setelah penolakan sebelumnya.</p>
                            <?php endif; ?>
                        <?php elseif ($draftTersedia): ?>
                            <span class="text-sm text-slate-600">Draft tersimpan, namun tautan pratinjau S3 tidak tersedia saat ini.</span>
                        <?php else: ?>
                            <span class="text-sm text-slate-500">Draft proposal belum diunggah mahasiswa.</span>
                        <?php endif; ?>
                    </dd>
                </div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4">
                <h2 class="text-base font-bold text-slate-800">Keputusan Pembimbing</h2>
                <p class="mt-1 text-sm text-slate-500">Persetujuan memberi akses kepada mahasiswa untuk melanjutkan pendaftaran seminar setelah seluruh verifikasi sistem terpenuhi.</p>
            </div>

            <div class="space-y-4">
                <?php if ($isPending): ?>
                    <?php if (!$bimbinganCukup || ($pernahDitolak && !$draftTerbaru)): ?>
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs leading-relaxed text-amber-900" role="status">
                            <?php if (!$bimbinganCukup): ?>
                                <p>Jumlah bimbingan belum memenuhi minimum <?= (int) ($request['min_bimbingan'] ?? 3) ?> kali pada tahun akademik ini.</p>
                            <?php endif; ?>
                            <?php if ($pernahDitolak && !$draftTerbaru): ?>
                                <p class="mt-1">Karena terdapat riwayat penolakan sebelumnya, mahasiswa harus mengunggah draft proposal terbaru sebelum pengajuan disetujui.</p>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="<?= BASE_URL . $baseRoute ?>/<?= urlencode((string) ($request['id'] ?? '')) ?>/setujui" class="space-y-4">
                        <?= Auth::csrfField() ?>

                        <div>
                            <label for="catatan" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">
                                Catatan untuk mahasiswa <span class="font-medium normal-case text-slate-400">(opsional jika menyetujui, wajib jika menolak)</span>
                            </label>
                            <textarea id="catatan" name="catatan" rows="4" placeholder="Tulis catatan atau arahan untuk mahasiswa..." class="mt-2 block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></textarea>
                        </div>

                        <p class="text-xs leading-relaxed text-slate-500">Jika menolak, proses tindak lanjut dilakukan mahasiswa dan pembimbing di luar sistem. Mahasiswa dapat mengajukan ulang setelah persyaratannya siap.</p>

                        <div class="flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                            <button
                                type="submit"
                                formaction="<?= BASE_URL . $baseRoute ?>/<?= urlencode((string) ($request['id'] ?? '')) ?>/setujui"
                                <?= $bisaDisetujui ? '' : 'disabled' ?>
                                class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500"
                            >
                                Setujui Pengajuan
                            </button>
                            <button
                                type="submit"
                                formaction="<?= BASE_URL . $baseRoute ?>/<?= urlencode((string) ($request['id'] ?? '')) ?>/tolak"
                                class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300"
                            >
                                Tolak Pengajuan
                            </button>
                        </div>
                    </form>
                <?php elseif ($statusKey === 'disetujui' || $statusKey === 'terdaftar'): ?>
                    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-relaxed text-emerald-900" role="status">
                        <?php if ($statusKey === 'terdaftar'): ?>
                            Pengajuan telah disetujui dan mahasiswa sudah terdaftar pada tahap seminar proposal.
                        <?php else: ?>
                            Pengajuan ini sudah disetujui. Mahasiswa dapat melanjutkan ke pendaftaran seminar proposal setelah seluruh verifikasi sistem selesai.
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($request['catatan_keputusan'])): ?>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Pembimbing</p>
                            <p class="mt-1"><?= nl2br($escape($request['catatan_keputusan'])) ?></p>
                        </div>
                    <?php endif; ?>
                <?php elseif ($statusKey === 'ditolak'): ?>
                    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm leading-relaxed text-red-900" role="status">
                        Pengajuan ini ditolak pembimbing. Tindak lanjut perbaikan dilakukan mahasiswa dan pembimbing di luar sistem hingga mahasiswa mengirim pengajuan ulang.
                    </div>
                    <?php if (!empty($request['catatan_keputusan'])): ?>
                        <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-700">
                            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Alasan Penolakan</p>
                            <p class="mt-1"><?= nl2br($escape($request['catatan_keputusan'])) ?></p>
                        </div>
                    <?php endif; ?>
                <?php else: ?>
                    <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm leading-relaxed text-amber-900" role="status">
                        Mahasiswa sedang dalam proses pengulangan persyaratan pendaftaran seminar (bimbingan n + 1, unggah draft proposal terbaru, dan pengajuan ulang maju seminar ke pembimbing).
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

