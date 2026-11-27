<?php
$page = 'pengajuan-judul';
$title = 'Detail Pengajuan Judul - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$pengajuan = is_array($pengajuan ?? null) ? $pengajuan : [];
$members = is_array($pengajuan['anggota_pengajuan'] ?? null) ? $pengajuan['anggota_pengajuan'] : [];
if (!$members && !empty($pengajuan)) {
    $members = [[
        'mahasiswa_nama' => $pengajuan['mahasiswa_nama'] ?? '-',
        'nim' => $pengajuan['nim'] ?? '-',
        'kelas' => $pengajuan['kelas'] ?? '-',
        'nama_prodi' => $pengajuan['nama_prodi'] ?? '-',
        'email' => $pengajuan['email'] ?? '-',
        'pengajuan_id' => $pengajuan['id'] ?? '',
        'sub_judul' => $pengajuan['sub_judul'] ?? '-',
        'abstrak' => $pengajuan['abstrak'] ?? '-',
        'sumber_referensi_json' => $pengajuan['sumber_referensi_json'] ?? '[]',
        'created_at' => $pengajuan['created_at'] ?? '',
        'status_tugas_akhir' => $pengajuan['status'] ?? '',
    ]];
}
$advisors = $pengajuan['dosen_pilihan'] ?? $pengajuan['pilihan_dosen'] ?? [];
if (!is_array($advisors)) $advisors = [];
$isGroup = !empty($pengajuan['kelompok_id']) && count($members) > 1;
$typeLabel = $isGroup ? 'Kelompok' : 'Individu';
$topicSource = in_array((string) ($pengajuan['type'] ?? ''), ['topik_dosen', 'judul_dosen'], true) ? 'Topik dosen' : 'Judul sendiri';
$status = (string) ($pengajuan['status'] ?? '');
$statusLabels = [
    'pengajuan_judul' => 'Menunggu pembimbing',
    'disetujui' => 'Disetujui',
    'bimbingan_proposal' => 'Bimbingan proposal',
    'seminar_proposal' => 'Seminar proposal',
    'revisi_proposal' => 'Revisi proposal',
    'bimbingan_skripsi' => 'Bimbingan skripsi',
    'sidang_skripsi' => 'Sidang skripsi',
    'revisi_skripsi' => 'Revisi skripsi',
    'lulus' => 'Lulus',
    'tidak_lulus' => 'Tidak lulus',
    'ditolak' => 'Ditolak',
    'revisi' => 'Revisi',
];
$statusStyles = match (strtolower($status)) {
    'diterima', 'disetujui', 'bimbingan_proposal', 'bimbingan_skripsi', 'lulus', 'selesai' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
    'ditolak', 'tidak_lulus', 'revisi' => 'bg-red-50 text-red-700 ring-red-600/20',
    default => 'bg-amber-50 text-amber-700 ring-amber-600/20',
};
$taskStatusLabel = $statusLabels[strtolower($status)] ?? ($status !== '' ? ucwords(str_replace('_', ' ', $status)) : 'Menunggu');
$tahunAkademik = isset($pengajuan['tahun'])
    ? $pengajuan['tahun'] . ' / ' . ($pengajuan['semester'] ?? '-')
    : '-';
$detailUrl = BASE_URL . '/admin/pengajuan-judul/' . rawurlencode((string) ($pengajuan['id'] ?? ''));

$decodeReferences = static function ($json): array {
    if (is_array($json)) return array_values($json);
    if (!is_string($json) || trim($json) === '') return [];
    $decoded = json_decode($json, true);
    if (!is_array($decoded)) return [];
    if (isset($decoded['judul']) || isset($decoded['penulis']) || isset($decoded['doi'])) return [$decoded];
    return array_values($decoded);
};
?>
<main class="mx-auto max-w-5xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="space-y-3">
            <a href="<?= BASE_URL ?>/admin/pengajuan-judul" class="inline-flex items-center gap-2 text-sm font-medium text-slate-500 transition hover:text-primary">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"/><path d="M9 12h12"/></svg>
                Kembali ke Daftar
            </a>
            <div>
                <h1 class="text-2xl font-bold tracking-tight text-slate-800">Detail Pengajuan</h1>
                <p class="mt-1 text-sm text-slate-500">Informasi lengkap pengajuan judul dan data mahasiswa.</p>
            </div>
        </div>
        <?php if (!$isGroup): ?>
            <div class="flex items-center gap-2 self-start sm:self-auto">
                <a href="<?= $detailUrl ?>/edit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                    Edit Pengajuan
                </a>
                <form action="<?= $detailUrl ?>/delete" method="POST" data-confirm="Yakin ingin menghapus pengajuan ini?">
                    <?= Auth::csrfField() ?>
                    <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-600 transition-colors hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                        Hapus
                    </button>
                </form>
            </div>
        <?php endif; ?>
    </header>

    <?php if (!empty($success)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm" role="status">
            <svg class="h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
            <span><?= $escape($success) ?></span>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <span><?= $escape($error) ?></span>
        </div>
    <?php endif; ?>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-bold text-slate-800">Informasi Pengajuan</h2>
        <dl class="mt-5 grid gap-x-8 gap-y-5 sm:grid-cols-2">
            <div class="sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Judul Utama</dt>
                <dd class="mt-1.5 text-lg font-bold leading-7 text-slate-800"><?= $escape($pengajuan['judul'] ?? '-') ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tipe Pengajuan</dt>
                <dd class="mt-1.5 text-sm font-semibold text-slate-700"><?= $typeLabel ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Sumber Topik</dt>
                <dd class="mt-1.5 text-sm font-semibold text-slate-700"><?= $topicSource ?><?php if (!empty($pengajuan['topik_dosen_judul'])): ?> · <?= $escape($pengajuan['topik_dosen_judul']) ?><?php endif; ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Status Tugas Akhir</dt>
                <dd class="mt-2"><span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusStyles ?>"><?= $escape($taskStatusLabel) ?></span></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tahun Akademik</dt>
                <dd class="mt-1.5 text-sm font-semibold text-slate-700"><?= $escape($tahunAkademik) ?></dd>
            </div>
            <div>
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Dosen Pembimbing</dt>
                <dd class="mt-1.5 text-sm font-semibold text-slate-700"><?= $escape($pengajuan['pembimbing_nama'] ?? 'Belum ditentukan') ?></dd>
            </div>
            <?php if (!empty($pengajuan['created_at'])): ?>
                <div>
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-400">Tanggal Pengajuan</dt>
                    <dd class="mt-1.5 text-sm font-semibold text-slate-700"><?= $escape($pengajuan['created_at']) ?></dd>
                </div>
            <?php endif; ?>
        </dl>
    </section>

    <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <h2 class="text-base font-bold text-slate-800">Data Anggota (Mahasiswa)</h2>
                <p class="mt-1 text-sm text-slate-500"><?= $isGroup ? 'Informasi mahasiswa dalam pengajuan kelompok.' : 'Informasi mahasiswa yang mengajukan judul.' ?></p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                <?php if ($isGroup): ?><span class="rounded-md bg-violet-50 px-2.5 py-1 text-xs font-semibold text-violet-700"><?= count($members) ?> anggota</span><?php endif; ?>
            </div>
        </div>

        <form action="<?= $detailUrl ?>/anggota/add" method="POST" class="mt-4 flex flex-col gap-2 rounded-xl border border-slate-200 bg-slate-50 p-3.5 sm:flex-row sm:items-center">
            <?= Auth::csrfField() ?>
            <select name="mahasiswa_id" required class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                <option value="">-- Pilih mahasiswa untuk ditambahkan ke tim --</option>
                <?php foreach (($availableMemberOptions ?? []) as $option): ?>
                    <option value="<?= $escape($option['id'] ?? '') ?>"><?= $escape(($option['nama_lengkap'] ?? '-') . ' (' . ($option['nim'] ?? '-') . ')') ?></option>
                <?php endforeach; ?>
            </select>
            <button type="submit" <?= empty($availableMemberOptions) ? 'disabled' : '' ?> class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-primaryhover disabled:cursor-not-allowed disabled:bg-slate-300">
                <span>+</span> <?= $isGroup ? 'Tambah Anggota' : 'Jadikan Berkelompok' ?>
            </button>
        </form>

        <div class="mt-5 space-y-4">
            <?php foreach ($members as $index => $member): ?>
                <?php $memberSubmissionId = rawurlencode((string) ($member['pengajuan_id'] ?? '')); ?>
                <article class="rounded-xl border border-slate-200 bg-white p-4<?= $index > 0 ? ' border-t' : '' ?>">
                    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <h3 class="font-semibold text-slate-800"><?= $isGroup ? 'Anggota ' . ($index + 1) . ' · ' : '' ?><?= $escape($member['mahasiswa_nama'] ?? '-') ?></h3>
                        <div class="flex flex-wrap items-center gap-2">
                            <?php if ($isGroup && !empty($member['pengajuan_id'])): ?>
                                <a href="<?= BASE_URL ?>/admin/pengajuan-judul/<?= $memberSubmissionId ?>/edit" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-700 transition-colors hover:border-primary hover:text-primary">
                                    <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                    Edit
                                </a>
                                <form action="<?= BASE_URL ?>/admin/pengajuan-judul/<?= $memberSubmissionId ?>/delete" method="POST" data-confirm="Yakin ingin menghapus pengajuan milik <?= $escape($member['mahasiswa_nama'] ?? 'mahasiswa ini') ?>?">
                                    <?= Auth::csrfField() ?>
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3 py-1.5 text-xs font-semibold text-red-600 transition-colors hover:bg-red-50">
                                        <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                        Hapus
                                    </button>
                                </form>
                            <?php endif; ?>
                            <?php if ($isGroup && !empty($member['mahasiswa_id'])): ?>
                                <form action="<?= $detailUrl ?>/anggota/remove" method="POST" data-confirm="Keluarkan <?= $escape($member['mahasiswa_nama'] ?? 'mahasiswa ini') ?> dari tim kelompok?">
                                    <?= Auth::csrfField() ?>
                                    <input type="hidden" name="mahasiswa_id" value="<?= $escape($member['mahasiswa_id']) ?>">
                                    <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-700 transition-colors hover:bg-amber-100">
                                        Keluarkan dari Tim
                                    </button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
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
                            $referenceData = is_array($reference) ? $reference : json_decode((string) $reference, true);
                            if (!is_array($referenceData) && is_string($reference)) {
                                $nestedReference = json_decode($reference, true);
                                if (json_last_error() === JSON_ERROR_NONE && is_array($nestedReference)) $referenceData = $nestedReference;
                            }
                            $referenceTitle = is_array($referenceData)
                                ? trim((string) ($referenceData['judul'] ?? ''))
                                : trim(is_scalar($reference) ? (string) $reference : '');
                            $author = is_array($referenceData) ? trim((string) ($referenceData['penulis'] ?? '')) : '';
                            $year = is_array($referenceData) ? trim((string) ($referenceData['tahun'] ?? '')) : '';
                            $doi = is_array($referenceData) ? trim((string) ($referenceData['doi'] ?? '')) : '';
                            $doiUrl = $doi !== '' && preg_match('~^https?://~i', $doi) ? $doi : ($doi !== '' ? 'https://doi.org/' . ltrim($doi, '/') : '');
                            ?>
                            <li class="flex gap-3 rounded-lg border border-slate-100 bg-slate-50 p-3">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white text-xs font-semibold text-slate-500 ring-1 ring-slate-200"><?= $referenceIndex + 1 ?></span>
                                <div class="min-w-0 flex-1">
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
                            <div><p class="text-xs text-slate-400">Prioritas <?= (int) ($advisor['urutan'] ?? 0) ?></p><p class="mt-0.5 text-sm font-semibold text-slate-800"><?= $escape($advisor['dosen_nama'] ?? $advisor['nama_lengkap'] ?? '-') ?></p></div>
                        </div>
                        <span class="rounded-full px-2.5 py-1 text-xs font-semibold <?= $advisorStatusClass ?>"><?= $escape(ucfirst($advisorStatus)) ?></span>
                    </li>
                <?php endforeach; ?>
            <?php else: ?>
                <li class="text-sm text-slate-500">Data pilihan dosen pembimbing tidak tersedia.</li>
            <?php endif; ?>
        </ol>
    </section>
</main>

<script>
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.dataset.confirm)) event.preventDefault();
    });
  });
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
