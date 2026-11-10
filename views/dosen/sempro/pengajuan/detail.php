<?php
$page = 'pengajuan-sempro';
$title = 'Tinjau Pengajuan Sempro - SPIRIT Academic';
require_once __DIR__ . '/../../../layout/header.php';
$request = $request ?? [];
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
$status = (string) ($request['status'] ?? 'Menunggu Tinjauan');
$isPending = $status === 'Menunggu Tinjauan';
$statusClass = $isPending ? 'border-amber-200 bg-amber-50 text-amber-800' : 'border-emerald-200 bg-emerald-50 text-emerald-800';
?>

<div class="mx-auto max-w-5xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL ?>/dosen/sempro/pengajuan" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M19 12H5m7 7-7-7 7-7"></path></svg>Kembali ke Daftar Pengajuan
        </a>
        <span class="inline-flex self-start rounded-full border px-3 py-1.5 text-xs font-semibold <?= $statusClass ?> sm:self-auto"><?= $escape($status) ?></span>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm md:p-8">
        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800"><?= $escape($request['nama'] ?? null) ?></h1>
        <p class="mt-1 text-sm text-slate-500">NIM <?= $escape($request['nim'] ?? null) ?> · Tahun Akademik <?= $escape($request['tahun_akademik'] ?? null) ?></p>
    </section>

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4"><h2 class="text-base font-bold text-slate-800">Informasi Proposal</h2></div>
            <dl class="space-y-4">
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Proposal</dt><dd class="mt-1 text-sm font-semibold leading-relaxed text-slate-800"><?= $escape($request['judul'] ?? null) ?></dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jumlah Bimbingan Tahun Ini</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($request['jumlah_bimbingan'] ?? null) ?> kali</dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Histori Seminar</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($request['histori_seminar'] ?? null) ?></dd></div>
                <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Draft Proposal</dt><dd class="mt-1"><a href="#" class="inline-flex items-center gap-2 text-sm font-semibold text-primary underline underline-offset-2 hover:text-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/30">Lihat draft proposal (mockup)</a></dd></div>
            </dl>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <div class="mb-5 border-b border-slate-100 pb-4"><h2 class="text-base font-bold text-slate-800">Keputusan Pembimbing</h2><p class="mt-1 text-sm text-slate-500">Persetujuan akan memberi tahu mahasiswa bahwa mereka dapat melanjutkan proses pendaftaran setelah verifikasi sistem selesai.</p></div>
            <div class="space-y-4">
                <?php if ($isPending): ?>
                <label for="catatan" class="block text-xs font-semibold uppercase tracking-wider text-slate-600">Catatan untuk mahasiswa <span class="normal-case font-medium text-slate-400">(opsional jika menyetujui)</span></label>
                <textarea id="catatan" rows="4" placeholder="Tulis catatan atau arahan untuk mahasiswa..." class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></textarea>
                <p class="text-xs leading-relaxed text-slate-500">Jika menolak, tindak lanjut proses dilakukan mahasiswa dan pembimbing di luar sistem. Mahasiswa dapat mengajukan ulang setelah persyaratannya siap.</p>
                <div class="flex flex-col gap-3 border-t border-slate-100 pt-5 sm:flex-row">
                    <button type="button" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">Setujui Pengajuan</button>
                    <button type="button" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Tolak Pengajuan</button>
                </div>
                <p class="text-xs text-slate-500">Tampilan mockup. Keputusan belum dikirim atau disimpan.</p>
                <?php else: ?>
                <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm leading-relaxed text-emerald-900" role="status">Pengajuan ini sudah disetujui. Mahasiswa dapat melanjutkan ke pendaftaran jadwal setelah seluruh verifikasi sistem selesai.</div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</div>

<?php require_once __DIR__ . '/../../../layout/footer.php'; ?>
