<?php
$page = 'pengajuan-judul';
$title = 'Detail Pengajuan Judul - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$request = is_array($request ?? null) ? $request : [];
$members = is_array($request['anggota_pengajuan'] ?? null) ? $request['anggota_pengajuan'] : [];
$advisors = is_array($request['pembimbing_diajukan'] ?? null) ? $request['pembimbing_diajukan'] : [];
$isGroup = !empty($request['kelompok_id']) && count($members) > 1;
$typeLabel = $isGroup ? 'Kelompok' : 'Individu';
$topicSource = ($request['type'] ?? '') === 'topik_dosen' ? 'Topik dosen' : 'Judul sendiri';
$taskStatus = (string) ($request['status'] ?? '');
$statusStyles = match (strtolower($taskStatus)) {
    'diterima', 'bimbingan_proposal', 'bimbingan_skripsi', 'selesai' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    'ditolak', 'revisi' => 'bg-red-50 text-red-700 ring-red-600/20',
    default => 'bg-amber-50 text-amber-700 ring-amber-600/20',
};
$statusLabels = [
    'pengajuan_judul' => 'Menunggu pembimbing',
    'bimbingan_proposal' => 'Bimbingan proposal',
    'bimbingan_skripsi' => 'Bimbingan skripsi',
    'selesai' => 'Selesai',
    'ditolak' => 'Ditolak',
    'revisi' => 'Revisi',
];
$taskStatusLabel = $statusLabels[strtolower($taskStatus)] ?? ($taskStatus !== '' ? ucwords(str_replace('_', ' ', $taskStatus)) : 'Menunggu');

$decodeReferences = static function ($json): array {
    if (is_array($json)) return array_values($json);
    if (!is_string($json) || trim($json) === '') return [];
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) return [];
    // Kolom dapat berisi satu object, array object, atau array string JSON lama.
    if (isset($decoded['judul']) || isset($decoded['penulis']) || isset($decoded['doi'])) return [$decoded];
    return array_values($decoded);
};
?>
<main class="mx-auto max-w-5xl space-y-6 font-sans">
    <header class="space-y-3">
        <a href="<?= BASE_URL ?>/dosen/pengajuan-judul" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-primary">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M9 12h12"/></svg>
            Kembali ke Daftar
        </a>
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-800">Detail Pengajuan</h1>
            <p class="mt-1 text-sm text-slate-500">Tinjau informasi pengajuan dan data mahasiswa sebelum menentukan pembimbing.</p>
        </div>
    </header>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-bold text-slate-800">Informasi Pengajuan</h2>
        <dl class="mt-5 grid gap-x-8 gap-y-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Judul Utama</dt>
                <dd class="mt-1.5 text-lg font-bold leading-7 text-slate-800"><?= $escape($request['judul'] ?? '-') ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tipe Pengajuan</dt>
                <dd class="mt-1.5 text-sm font-semibold text-slate-700"><?= $typeLabel ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Sumber Topik</dt>
                <dd class="mt-1.5 text-sm font-semibold text-slate-700"><?= $topicSource ?><?php if (!empty($request['topik_dosen_judul'])): ?> · <?= $escape($request['topik_dosen_judul']) ?><?php endif; ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Status Tugas Akhir</dt>
                <dd class="mt-2"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusStyles ?>"><?= $escape($taskStatusLabel) ?></span></dd>
            </div>
            <?php if (!empty($request['created_at'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tanggal Pengajuan</dt>
                    <dd class="mt-1.5 text-sm font-semibold text-slate-700"><?= $escape($request['created_at']) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-800">Data Anggota (Mahasiswa)</h2>
                <p class="mt-1 text-sm text-slate-500"><?= $isGroup ? 'Informasi mahasiswa dalam pengajuan kelompok.' : 'Informasi mahasiswa yang mengajukan judul.' ?></p>
            </div>
            <?php if ($isGroup): ?><span class="self-start rounded-md bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700"><?= count($members) ?> anggota</span><?php endif; ?>
        </div>

        <div class="mt-5 space-y-4">
            <?php foreach ($members as $index => $member): ?>
                <article class="rounded-xl border border-slate-200 bg-white p-4<?= $index > 0 ? ' border-t' : '' ?>">
                    <h3 class="mb-4 font-semibold text-slate-800"><?= $isGroup ? 'Anggota ' . ($index + 1) . ' · ' : '' ?><?= $escape($member['mahasiswa_nama'] ?? '-') ?></h3>
                    <dl class="grid gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div><dt class="text-xs font-medium text-slate-400">Nama</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($member['mahasiswa_nama'] ?? '-') ?></dd></div>
                        <div><dt class="text-xs font-medium text-slate-400">NIM</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($member['nim'] ?? '-') ?></dd></div>
                        <div><dt class="text-xs font-medium text-slate-400">Email</dt><dd class="mt-1 break-all text-sm font-semibold text-slate-800"><?= $escape($member['email'] ?? '-') ?></dd></div>
                        <div><dt class="text-xs font-medium text-slate-400">Program Studi</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($member['nama_prodi'] ?? '-') ?></dd></div>
                        <div><dt class="text-xs font-medium text-slate-400">Kelas</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($member['kelas'] ?? '-') ?></dd></div>
                        <div><dt class="text-xs font-medium text-slate-400">Sub-Judul</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($member['sub_judul'] ?? '-') ?></dd></div>
                        <div class="sm:col-span-2">
                            <dt class="text-xs font-medium text-slate-400">Abstrak</dt>
                            <dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700"><?= $escape($member['abstrak'] ?? '-') ?></dd>
                        </div>
                    </dl>
                    <?php if (empty($member['pengajuan_id'])): ?>
                        <p class="mt-4 rounded-lg bg-amber-50 px-3 py-2 text-xs text-amber-700">Anggota ini belum mengirim data pengajuan individual.</p>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
            <?php if (!$members): ?>
                <p class="rounded-xl bg-slate-50 p-4 text-sm text-slate-500">Data anggota mahasiswa tidak tersedia.</p>
            <?php endif; ?>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-bold text-slate-800">Sumber Referensi</h2>
        <p class="mt-1 text-sm text-slate-500">Referensi yang disertakan dalam pengajuan penelitian.</p>
        <div class="mt-4 space-y-4">
            <?php $hasAnyReferences = false; ?>
            <?php foreach ($members as $index => $member): ?>
                <?php $references = $decodeReferences($member['sumber_referensi_json'] ?? null); ?>
                <?php if ($references): $hasAnyReferences = true; ?>
                    <?php if ($isGroup): ?><h3 class="pt-1 text-sm font-semibold text-slate-700"><?= $escape($member['mahasiswa_nama'] ?? ('Anggota ' . ($index + 1))) ?></h3><?php endif; ?>
                    <ol class="space-y-2">
                        <?php foreach ($references as $referenceIndex => $reference): ?>
                            <?php
                            // Mendukung format baru (object) dan format lama (string JSON per referensi).
                            $referenceData = is_array($reference) ? $reference : json_decode((string) $reference, true);
                            if (!is_array($referenceData) && is_string($reference)) {
                                $nestedReference = json_decode($reference, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($nestedReference)) $referenceData = $nestedReference;
                            }
                            $referenceTitle = is_array($referenceData)
                                ? trim((string) ($referenceData['judul'] ?? ''))
                                : trim(is_scalar($reference) ? (string) $reference : '');
                            $jenis = is_array($referenceData) ? strtolower(trim((string) ($referenceData['jenis'] ?? ''))) : '';
                            $author = is_array($referenceData) ? trim((string) ($referenceData['penulis'] ?? '')) : '';
                            $year = is_array($referenceData) ? trim((string) ($referenceData['tahun'] ?? '')) : '';
                            $doi = is_array($referenceData) ? trim((string) ($referenceData['doi'] ?? '')) : '';
                            $doiUrl = $doi !== '' && preg_match('~^https?://~i', $doi) ? $doi : ($doi !== '' ? 'https://doi.org/' . ltrim($doi, '/') : '');
                            ?>
                            <li class="flex gap-3 rounded-lg border border-slate-100 bg-slate-50 p-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white text-xs font-semibold text-slate-500 ring-1 ring-slate-200"><?= $referenceIndex + 1 ?></span>
                                <div class="min-w-0 flex-1">
                                    <?php if ($jenis === 'nasional' || $jenis === 'internasional'): ?>
                                        <span class="mb-1 inline-flex rounded-full px-2 py-0.5 text-xs font-semibold <?= $jenis === 'internasional' ? 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-600/20' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' ?>">
                                            <?= $jenis === 'internasional' ? 'Jurnal Internasional' : 'Jurnal Nasional' ?>
                                        </span>
                                    <?php endif; ?>
                                    <p class="font-bold text-slate-800"><?= $referenceTitle !== '' ? $escape($referenceTitle) : '-' ?></p>
                                    <?php if ($author !== '' || $year !== ''): ?><p class="mt-1 text-xs text-slate-500"><?= $escape($author !== '' ? $author : '-') ?><?= $year !== '' ? ', ' . $escape($year) : '' ?></p><?php endif; ?>
                                    <?php if ($doiUrl !== ''): ?><a href="<?= $escape($doiUrl) ?>" target="_blank" rel="noopener noreferrer" class="mt-1 inline-block break-all text-xs font-medium text-primary hover:underline"><?= $escape($doi) ?></a><?php endif; ?>
                                </div>
                            </li>
                        <?php endforeach; ?>
                    </ol>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if (!$hasAnyReferences): ?><p class="rounded-lg bg-slate-50 p-4 text-sm text-slate-500">Tidak ada sumber referensi yang valid.</p><?php endif; ?>
        </div>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-bold text-slate-800">Urutan Dosen Pembimbing Pilihan</h2>
        <ol class="mt-4 space-y-3">
            <?php if ($advisors): ?>
                <?php foreach ($advisors as $advisor): ?>
                    <?php
                    $advisorStatus = strtolower((string) ($advisor['status'] ?? 'pending'));
                    $advisorStatusClass = match ($advisorStatus) {
                        'diterima', 'accepted' => 'bg-emerald-50 text-emerald-700',
                        'ditolak', 'rejected' => 'bg-red-50 text-red-700',
                        default => 'bg-amber-50 text-amber-700',
                    };
                    ?>
                    <li class="flex items-center justify-between gap-4 rounded-xl border border-slate-100 bg-slate-50 px-4 py-3">
                        <div class="flex items-center gap-3">
                            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-white text-sm font-bold text-slate-600 ring-1 ring-slate-200"><?= (int) ($advisor['urutan'] ?? 0) ?></span>
                            <div><p class="text-xs text-slate-400">Prioritas <?= (int) ($advisor['urutan'] ?? 0) ?></p><p class="mt-0.5 text-sm font-semibold text-slate-800"><?= $escape($advisor['nama_lengkap'] ?? '-') ?></p></div>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $advisorStatusClass ?>"><?= $escape(ucfirst($advisorStatus)) ?></span>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li class="text-sm text-slate-500">Data pilihan dosen pembimbing tidak tersedia.</li>
            <?php endif; ?>
        </ol>
    </section>

    <?php if (empty($request['dosen_pembimbing_id']) && strtolower($taskStatus) === 'pengajuan_judul'): ?>
        <div class="flex flex-col-reverse justify-end gap-3 border-t border-slate-200 pt-5 sm:flex-row">
            <form action="<?= BASE_URL ?>/dosen/pengajuan-judul/<?= rawurlencode((string) ($request['id'] ?? '')) ?>/tolak" method="post" onsubmit="return confirm('Tolak pengajuan ini<?= $isGroup ? ' untuk seluruh kelompok' : '' ?>? Pengajuan akan diteruskan ke dosen prioritas berikutnya.')">
                <?= Auth::csrfField() ?>
                <button type="submit" class="w-full rounded-lg border border-red-200 bg-red-50 px-6 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-100 sm:w-auto">Tolak Pengajuan</button>
            </form>
            <form action="<?= BASE_URL ?>/dosen/pengajuan-judul/<?= rawurlencode((string) ($request['id'] ?? '')) ?>/terima" method="post" onsubmit="return confirm('Terima pengajuan ini sebagai dosen pembimbing<?= $isGroup ? ' untuk seluruh kelompok' : '' ?>?')">
                <?= Auth::csrfField() ?>
                <button type="submit" class="w-full rounded-lg bg-emerald-600 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-emerald-700 sm:w-auto">Terima Pembimbing</button>
            </form>
        </div>
    <?php endif; ?>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

