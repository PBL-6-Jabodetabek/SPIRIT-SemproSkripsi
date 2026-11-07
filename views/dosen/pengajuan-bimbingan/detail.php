<?php
$page = 'pengajuan-bimbingan';
$title = 'Detail Pengajuan Pembimbing - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$isGroup = !empty($request['kelompok_id']) && count($request['anggota_pengajuan'] ?? []) > 1;
?>
<main class="mx-auto max-w-5xl space-y-6">
    <p><a class="text-sm font-semibold text-blue-700 hover:underline" href="<?= BASE_URL ?>/dosen/pengajuan-bimbingan">Kembali ke daftar</a></p>
    <header>
        <h1 class="text-2xl font-bold text-slate-900">Detail Pengajuan <?= $isGroup ? 'Kelompok' : 'Mahasiswa' ?></h1>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-lg font-bold text-slate-800">Informasi Pengajuan Bersama</h2>
        <dl class="grid gap-4 sm:grid-cols-2">
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Tipe pengajuan</dt><dd class="mt-1 text-sm text-slate-700"><?= $isGroup ? 'Kelompok' : 'Sendiri' ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Sumber topik</dt><dd class="mt-1 text-sm text-slate-700"><?= $request['type'] === 'topik_dosen' ? 'Topik dosen' : 'Topik sendiri' ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Topik dosen</dt><dd class="mt-1 text-sm text-slate-700"><?= htmlspecialchars($request['topik_dosen_judul'] ?? 'Tidak memilih topik dosen') ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Judul utama</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= htmlspecialchars($request['judul']) ?></dd></div>
            <div><dt class="text-xs font-semibold uppercase text-slate-400">Status tugas akhir</dt><dd class="mt-1 text-sm text-slate-700"><?= htmlspecialchars($request['status']) ?></dd></div>
        </dl>
    </section>

    <section class="space-y-4">
        <h2 class="text-lg font-bold text-slate-800">Data Anggota<?= $isGroup ? ' Kelompok' : '' ?></h2>
        <?php foreach ($request['anggota_pengajuan'] as $index => $member): ?>
            <?php $references = json_decode((string) ($member['sumber_referensi_json'] ?? '[]'), true); if (!is_array($references)) $references = []; ?>
            <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                <h3 class="mb-4 font-bold text-slate-800"><?= $isGroup ? 'Anggota ' . ($index + 1) . ': ' : '' ?><?= htmlspecialchars($member['mahasiswa_nama']) ?></h3>
                <dl class="grid gap-4 sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">NIM</dt><dd class="mt-1 text-sm text-slate-700"><?= htmlspecialchars($member['nim']) ?></dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Email</dt><dd class="mt-1 text-sm text-slate-700"><?= htmlspecialchars($member['email'] ?? '-') ?></dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Program studi</dt><dd class="mt-1 text-sm text-slate-700"><?= htmlspecialchars($member['nama_prodi'] ?? '-') ?></dd></div>
                    <div><dt class="text-xs font-semibold uppercase text-slate-400">Kelas</dt><dd class="mt-1 text-sm text-slate-700"><?= htmlspecialchars($member['kelas'] ?? '-') ?></dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase text-slate-400">Subjudul</dt><dd class="mt-1 text-sm text-slate-700"><?= htmlspecialchars($member['sub_judul'] ?? 'Belum mengajukan') ?></dd></div>
                    <?php if (!empty($member['pengajuan_id'])): ?>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase text-slate-400">Abstrak</dt><dd class="mt-1 whitespace-pre-line text-sm text-slate-700"><?= htmlspecialchars($member['abstrak'] ?? '-') ?></dd></div>
                    <?php endif; ?>
                </dl>
                <?php if (!empty($member['pengajuan_id'])): ?>
                    <div class="mt-4">
                        <h4 class="text-xs font-semibold uppercase text-slate-400">Sumber referensi</h4>
                        <?php if ($references): ?><ul class="mt-1 list-inside list-disc text-sm text-slate-700"><?php foreach ($references as $reference): ?><li><?= htmlspecialchars(is_scalar($reference) ? (string) $reference : json_encode($reference, JSON_UNESCAPED_UNICODE)) ?></li><?php endforeach; ?></ul><?php else: ?><p class="mt-1 text-sm text-slate-500">Tidak ada sumber referensi.</p><?php endif; ?>
                    </div>
                    <p class="mt-3 text-xs text-slate-500">Diajukan: <?= htmlspecialchars($member['created_at'] ?? '-') ?> · Status: <?= htmlspecialchars($member['status_tugas_akhir'] ?? '-') ?></p>
                <?php else: ?>
                    <p class="mt-3 text-sm text-amber-700">Anggota ini belum mengirim data pengajuan.</p>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="mb-3 text-lg font-bold text-slate-800">Urutan Dosen Pembimbing Pilihan</h2>
        <ol class="list-inside list-decimal space-y-1 text-sm text-slate-700"><?php foreach ($request['pembimbing_diajukan'] as $advisor): ?><li>Prioritas <?= (int) $advisor['urutan'] ?>: <?= htmlspecialchars($advisor['nama_lengkap']) ?> (<?= htmlspecialchars($advisor['status']) ?>)</li><?php endforeach; ?></ol>
    </section>
    <div class="flex flex-wrap gap-3">
        <form action="<?= BASE_URL ?>/dosen/pengajuan-bimbingan/<?= rawurlencode($request['id']) ?>/terima" method="post"><?= Auth::csrfField() ?><button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white hover:bg-emerald-700" type="submit" onclick="return confirm('Terima pengajuan ini sebagai dosen pembimbing<?= $isGroup ? ' untuk seluruh kelompok' : '' ?>?')">Terima</button></form>
        <form action="<?= BASE_URL ?>/dosen/pengajuan-bimbingan/<?= rawurlencode($request['id']) ?>/tolak" method="post"><?= Auth::csrfField() ?><button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700" type="submit" onclick="return confirm('Tolak pengajuan ini<?= $isGroup ? ' untuk seluruh kelompok' : '' ?>? Pengajuan diteruskan ke prioritas berikutnya.')">Tolak</button></form>
    </div>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
