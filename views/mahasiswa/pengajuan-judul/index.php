<?php
$page = 'pengajuan-judul';
$title = 'Pengajuan Judul - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$old = $old ?? [];
$submission = $submission ?? [];
$topics = $topics ?? [];
$dosenOptions = $dosenOptions ?? [];
$mahasiswaOptions = $mahasiswaOptions ?? [];
$groupMembers = $groupMembers ?? [];
$groupContext = $groupContext ?? null;
$academicYear = $academicYear ?? null;

$oldValue = static fn(string $key, string $default = ''): string => (string) ($old[$key] ?? $default);
$oldReferences = $old['sumber_referensi'] ?? [];
if (!is_array($oldReferences)) $oldReferences = [];
$oldReferences = array_values(array_filter($oldReferences, 'is_scalar'));
$nasionalItems = [];
$internasionalItems = [];
foreach ($oldReferences as $reference) {
  $decodedReference = json_decode((string) $reference, true);
  $item = is_array($decodedReference)
    ? [
      'jenis'   => strtolower(trim((string) ($decodedReference['jenis'] ?? 'nasional'))),
      'judul'   => (string) ($decodedReference['judul'] ?? ''),
      'penulis' => (string) ($decodedReference['penulis'] ?? ''),
      'tahun'   => (string) ($decodedReference['tahun'] ?? ''),
      'doi'     => (string) ($decodedReference['doi'] ?? ''),
    ]
    : ['jenis' => 'nasional', 'judul' => (string) $reference, 'penulis' => '', 'tahun' => '', 'doi' => ''];
  if ($item['jenis'] === 'internasional') {
    $internasionalItems[] = $item;
  } else {
    $nasionalItems[] = $item;
  }
}
while (count($nasionalItems) < 3) {
  $nasionalItems[] = ['jenis' => 'nasional', 'judul' => '', 'penulis' => '', 'tahun' => '', 'doi' => ''];
}
while (count($internasionalItems) < 2) {
  $internasionalItems[] = ['jenis' => 'internasional', 'judul' => '', 'penulis' => '', 'tahun' => '', 'doi' => ''];
}
$oldAdvisors = $old['pembimbing_ids'] ?? [];
if (!is_array($oldAdvisors)) $oldAdvisors = [];
$oldMembers = $old['anggota_ids'] ?? [];
if (!is_array($oldMembers)) $oldMembers = [];
$submittedReferences = json_decode((string) ($submission['sumber_referensi_json'] ?? '[]'), true);
if (!is_array($submittedReferences)) $submittedReferences = [];
$submittedReferences = array_values(array_filter($submittedReferences, static fn($reference) => is_scalar($reference) || is_array($reference)));
$status = (string) ($submission['status'] ?? '');
$statusLabels = [
  'pengajuan_judul' => 'Menunggu',
  'disetujui' => 'Disetujui',
  'ditolak' => 'Ditolak',
  'bimbingan_proposal' => 'Bimbingan Proposal',
  'seminar_proposal' => 'Seminar Proposal',
  'revisi_proposal' => 'Revisi Proposal',
  'bimbingan_skripsi' => 'Bimbingan Skripsi',
  'sidang_skripsi' => 'Sidang Skripsi',
  'revisi_skripsi' => 'Revisi Skripsi',
  'lulus' => 'Lulus',
  'tidak_lulus' => 'Tidak Lulus',
];
$statusClasses = [
  'pengajuan_judul' => 'bg-amber-50 text-amber-700 ring-amber-600/20',
  'disetujui' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
  'ditolak' => 'bg-red-50 text-red-700 ring-red-600/20',
  'lulus' => 'bg-emerald-50 text-emerald-700 ring-emerald-600/20',
  'tidak_lulus' => 'bg-red-50 text-red-700 ring-red-600/20',
];
$statusLabel = $statusLabels[$status] ?? ucwords(str_replace('_', ' ', $status ?: 'Belum ditentukan'));
$statusClass = $statusClasses[$status] ?? 'bg-slate-100 text-slate-700 ring-slate-500/10';
$submittedAt = !empty($submission['created_at']) && strtotime((string) $submission['created_at']) !== false
  ? date('d/m/Y H:i', strtotime((string) $submission['created_at']))
  : '-';
$typeLabel = in_array(($submission['type'] ?? ''), ['topik_dosen', 'judul_dosen'], true) ? 'Topik Dosen' : 'Judul Sendiri';
$inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
$labelClass = 'mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-700';
$currentMahasiswaId = (string) ($mahasiswaId ?? '');
$renderGroupMemberStatus = static function (array $members) use ($currentMahasiswaId): void {
  $filled = array_values(array_filter($members, static fn(array $member): bool => !empty($member['sudah_mengisi'])));
  $unfilled = array_values(array_filter($members, static fn(array $member): bool => empty($member['sudah_mengisi'])));
  $groups = [
    [
      'title' => 'Sudah Mengisi',
      'items' => $filled,
      'empty' => 'Belum ada anggota yang mengisi.',
      'boxClass' => 'border-emerald-200 bg-emerald-50/60',
      'badgeClass' => 'bg-emerald-100 text-emerald-800',
      'dotClass' => 'bg-emerald-500',
    ],
    [
      'title' => 'Belum Mengisi',
      'items' => $unfilled,
      'empty' => 'Semua anggota sudah mengisi.',
      'boxClass' => 'border-amber-200 bg-amber-50/60',
      'badgeClass' => 'bg-amber-100 text-amber-800',
      'dotClass' => 'bg-amber-500',
    ],
  ];
?>
  <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
    <?php foreach ($groups as $group): ?>
      <div class="rounded-xl border p-3.5 <?= $group['boxClass'] ?>">
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-700"><?= htmlspecialchars($group['title']) ?></span>
        </div>
        <?php if ($group['items']): ?>
          <ul class="mt-2.5 space-y-1.5">
            <?php foreach ($group['items'] as $member): ?>
              <?php $isSelf = $currentMahasiswaId !== '' && ($member['id'] ?? '') === $currentMahasiswaId; ?>
              <li class="flex items-start gap-2 text-sm text-slate-700">
                <span class="mt-1.5 h-2 w-2 shrink-0 rounded-full <?= $group['dotClass'] ?>"></span>
                <span>
                  <span class="font-medium text-slate-800"><?= htmlspecialchars((string) ($member['nama_lengkap'] ?? '-')) ?></span>
                  <span class="text-xs text-slate-500">(<?= htmlspecialchars((string) ($member['nim'] ?? '-')) ?>)</span>
                  <?php if ($isSelf): ?><span class="ml-1 rounded bg-white/80 px-1.5 py-0.5 text-xs font-semibold text-slate-600 ring-1 ring-slate-200">Anda</span><?php endif; ?>
                </span>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php else: ?>
          <p class="mt-2.5 text-xs text-slate-500"><?= htmlspecialchars($group['empty']) ?></p>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php
};
?>

<div class="font-sans mx-auto max-w-7xl space-y-6">
  <header>
    <h1 class="text-xl font-bold tracking-tight text-slate-800">Pengajuan Judul</h1>
    <p class="mt-1 text-sm text-slate-500"><?= !empty($hasSubmitted) ? 'Informasi dan status pengajuan tugas akhir Anda.' : 'Ajukan judul tugas akhir untuk tahun akademik aktif.' ?></p>
  </header>

  <?php if (!empty($success)): ?>
    <div role="status" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 shadow-sm"><svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
      </svg><span><?= htmlspecialchars($success) ?></span></div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div role="alert" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm"><svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="12" cy="12" r="10" />
        <path d="M12 8v4m0 4h.01" />
      </svg><span><?= htmlspecialchars($error) ?></span></div>
  <?php endif; ?>
  <?php if (!empty($errors)): ?>
    <div role="alert" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-sm">
      <p class="mb-1 font-bold">Periksa kembali data pengajuan:</p>
      <ul class="list-inside list-disc space-y-1"><?php foreach ($errors as $message): ?><li><?= htmlspecialchars($message) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <?php if (!empty($hasSubmitted)): ?>
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
      <div class="space-y-6 lg:col-span-2">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <div class="flex flex-col gap-4 border-b border-slate-100 pb-5 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
              <p class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Penelitian</p>
              <h2 class="text-xl font-bold leading-snug text-slate-800"><?= htmlspecialchars($submission['judul'] ?? '-') ?></h2>
              <?php if (!empty($submission['sub_judul'])): ?>
                <p class="mt-1 text-sm text-slate-500"><?= htmlspecialchars($submission['sub_judul']) ?></p>
              <?php endif; ?>
            </div>
            <span class="inline-flex shrink-0 items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span>
          </div>
          <div class="mt-5 space-y-5">
            <div>
              <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Abstrak</h3>
              <p class="whitespace-pre-line text-sm leading-relaxed text-slate-600"><?= htmlspecialchars($submission['abstrak'] ?? '-') ?></p>
            </div>
            <div>
              <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Topik</h3>
              <p class="text-sm font-medium text-slate-700"><?= htmlspecialchars(!empty($submission['topik_dosen_judul']) ? $submission['topik_dosen_judul'] : 'Judul Sendiri') ?></p>
            </div>
            <?php if (!empty($groupMembers)): ?>
              <div>
                <h3 class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Anggota Kelompok</h3>
                <?php $renderGroupMemberStatus($groupMembers); ?>
              </div>
            <?php endif; ?>
          </div>
        </section>

        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <div class="border-b border-slate-100 pb-4">
            <h2 class="text-base font-bold text-slate-800">Sumber Referensi</h2>
            <p class="mt-1 text-xs text-slate-500"><?= count($submittedReferences) ?> referensi</p>
          </div>
          <?php if (!$submittedReferences): ?><p class="mt-5 rounded-xl border border-dashed border-slate-200 bg-slate-50 p-6 text-center text-sm text-slate-500">Belum ada sumber referensi.</p><?php else: ?>
            <ol class="mt-5 space-y-3">
              <?php foreach ($submittedReferences as $index => $reference): ?>
                <?php $referenceData = is_array($reference) ? $reference : json_decode((string) $reference, true); ?>
                <?php $referenceDoi = is_array($referenceData) ? trim((string) ($referenceData['doi'] ?? '')) : '';
                                                                                                                                                                                                    $doiIsUrl = preg_match('/^https?:\/\//i', $referenceDoi) === 1; ?>
                <li class="flex gap-3 rounded-lg border border-slate-100 bg-slate-50 p-4"><span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-bold text-slate-500 ring-1 ring-slate-200"><?= $index + 1 ?></span>
                  <div class="min-w-0"><?php if (is_array($referenceData) && !empty($referenceData['jenis'])): ?><span class="mb-1 inline-flex rounded-full px-2 py-0.5 text-xs font-semibold <?= ($referenceData['jenis'] ?? '') === 'internasional' ? 'bg-indigo-50 text-indigo-700 ring-1 ring-indigo-600/20' : 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' ?>"><?= ($referenceData['jenis'] ?? '') === 'internasional' ? 'Jurnal Internasional' : 'Jurnal Nasional' ?></span><?php endif; ?><h3 class="text-sm font-bold text-slate-800"><?= htmlspecialchars(is_array($referenceData) ? (string) ($referenceData['judul'] ?? 'Referensi') : (string) $reference) ?></h3><?php if (is_array($referenceData)): ?><p class="mt-1 text-xs text-slate-500"><?= htmlspecialchars((string) ($referenceData['penulis'] ?? '')) ?><?= !empty($referenceData['tahun']) ? ' · ' . htmlspecialchars((string) $referenceData['tahun']) : '' ?></p><?php if ($referenceDoi !== ''): ?><p class="mt-2 break-all text-xs"><?php if ($doiIsUrl): ?><a href="<?= htmlspecialchars($referenceDoi) ?>" target="_blank" rel="noopener noreferrer" class="font-medium text-primary underline-offset-2 hover:underline"><?= htmlspecialchars($referenceDoi) ?></a><?php else: ?><span class="text-slate-600">DOI: <?= htmlspecialchars($referenceDoi) ?></span><?php endif; ?></p><?php endif; ?><?php endif; ?></div>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </section>
      </div>

      <aside class="space-y-6">
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <h2 class="border-b border-slate-100 pb-4 text-base font-bold text-slate-800">Status &amp; Pengajuan</h2>
          <dl class="mt-5 space-y-4">
            <div>
              <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status terakhir</dt>
              <dd class="mt-2"><span class="inline-flex items-center rounded-full px-2.5 py-1 text-xs font-semibold ring-1 ring-inset <?= $statusClass ?>"><?= htmlspecialchars($statusLabel) ?></span></dd>
            </div>
            <div class="border-t border-slate-100 pt-4">
              <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal pengajuan</dt>
              <dd class="mt-1 text-sm font-medium text-slate-800"><?= htmlspecialchars($submittedAt) ?></dd>
            </div>
            <div class="border-t border-slate-100 pt-4">
              <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jenis pengajuan</dt>
              <dd class="mt-1 text-sm font-medium text-slate-800"><?= htmlspecialchars($typeLabel) ?></dd>
            </div>
            <div class="border-t border-slate-100 pt-4">
              <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun akademik</dt>
              <dd class="mt-1 text-sm font-medium text-slate-800"><?= htmlspecialchars(($submission['tahun'] ?? '-') . ' / ' . ucfirst((string) ($submission['semester'] ?? '-'))) ?></dd>
            </div>
          </dl>
        </section>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <h2 class="border-b border-slate-100 pb-4 text-base font-bold text-slate-800">Dosen Pilihan</h2><?php if (!empty($submission['pembimbing_terpilih_nama'])): ?><div class="mt-4 rounded-xl border border-emerald-200 bg-emerald-50/60 p-3">
              <p class="text-xs font-semibold uppercase tracking-wider text-emerald-700">Dosen Pembimbing Terpilih</p>
              <p class="mt-1 text-sm font-semibold text-slate-800"><?= htmlspecialchars($submission['pembimbing_terpilih_nama']) ?></p>
            </div><?php endif; ?><?php if (!empty($submission['pembimbing'])): ?><ol class="mt-4 space-y-3"><?php foreach ($submission['pembimbing'] as $index => $advisor): ?><li class="flex items-start gap-3"><span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-600"><?= $index + 1 ?></span>
                  <div>
                    <p class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($advisor) ?></p>
                    <p class="mt-0.5 text-xs text-slate-500">Prioritas <?= $index + 1 ?></p>
                  </div>
                </li><?php endforeach; ?></ol><?php else: ?><p class="mt-4 text-sm text-slate-500">Belum ada dosen pilihan.</p><?php endif; ?>
        </section>
      </aside>
    </div>
  <?php elseif ($academicYear === null && empty($groupContext)): ?>
    <section class="rounded-2xl border border-amber-200 bg-amber-50 p-6 text-sm text-amber-800">Tahun akademik aktif belum tersedia. Pengajuan belum dapat dikirim.</section>
  <?php else: ?>
    <form id="student-submission-form" action="<?= BASE_URL ?>/mahasiswa/pengajuan-judul" method="post" class="space-y-6" novalidate>
      <?= Auth::csrfField() ?>

      <?php if (!empty($groupContext)): ?>
        <section class="rounded-2xl border border-sky-200 bg-sky-50/50 p-6 shadow-sm">
          <div class="border-b border-sky-100 pb-4">
            <span class="inline-flex items-center rounded-full bg-sky-100 px-2.5 py-0.5 text-xs font-semibold text-sky-800">Pengajuan Kelompok</span>
            <h2 class="mt-2 text-base font-bold text-slate-800">Informasi Kelompok</h2>
            <p class="mt-1 text-xs text-slate-600">Anda tergabung dalam pengajuan kelompok yang telah diinisiasi oleh rekan Anda. Judul utama dan dosen pembimbing telah ditentukan.</p>
          </div>
          <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div class="sm:col-span-2">
              <dt class="mb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Anggota Kelompok</dt>
              <dd><?php $renderGroupMemberStatus($groupContext['members']); ?></dd>
            </div>
            <div class="sm:col-span-2">
              <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Utama</dt>
              <dd class="mt-1 text-sm font-bold text-slate-800"><?= htmlspecialchars($groupContext['judul']) ?></dd>
            </div>
            <div>
              <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tahun Akademik</dt>
              <dd class="mt-1 text-sm font-medium text-slate-800"><?= htmlspecialchars($groupContext['tahun'] . ' / ' . ucfirst((string) $groupContext['semester'])) ?></dd>
            </div>
            <div>
              <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Topik Dosen</dt>
              <dd class="mt-1 text-sm font-medium text-slate-800"><?= htmlspecialchars($groupContext['topik_dosen_judul'] ?? 'Judul sendiri') ?></dd>
            </div>
            <div class="sm:col-span-2">
              <dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Dosen Pembimbing (Pilihan Inisiator)</dt>
              <dd class="mt-1 text-sm font-medium text-slate-800"><?= htmlspecialchars(implode(', ', array_column($groupContext['advisors'], 'nama_lengkap'))) ?></dd>
            </div>
          </dl>
          <input type="hidden" name="judul" value="<?= htmlspecialchars($groupContext['judul']) ?>">
          <input type="hidden" name="topik_dosen_id" value="<?= htmlspecialchars($groupContext['topik_dosen_id'] ?? '') ?>">
          <?php foreach ($groupContext['advisors'] as $advisor): ?>
            <input type="hidden" name="pembimbing_ids[]" value="<?= htmlspecialchars($advisor['dosen_id']) ?>">
          <?php endforeach; ?>
        </section>
      <?php else: ?>
        <?php $initialMode = !empty(array_filter($oldMembers)) ? 'kelompok' : 'individu'; ?>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-label="Mode pengajuan judul">
          <!-- Folder Tabs Header -->
          <div class="border-b border-slate-200 bg-slate-50/60 px-5 pt-4 sm:px-6">
            <nav class="flex gap-2" role="tablist" aria-label="Mode pengajuan judul">
              <button type="button" role="tab" id="tab-btn-individu" data-mode-tab="individu"
                      aria-selected="<?= $initialMode === 'individu' ? 'true' : 'false' ?>"
                      class="inline-flex items-center gap-2 rounded-t-xl border border-b-0 px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-primary/30 <?= $initialMode === 'individu' ? 'border-slate-200 bg-white text-primary -mb-px pb-3' : 'border-transparent bg-transparent text-slate-500 hover:text-slate-700' ?>">
                <span>Individu</span>
              </button>
              <button type="button" role="tab" id="tab-btn-kelompok" data-mode-tab="kelompok"
                      aria-selected="<?= $initialMode === 'kelompok' ? 'true' : 'false' ?>"
                      class="inline-flex items-center gap-2 rounded-t-xl border border-b-0 px-4 py-2.5 text-sm font-semibold transition focus:outline-none focus:ring-2 focus:ring-primary/30 <?= $initialMode === 'kelompok' ? 'border-slate-200 bg-white text-primary -mb-px pb-3' : 'border-transparent bg-transparent text-slate-500 hover:text-slate-700' ?>">
                <span>Kelompok</span>
              </button>
            </nav>
          </div>

          <!-- Panel 1: Individu -->
          <div id="tab-panel-individu" role="tabpanel" aria-labelledby="tab-btn-individu" class="p-6 <?= $initialMode === 'individu' ? '' : 'hidden' ?>">
            <h2 class="text-base font-bold text-slate-800">Pengajuan Individu</h2>
            <p class="mt-1 text-xs text-slate-500">Pengajuan dilakukan secara mandiri (1 mahasiswa). Pilih tab <strong>Kelompok</strong> di atas jika ingin mengajukan judul bersama rekan mahasiswa lain.</p>
          </div>

          <!-- Panel 2: Kelompok -->
          <div id="tab-panel-kelompok" role="tabpanel" aria-labelledby="tab-btn-kelompok" class="p-6 <?= $initialMode === 'kelompok' ? '' : 'hidden' ?>">
            <div class="border-b border-slate-100 pb-4">
              <h2 class="text-base font-bold text-slate-800">Anggota Kelompok</h2>
              <p class="mt-1 text-xs text-slate-500">Anda otomatis menjadi anggota utama. Tambahkan anggota mahasiswa lain untuk pengajuan berkelompok.</p>
            </div>
            <div class="mt-4">
              <div id="group-members" class="space-y-3">
                <?php foreach ($oldMembers ?: [''] as $memberId): ?>
                  <div class="group-member-row flex items-center gap-3">
                    <select name="anggota_ids[]" data-member-select <?= $initialMode === 'individu' ? 'disabled' : '' ?> class="<?= $inputClass ?>">
                      <option value="">Pilih anggota mahasiswa</option>
                      <?php foreach ($mahasiswaOptions as $option): ?>
                        <option value="<?= htmlspecialchars($option['id']) ?>" <?= $memberId === $option['id'] ? 'selected' : '' ?>><?= htmlspecialchars($option['nama_lengkap'] . ' (' . $option['nim'] . ')') ?></option>
                      <?php endforeach; ?>
                    </select>
                    <button type="button" data-remove-member class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-lg border border-slate-200 text-slate-400 transition hover:border-red-200 hover:bg-red-50 hover:text-red-600 focus:outline-none focus:ring-2 focus:ring-red-200" title="Hapus anggota" aria-label="Hapus anggota">
                      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="3 6 5 6 21 6" />
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                        <line x1="10" y1="11" x2="10" y2="17" />
                        <line x1="14" y1="11" x2="14" y2="17" />
                      </svg>
                    </button>
                  </div>
                <?php endforeach; ?>
              </div>
              <button id="add-member" type="button" class="mt-3 inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-semibold text-slate-600 transition hover:border-primary hover:bg-primary/5 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                <span class="text-sm font-bold leading-none">+</span> Tambah Anggota
              </button>
            </div>
          </div>
        </section>
      <?php endif; ?>

      <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="border-b border-slate-100 pb-4">
          <h2 class="text-base font-bold text-slate-800">Informasi Penelitian</h2>
          <p class="mt-1 text-xs text-slate-500">Lengkapi informasi judul tugas akhir yang diajukan.</p>
        </div>
        <div class="mt-5 grid grid-cols-1 gap-5">
          <?php if (empty($groupContext)): ?>
            <div>
              <label for="judul" class="<?= $labelClass ?>">Judul <span class="text-red-500">*</span></label>
              <input id="judul" name="judul" type="text" maxlength="255" required value="<?= htmlspecialchars($oldValue('judul')) ?>" placeholder="Masukkan judul tugas akhir" class="<?= $inputClass ?>">
            </div>
          <?php endif; ?>
          <div>
            <label for="sub_judul" class="<?= $labelClass ?>">Sub-Judul <?= !empty($groupContext) ? '<span class="text-red-500">*</span>' : '<span class="font-normal normal-case tracking-normal text-slate-400">(opsional)</span>' ?></label>
            <input id="sub_judul" name="sub_judul" type="text" maxlength="255" <?= !empty($groupContext) ? 'required' : '' ?> value="<?= htmlspecialchars($oldValue('sub_judul')) ?>" placeholder="Masukkan sub-judul bila ada" class="<?= $inputClass ?>">
            <?php if (!empty($groupContext)): ?>
              <p class="mt-1 text-xs text-slate-400">Sebagai anggota kelompok, sub-judul wajib diisi untuk membedakan fokus tugas akhir Anda.</p>
            <?php endif; ?>
          </div>
          <?php if (empty($groupContext)): ?>
            <div>
              <label for="topik_dosen_id" class="<?= $labelClass ?>">Topik Dosen <span class="font-normal normal-case tracking-normal text-slate-400">(opsional)</span></label>
              <select id="topik_dosen_id" name="topik_dosen_id" class="<?= $inputClass ?>">
                <option value="">Ajukan judul sendiri</option>
                <?php foreach ($topics as $topic): ?>
                  <?php $topicQuotaText = ' (anggota ' . (int) $topic['kuota_min'] . '–' . (int) $topic['kuota_max'] . '; terpakai ' . (int) $topic['kuota_terpakai'] . '/' . (int) $topic['kuota_max'] . ')'; ?>
                  <option value="<?= htmlspecialchars($topic['id']) ?>" data-advisor="<?= htmlspecialchars($topic['dosen_id']) ?>" <?= $oldValue('topik_dosen_id') === $topic['id'] ? 'selected' : '' ?>><?= htmlspecialchars($topic['judul'] . ' — ' . $topic['dosen_nama'] . $topicQuotaText) ?></option>
                <?php endforeach; ?>
              </select>
              <p class="mt-1.5 text-xs text-slate-400">Jika memilih topik dosen, dosen pemilik topik otomatis dipilih dan dikunci sebagai Pilihan 1.</p>
            </div>
          <?php endif; ?>
          <div>
            <label for="abstrak" class="<?= $labelClass ?>">Abstrak <span class="text-red-500">*</span></label>
            <textarea id="abstrak" name="abstrak" rows="7" required placeholder="Tuliskan ringkasan penelitian, tujuan, dan metode yang digunakan." class="<?= $inputClass ?> resize-y"><?= htmlspecialchars($oldValue('abstrak')) ?></textarea>
          </div>
        </div>
      </section>

      <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="px-6 pt-6 pb-4">
          <h2 class="text-base font-bold text-slate-800">Sumber Referensi</h2>
          <p class="mt-1 text-xs text-slate-500">Sertakan minimal <strong>3 Referensi Jurnal Nasional</strong> dan minimal <strong>2 Referensi Jurnal Internasional</strong> yang mendukung penelitian.</p>
        </div>

        <!-- Folder Tabs Header -->
        <div class="border-y border-slate-200 bg-slate-50/60 px-5 pt-3 sm:px-6">
          <nav class="flex flex-wrap gap-2" role="tablist" aria-label="Jenis sumber referensi">
            <button type="button" role="tab" id="tab-btn-ref-nasional" data-ref-tab="nasional"
                    aria-selected="true"
                    class="inline-flex items-center gap-2 rounded-t-xl border border-b-0 border-slate-200 bg-white px-4 py-2.5 pb-3 text-sm font-semibold text-primary -mb-px transition focus:outline-none focus:ring-2 focus:ring-primary/30">
              <span>Jurnal Nasional</span>
              <span id="ref-count-nasional" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold tabular-nums text-amber-800">0/3</span>
            </button>
            <button type="button" role="tab" id="tab-btn-ref-internasional" data-ref-tab="internasional"
                    aria-selected="false"
                    class="inline-flex items-center gap-2 rounded-t-xl border border-b-0 border-transparent bg-transparent px-4 py-2.5 text-sm font-semibold text-slate-500 transition hover:text-slate-700 focus:outline-none focus:ring-2 focus:ring-primary/30">
              <span>Jurnal Internasional</span>
              <span id="ref-count-internasional" class="rounded-full bg-amber-100 px-2 py-0.5 text-xs font-bold tabular-nums text-amber-800">0/2</span>
            </button>
          </nav>
        </div>

        <!-- Referensi Jurnal Nasional (Min. 3) -->
        <div id="tab-panel-ref-nasional" role="tabpanel" aria-labelledby="tab-btn-ref-nasional" class="p-6 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="text-sm font-bold text-slate-800">Referensi Jurnal Nasional <span class="text-red-500">*</span></h3>
              <p class="text-xs text-slate-500">Minimal 3 referensi jurnal nasional.</p>
            </div>
            <span class="rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20">Min. 3</span>
          </div>
          <div id="reference-list-nasional" data-min-cards="3">
            <?php foreach ($nasionalItems as $reference): ?>
              <div class="reference-card relative mb-4 rounded-xl border border-slate-200 bg-slate-50 p-4" data-ref-jenis="nasional">
                <button type="button" data-remove-reference class="reference-delete absolute right-3 top-3 inline-flex h-8 w-8 items-center justify-center rounded-lg text-red-500 transition-colors hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-200" aria-label="Hapus referensi nasional" title="Hapus referensi"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="3 6 5 6 21 6" />
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                    <line x1="10" y1="11" x2="10" y2="17" />
                    <line x1="14" y1="11" x2="14" y2="17" />
                  </svg></button>
                <div class="grid grid-cols-1 gap-4 pr-8 md:grid-cols-2">
                  <div class="flex flex-col gap-1.5 md:col-span-2"><label class="<?= $labelClass ?>">Judul Jurnal Nasional <span class="text-red-500">*</span></label><input type="text" class="ref-judul <?= $inputClass ?>" value="<?= htmlspecialchars($reference['judul']) ?>" placeholder="Judul artikel jurnal nasional"></div>
                  <div class="flex flex-col gap-1.5"><label class="<?= $labelClass ?>">Penulis <span class="text-red-500">*</span></label><input type="text" class="ref-penulis <?= $inputClass ?>" value="<?= htmlspecialchars($reference['penulis']) ?>" placeholder="Nama penulis"></div>
                  <div class="flex flex-col gap-1.5"><label class="<?= $labelClass ?>">Tahun <span class="text-red-500">*</span></label><input type="number" min="1000" max="9999" class="ref-tahun <?= $inputClass ?>" value="<?= htmlspecialchars($reference['tahun']) ?>" placeholder="Contoh: 2024"></div>
                  <div class="flex flex-col gap-1.5 md:col-span-2"><label class="<?= $labelClass ?>">DOI / Link (Opsional)</label><input type="url" class="ref-doi <?= $inputClass ?>" value="<?= htmlspecialchars($reference['doi']) ?>" placeholder="https://doi.org/... atau tautan jurnal (opsional)"></div>
                </div>
                <input type="hidden" name="sumber_referensi[]" class="reference-payload" value="">
              </div>
            <?php endforeach; ?>
          </div>
          <template id="reference-template-nasional">
            <div class="reference-card relative mb-4 rounded-xl border border-slate-200 bg-slate-50 p-4" data-ref-jenis="nasional">
              <button type="button" data-remove-reference class="reference-delete absolute right-3 top-3 inline-flex h-8 w-8 items-center justify-center rounded-lg text-red-500 transition-colors hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-200" aria-label="Hapus referensi nasional" title="Hapus referensi"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="3 6 5 6 21 6" />
                  <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                  <line x1="10" y1="11" x2="10" y2="17" />
                  <line x1="14" y1="11" x2="14" y2="17" />
                </svg></button>
              <div class="grid grid-cols-1 gap-4 pr-8 md:grid-cols-2">
                <div class="flex flex-col gap-1.5 md:col-span-2"><label class="<?= $labelClass ?>">Judul Jurnal Nasional <span class="text-red-500">*</span></label><input type="text" class="ref-judul <?= $inputClass ?>" placeholder="Judul artikel jurnal nasional"></div>
                <div class="flex flex-col gap-1.5"><label class="<?= $labelClass ?>">Penulis <span class="text-red-500">*</span></label><input type="text" class="ref-penulis <?= $inputClass ?>" placeholder="Nama penulis"></div>
                <div class="flex flex-col gap-1.5"><label class="<?= $labelClass ?>">Tahun <span class="text-red-500">*</span></label><input type="number" min="1000" max="9999" class="ref-tahun <?= $inputClass ?>" placeholder="Contoh: 2024"></div>
                <div class="flex flex-col gap-1.5 md:col-span-2"><label class="<?= $labelClass ?>">DOI / Link (Opsional)</label><input type="url" class="ref-doi <?= $inputClass ?>" placeholder="https://doi.org/... atau tautan jurnal (opsional)"></div>
              </div>
              <input type="hidden" name="sumber_referensi[]" class="reference-payload" value="">
            </div>
          </template>
          <button id="add-reference-nasional" type="button" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition-colors hover:border-primary hover:bg-primary/5 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><span class="text-lg leading-none">+</span> Tambah Jurnal Nasional</button>
        </div>

        <!-- Referensi Jurnal Internasional (Min. 2) -->
        <div id="tab-panel-ref-internasional" role="tabpanel" aria-labelledby="tab-btn-ref-internasional" class="hidden p-6 space-y-3">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <div>
              <h3 class="text-sm font-bold text-slate-800">Referensi Jurnal Internasional <span class="text-red-500">*</span></h3>
              <p class="text-xs text-slate-500">Minimal 2 referensi jurnal internasional.</p>
            </div>
            <span class="rounded-full bg-indigo-50 px-2.5 py-0.5 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-600/20">Min. 2</span>
          </div>
          <div id="reference-list-internasional" data-min-cards="2">
            <?php foreach ($internasionalItems as $reference): ?>
              <div class="reference-card relative mb-4 rounded-xl border border-slate-200 bg-slate-50 p-4" data-ref-jenis="internasional">
                <button type="button" data-remove-reference class="reference-delete absolute right-3 top-3 inline-flex h-8 w-8 items-center justify-center rounded-lg text-red-500 transition-colors hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-200" aria-label="Hapus referensi internasional" title="Hapus referensi"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <polyline points="3 6 5 6 21 6" />
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                    <line x1="10" y1="11" x2="10" y2="17" />
                    <line x1="14" y1="11" x2="14" y2="17" />
                  </svg></button>
                <div class="grid grid-cols-1 gap-4 pr-8 md:grid-cols-2">
                  <div class="flex flex-col gap-1.5 md:col-span-2"><label class="<?= $labelClass ?>">Judul Jurnal Internasional <span class="text-red-500">*</span></label><input type="text" class="ref-judul <?= $inputClass ?>" value="<?= htmlspecialchars($reference['judul']) ?>" placeholder="Judul artikel jurnal internasional"></div>
                  <div class="flex flex-col gap-1.5"><label class="<?= $labelClass ?>">Penulis <span class="text-red-500">*</span></label><input type="text" class="ref-penulis <?= $inputClass ?>" value="<?= htmlspecialchars($reference['penulis']) ?>" placeholder="Nama penulis"></div>
                  <div class="flex flex-col gap-1.5"><label class="<?= $labelClass ?>">Tahun <span class="text-red-500">*</span></label><input type="number" min="1000" max="9999" class="ref-tahun <?= $inputClass ?>" value="<?= htmlspecialchars($reference['tahun']) ?>" placeholder="Contoh: 2024"></div>
                  <div class="flex flex-col gap-1.5 md:col-span-2"><label class="<?= $labelClass ?>">DOI / Link (Opsional)</label><input type="url" class="ref-doi <?= $inputClass ?>" value="<?= htmlspecialchars($reference['doi']) ?>" placeholder="https://doi.org/... atau tautan jurnal (opsional)"></div>
                </div>
                <input type="hidden" name="sumber_referensi[]" class="reference-payload" value="">
              </div>
            <?php endforeach; ?>
          </div>
          <template id="reference-template-internasional">
            <div class="reference-card relative mb-4 rounded-xl border border-slate-200 bg-slate-50 p-4" data-ref-jenis="internasional">
              <button type="button" data-remove-reference class="reference-delete absolute right-3 top-3 inline-flex h-8 w-8 items-center justify-center rounded-lg text-red-500 transition-colors hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-200" aria-label="Hapus referensi internasional" title="Hapus referensi"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                  <polyline points="3 6 5 6 21 6" />
                  <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2" />
                  <line x1="10" y1="11" x2="10" y2="17" />
                  <line x1="14" y1="11" x2="14" y2="17" />
                </svg></button>
              <div class="grid grid-cols-1 gap-4 pr-8 md:grid-cols-2">
                <div class="flex flex-col gap-1.5 md:col-span-2"><label class="<?= $labelClass ?>">Judul Jurnal Internasional <span class="text-red-500">*</span></label><input type="text" class="ref-judul <?= $inputClass ?>" placeholder="Judul artikel jurnal internasional"></div>
                <div class="flex flex-col gap-1.5"><label class="<?= $labelClass ?>">Penulis <span class="text-red-500">*</span></label><input type="text" class="ref-penulis <?= $inputClass ?>" placeholder="Nama penulis"></div>
                <div class="flex flex-col gap-1.5"><label class="<?= $labelClass ?>">Tahun <span class="text-red-500">*</span></label><input type="number" min="1000" max="9999" class="ref-tahun <?= $inputClass ?>" placeholder="Contoh: 2024"></div>
                <div class="flex flex-col gap-1.5 md:col-span-2"><label class="<?= $labelClass ?>">DOI / Link (Opsional)</label><input type="url" class="ref-doi <?= $inputClass ?>" placeholder="https://doi.org/... atau tautan jurnal (opsional)"></div>
              </div>
              <input type="hidden" name="sumber_referensi[]" class="reference-payload" value="">
            </div>
          </template>
          <button id="add-reference-internasional" type="button" class="inline-flex items-center justify-center gap-2 rounded-lg border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-600 transition-colors hover:border-primary hover:bg-primary/5 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><span class="text-lg leading-none">+</span> Tambah Jurnal Internasional</button>
        </div>
      </section>

      <?php if (empty($groupContext)): ?>
        <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
          <div class="border-b border-slate-100 pb-4">
            <h2 class="text-base font-bold text-slate-800">Pilihan Dosen Pembimbing</h2>
            <p class="mt-1 text-xs text-slate-500">Pilih tiga dosen berdasarkan urutan prioritas.</p>
          </div>
          <div class="mt-5 grid grid-cols-1 gap-5 md:grid-cols-3">
            <?php for ($i = 0; $i < 3; $i++): ?>
              <div>
                <label for="pembimbing_<?= $i + 1 ?>" class="<?= $labelClass ?>">Pilihan <?= $i + 1 ?><?= $i === 0 ? ' (utama)' : '' ?></label>
                <?php if ($i === 0): ?>
                  <input type="hidden" id="pembimbing_1_locked" name="pembimbing_ids[]" value="" disabled>
                <?php endif; ?>
                <select id="pembimbing_<?= $i + 1 ?>" name="pembimbing_ids[]" data-advisor-select data-searchable="true" required class="<?= $inputClass ?>">
                  <option value="">Pilih dosen</option>
                  <?php foreach ($dosenOptions as $dosen): ?>
                    <?php
                    $namaGelar = trim((string) ($dosen['nama_gelar'] ?? $dosen['nama_lengkap'] ?? ''));
                    $terpakai = (int) ($dosen['bimbingan_terpakai'] ?? 0);
                    $kuota = (int) ($dosen['kuota_bimbingan'] ?? 0);
                    $isFull = !empty($dosen['is_full']);
                    $quotaText = $kuota > 0 ? "Kuota: {$terpakai}/{$kuota}" : "Bimbingan: {$terpakai}";
                    $sublabel = !empty($dosen['nidn']) ? 'NIDN: ' . $dosen['nidn'] : (!empty($dosen['nip']) ? 'NIP: ' . $dosen['nip'] : '');
                    ?>
                    <option value="<?= htmlspecialchars($dosen['id']) ?>" data-quota="<?= htmlspecialchars($quotaText) ?>" <?= $sublabel !== '' ? 'data-sublabel="' . htmlspecialchars($sublabel) . '"' : '' ?> <?= $isFull ? 'data-quota-full="1" disabled' : '' ?> <?= (!$isFull && ($oldAdvisors[$i] ?? '') === $dosen['id']) ? 'selected' : '' ?>><?= htmlspecialchars($namaGelar) ?></option>
                  <?php endforeach; ?>
                </select>
                <?php if ($i === 0): ?>
                  <p id="pembimbing_1_lock_note" class="mt-1.5 hidden text-xs font-medium text-primary">Pilihan 1 dikunci berdasarkan topik dosen yang dipilih.</p>
                <?php endif; ?>
              </div>
            <?php endfor; ?>
          </div>
        </section>
      <?php endif; ?>

      <div class="flex justify-end">
        <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-primary px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">Kirim Pengajuan</button>
      </div>
    </form>
  <?php endif; ?>
</div>

<script>
  (() => {
    const refGroups = [{
        key: 'nasional',
        list: document.getElementById('reference-list-nasional'),
        addBtn: document.getElementById('add-reference-nasional'),
        template: document.getElementById('reference-template-nasional'),
        badge: document.getElementById('ref-count-nasional'),
        min: 3,
        label: 'Jurnal Nasional',
      },
      {
        key: 'internasional',
        list: document.getElementById('reference-list-internasional'),
        addBtn: document.getElementById('add-reference-internasional'),
        template: document.getElementById('reference-template-internasional'),
        badge: document.getElementById('ref-count-internasional'),
        min: 2,
        label: 'Jurnal Internasional',
      },
    ];
    const refTabButtons = [...document.querySelectorAll('[data-ref-tab]')];
    const refTabPanels = {
      nasional: document.getElementById('tab-panel-ref-nasional'),
      internasional: document.getElementById('tab-panel-ref-internasional'),
    };
    const activateRefTab = (target) => {
      refTabButtons.forEach((b) => {
        const isActive = b.dataset.refTab === target;
        b.setAttribute('aria-selected', isActive ? 'true' : 'false');
        if (isActive) {
          b.classList.add('border-slate-200', 'bg-white', 'text-primary', '-mb-px', 'pb-3');
          b.classList.remove('border-transparent', 'bg-transparent', 'text-slate-500');
        } else {
          b.classList.remove('border-slate-200', 'bg-white', 'text-primary', '-mb-px', 'pb-3');
          b.classList.add('border-transparent', 'bg-transparent', 'text-slate-500');
        }
      });
      Object.keys(refTabPanels).forEach((key) => {
        refTabPanels[key]?.classList.toggle('hidden', key !== target);
      });
    };
    refTabButtons.forEach((btn) => {
      btn.addEventListener('click', () => activateRefTab(btn.dataset.refTab));
    });
    const members = document.getElementById('group-members');
    const addMember = document.getElementById('add-member');
    const form = document.getElementById('student-submission-form');
    const topic = document.getElementById('topik_dosen_id');
    const advisorSelects = [...document.querySelectorAll('[data-advisor-select]')];

    const updateRefCounter = (group) => {
      if (!group.list || !group.badge) return;
      const cards = [...group.list.querySelectorAll('.reference-card')];
      const filled = cards.filter((card) => {
        const j = card.querySelector('.ref-judul')?.value.trim() ?? '';
        const p = card.querySelector('.ref-penulis')?.value.trim() ?? '';
        const t = card.querySelector('.ref-tahun')?.value.trim() ?? '';
        return j !== '' && p !== '' && t !== '';
      }).length;
      group.badge.textContent = `${filled}/${group.min}`;
      const met = filled >= group.min;
      group.badge.classList.toggle('bg-emerald-100', met);
      group.badge.classList.toggle('text-emerald-800', met);
      group.badge.classList.toggle('bg-amber-100', !met);
      group.badge.classList.toggle('text-amber-800', !met);
    };

    const updateReferenceCards = (group) => {
      if (!group.list) return;
      const cards = [...group.list.querySelectorAll('.reference-card')];
      cards.forEach((card) => {
        const removeButton = card.querySelector('[data-remove-reference]');
        if (removeButton) {
          removeButton.classList.toggle('hidden', cards.length <= group.min);
        }
      });
      updateRefCounter(group);
    };

    refGroups.forEach((group) => {
      if (!group.list || !group.addBtn || !group.template) return;
      group.addBtn.addEventListener('click', () => {
        const card = group.template.content.firstElementChild.cloneNode(true);
        group.list.appendChild(card);
        updateReferenceCards(group);
        card.querySelector('.ref-judul')?.focus();
      });
      group.list.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-reference]');
        if (!button || group.list.querySelectorAll('.reference-card').length <= group.min) return;
        button.closest('.reference-card').remove();
        updateReferenceCards(group);
      });
      group.list.addEventListener('input', () => updateRefCounter(group));
      updateReferenceCards(group);
    });

    const modeTabButtons = [...document.querySelectorAll('[data-mode-tab]')];
    const modePanels = {
      individu: document.getElementById('tab-panel-individu'),
      kelompok: document.getElementById('tab-panel-kelompok'),
    };
    const syncMemberSelectState = (isGroupMode) => {
      if (!members) return;
      members.querySelectorAll('select[name="anggota_ids[]"]').forEach((select) => {
        select.disabled = !isGroupMode;
        select.dispatchEvent(new Event('change', { bubbles: true }));
      });
    };
    modeTabButtons.forEach((btn) => {
      btn.addEventListener('click', () => {
        const target = btn.dataset.modeTab;
        const isGroupMode = target === 'kelompok';
        modeTabButtons.forEach((b) => {
          const isActive = b.dataset.modeTab === target;
          b.setAttribute('aria-selected', isActive ? 'true' : 'false');
          if (isActive) {
            b.classList.add('border-slate-200', 'bg-white', 'text-primary', '-mb-px', 'pb-3');
            b.classList.remove('border-transparent', 'bg-transparent', 'text-slate-500');
          } else {
            b.classList.remove('border-slate-200', 'bg-white', 'text-primary', '-mb-px', 'pb-3');
            b.classList.add('border-transparent', 'bg-transparent', 'text-slate-500');
          }
        });
        Object.keys(modePanels).forEach((key) => {
          modePanels[key]?.classList.toggle('hidden', key !== target);
        });
        syncMemberSelectState(isGroupMode);
      });
    });

    if (addMember && members) {
      addMember.addEventListener('click', () => {
        const rows = members.querySelectorAll('.group-member-row');
        if (rows.length > 0) {
          const row = rows[0].cloneNode(true);
          row.querySelectorAll('.searchable-select-wrapper').forEach((el) => el.remove());
          const select = row.querySelector('select');
          if (select) {
            select.classList.remove('sr-only');
            delete select.dataset.searchableEnhanced;
            select.tabIndex = 0;
            select.disabled = false;
            select.value = '';
          }
          members.appendChild(row);
          if (select && typeof window.enhanceSearchableSelect === 'function') {
            window.enhanceSearchableSelect(select);
          }
        }
      });
      members.addEventListener('click', (event) => {
        const button = event.target.closest('[data-remove-member]');
        if (button) {
          const rows = members.querySelectorAll('.group-member-row');
          if (rows.length > 1) {
            button.closest('.group-member-row').remove();
          } else if (rows.length === 1) {
            const select = rows[0].querySelector('select');
            if (select) {
              select.value = '';
              select.dispatchEvent(new Event('change', { bubbles: true }));
            }
          }
        }
      });
    }

    const lockedFirstAdvisorInput = document.getElementById('pembimbing_1_locked');
    const lockedFirstAdvisorNote = document.getElementById('pembimbing_1_lock_note');

    const updateUniqueChoices = () => {
      const selected = advisorSelects.map((select) => select.value).filter(Boolean);
      advisorSelects.forEach((select) => [...select.options].forEach((option) => {
        const isQuotaFull = option.dataset.quotaFull === '1';
        option.disabled = option.value !== '' && (isQuotaFull || (selected.includes(option.value) && option.value !== select.value));
      }));
    };

    const updateTopicAdvisor = () => {
      const advisorId = topic?.selectedOptions[0]?.dataset.advisor || '';
      const firstSelect = advisorSelects[0];
      if (firstSelect) {
        if (advisorId !== '') {
          firstSelect.value = advisorId;
          firstSelect.disabled = true;
          if (lockedFirstAdvisorInput) {
            lockedFirstAdvisorInput.value = advisorId;
            lockedFirstAdvisorInput.disabled = false;
          }
          lockedFirstAdvisorNote?.classList.remove('hidden');
        } else {
          firstSelect.disabled = false;
          if (lockedFirstAdvisorInput) {
            lockedFirstAdvisorInput.value = '';
            lockedFirstAdvisorInput.disabled = true;
          }
          lockedFirstAdvisorNote?.classList.add('hidden');
        }
        firstSelect.dispatchEvent(new Event('change', {
          bubbles: true
        }));
      }
      advisorSelects.forEach((select, index) => {
        if (index > 0 && advisorId !== '' && select.value === advisorId) {
          select.value = '';
          select.dispatchEvent(new Event('change', {
            bubbles: true
          }));
        }
      });
      updateUniqueChoices();
    };

    advisorSelects.forEach((select) => select.addEventListener('change', updateUniqueChoices));
    topic?.addEventListener('change', updateTopicAdvisor);
    if (topic && topic.value) updateTopicAdvisor();
    else updateUniqueChoices();

    form?.addEventListener('submit', (event) => {
      const judulInput = form.querySelector('#judul');
      if (judulInput && !judulInput.value.trim()) {
        event.preventDefault();
        judulInput.focus();
        alert('Judul tugas akhir wajib diisi.');
        return;
      }

      const subJudulInput = form.querySelector('#sub_judul');
      if (subJudulInput && subJudulInput.hasAttribute('required') && !subJudulInput.value.trim()) {
        event.preventDefault();
        subJudulInput.focus();
        alert('Sub-judul wajib diisi untuk anggota kelompok.');
        return;
      }

      const abstrakInput = form.querySelector('#abstrak');
      if (abstrakInput && !abstrakInput.value.trim()) {
        event.preventDefault();
        abstrakInput.focus();
        alert('Abstrak wajib diisi.');
        return;
      }

      if (advisorSelects.length > 0) {
        if (advisorSelects.some((select) => !select.value)) {
          event.preventDefault();
          alert('Pilih tiga dosen pembimbing sesuai urutan prioritas.');
          return;
        }
        const chosenAdvisors = advisorSelects.map((s) => s.value);
        if (new Set(chosenAdvisors).size !== chosenAdvisors.length) {
          event.preventDefault();
          alert('Dosen pembimbing pilihan tidak boleh sama.');
          return;
        }
      }

      for (const group of refGroups) {
        const cards = [...(group.list?.querySelectorAll('.reference-card') ?? [])];
        if (cards.length < group.min) {
          event.preventDefault();
          activateRefTab(group.key);
          alert(`Referensi ${group.label} minimal ${group.min}.`);
          return;
        }
        for (const [index, card] of cards.entries()) {
          const jenis = card.dataset.refJenis || 'nasional';
          const judul = card.querySelector('.ref-judul')?.value.trim() ?? '';
          const penulis = card.querySelector('.ref-penulis')?.value.trim() ?? '';
          const tahun = card.querySelector('.ref-tahun')?.value.trim() ?? '';
          const doi = card.querySelector('.ref-doi')?.value.trim() ?? '';

          if (!judul) {
            event.preventDefault();
            activateRefTab(group.key);
            card.querySelector('.ref-judul')?.focus();
            alert(`Judul referensi ${group.label} ke-${index + 1} wajib diisi.`);
            return;
          }

          const payloadInput = card.querySelector('.reference-payload');
          if (payloadInput) {
            payloadInput.value = JSON.stringify({
              jenis,
              judul,
              penulis,
              tahun,
              doi
            });
          }
        }
      }
    });
  })();
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>