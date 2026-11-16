<?php
$page = 'penilaian-sempro';
$title = 'Penilaian Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$session = is_array($session ?? null) ? $session : [];
$members = is_array($session['members'] ?? null) ? $session['members'] : [];
$components = is_array($components ?? null) ? $components : [];
$isChair = (bool) ($isChair ?? false);
$isStarted = (bool) ($isStarted ?? false);
$isClosed = (bool) ($isClosed ?? false);
$canStart = (bool) ($canStart ?? false);
$viewDelaySeconds = max(0, (int) ($viewDelaySeconds ?? 10));
$previewRole = (string) ($previewRole ?? ($isChair ? 'ketua' : 'penguji'));
$isStudentPreview = $previewRole === 'mahasiswa';
$inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400';
$initialStatus = $isClosed ? 'Sesi Ditutup' : ($isStarted ? 'Sesi Sedang Berjalan' : 'Sesi Belum Dimulai');
$initialStatusClass = $isClosed || $isStarted
    ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
    : 'border-amber-200 bg-amber-50 text-amber-800';
$startLabel = $escape(($session['date'] ?? '') . ' ' . ($session['start'] ?? ''));
?>

<!-- Struktur: informasi sesi, navigasi peserta kelompok, rubrik per mahasiswa, dan ringkasan sticky. -->
<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <a href="<?= BASE_URL ?>/dosen/sempro/penjadwalan" class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-slate-600 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path><path d="M20 12H9"></path></svg>
        Kembali ke Jadwal Menguji Seminar Proposal
    </a>
    <header class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Seminar Proposal · Tahun Akademik <?= $escape($session['academic_year'] ?? '-') ?></p>
                <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Penilaian Seminar Proposal</h1>
                <p class="mt-1 text-sm font-semibold text-slate-700"><?= $escape($session['title'] ?? '-') ?></p>
                <div class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
                    <span>ID Jadwal <strong class="font-semibold text-slate-700"><?= $escape($session['id'] ?? '-') ?></strong></span>
                    <span><?= count($members) ?> mahasiswa dalam sesi kelompok</span>
                </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center xl:flex-col xl:items-end">
                <span id="session-status" class="inline-flex items-center justify-center rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $initialStatusClass ?>" role="status" aria-live="polite"><?= $initialStatus ?></span>
                <div class="text-sm text-slate-600 sm:text-right">
                    <p><span class="font-semibold text-slate-700">Jadwal:</span> <?= $escape($session['date'] ?? '-') ?> · <?= $escape($session['start'] ?? '-') ?>–<?= $escape($session['end'] ?? '-') ?> WIB</p>
                    <p><span class="font-semibold text-slate-700">Lokasi:</span> <?= $escape($session['room'] ?? '-') ?></p>
                    <p class="mt-1 text-xs text-slate-500">Peran preview: <?= $isChair ? 'Penguji 1 · Ketua' : ($isStudentPreview ? 'Mahasiswa' : 'Anggota Penguji') ?></p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="<?= BASE_URL ?>/penilaian-sempro?preview_role=ketua" class="inline-flex items-center justify-center rounded-lg border px-3 py-2 text-xs font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-primary/40 <?= $isChair ? 'border-primary bg-primary/5 text-primary' : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50' ?>" <?= $isChair ? 'aria-current="page"' : '' ?>>Preview Ketua</a>
                    <a href="<?= BASE_URL ?>/penilaian-sempro?preview_role=penguji" class="inline-flex items-center justify-center rounded-lg border px-3 py-2 text-xs font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-primary/40 <?= $previewRole === 'penguji' ? 'border-primary bg-primary/5 text-primary' : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50' ?>" <?= $previewRole === 'penguji' ? 'aria-current="page"' : '' ?>>Preview Penguji</a>
                    <a href="<?= BASE_URL ?>/penilaian-sempro?preview_role=mahasiswa" class="inline-flex items-center justify-center rounded-lg border px-3 py-2 text-xs font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-primary/40 <?= $isStudentPreview ? 'border-primary bg-primary/5 text-primary' : 'border-slate-300 bg-white text-slate-600 hover:bg-slate-50' ?>" <?= $isStudentPreview ? 'aria-current="page"' : '' ?>>Preview Mahasiswa</a>
                    <button type="button" id="reset-preview" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-3 py-2 text-xs font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/40">Reset Preview</button>
                </div>
                <?php if ($isChair && !$isStarted && !$isClosed): ?>
                    <button id="start-session" type="button" <?= $canStart ? '' : 'disabled' ?> class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600 disabled:shadow-none disabled:hover:bg-slate-300">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg>
                        Mulai Sesi Penilaian
                    </button>
                    <p id="start-help" class="text-xs text-slate-500" <?= $canStart ? 'hidden' : '' ?>>Sesi dapat dimulai pada <?= $startLabel ?> WIB.</p>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <?php if (!$isChair): ?>
        <div class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900" role="status">
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-8-4a1 1 0 100 2 1 1 0 000-2zm-1 4a1 1 0 000 2h.5v2a1 1 0 002 0v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
            <p><?= $isStudentPreview ? 'Hasil seminar hanya tersedia setelah Ketua Penguji menutup sesi.' : 'Hanya Ketua Penguji yang dapat memulai dan menutup sesi, mengisi nilai, serta menulis catatan revisi. Dalam preview ini, nilai ditampilkan kepada penguji lain ' . $viewDelaySeconds . ' detik setelah sesi ditutup.' ?></p>
        </div>
    <?php endif; ?>

    <?php if (count($members) > 1): ?>
        <nav class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-label="Pilih mahasiswa yang dinilai">
            <div class="mb-3">
                <h2 class="text-sm font-bold text-slate-800">Penilaian Per Mahasiswa</h2>
                <p class="mt-1 text-xs text-slate-500">Seminar dilakukan bersama, tetapi nilai dan catatan disimpan terpisah untuk setiap mahasiswa.</p>
            </div>
            <div class="flex flex-wrap gap-2" role="tablist">
                <?php foreach ($members as $index => $member): ?>
                    <button id="member-tab-<?= $index ?>" type="button" role="tab" aria-controls="member-panel-<?= $index ?>" aria-selected="<?= $index === 0 ? 'true' : 'false' ?>" data-member-tab="<?= $index ?>" class="rounded-lg border px-4 py-2 text-left text-sm font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-primary/40 <?= $index === 0 ? 'border-primary bg-primary/5 text-primary' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' ?>">
                        <?= $escape($member['name'] ?? '-') ?><span class="mt-0.5 block text-xs font-normal text-slate-500">NIM <?= $escape($member['nim'] ?? '-') ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </nav>
    <?php endif; ?>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <section class="space-y-6 lg:col-span-2" aria-labelledby="rubric-heading">
            <?php foreach ($members as $memberIndex => $member): ?>
                <div id="member-panel-<?= $memberIndex ?>" role="tabpanel" aria-labelledby="member-tab-<?= $memberIndex ?>" data-member-panel="<?= $memberIndex ?>" data-prior-guidance="<?= (int) ($member['bimbingan_sebelum'] ?? 5) ?>" class="space-y-6 <?= $memberIndex === 0 ? '' : 'hidden' ?>">
                    <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-label="Informasi mahasiswa">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mahasiswa <?= count($members) > 1 ? '· ' . ($memberIndex + 1) . ' dari ' . count($members) : '' ?></p>
                                <h2 class="mt-1 text-lg font-bold text-slate-800"><?= $escape($member['name'] ?? '-') ?></h2>
                                <p class="mt-1 text-sm text-slate-500">NIM <?= $escape($member['nim'] ?? '-') ?> <span class="px-1">·</span> <?= $escape($member['class'] ?? '-') ?></p>
                            </div>
                            <div class="rounded-lg border border-slate-200 bg-slate-50 px-3 py-2 text-sm text-slate-600">
                                Bimbingan sebelum seminar: <strong class="text-slate-800"><?= (int) ($member['bimbingan_sebelum'] ?? 5) ?> kali</strong>
                            </div>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="rubric-heading-<?= $memberIndex ?>">
                        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                            <h2 id="rubric-heading-<?= $memberIndex ?>" class="text-base font-bold text-slate-800">Form Penilaian & Rubrik</h2>
                            <p class="mt-1 text-sm text-slate-500">Nilai akhir adalah total dari <?= count($components) ?> komponen, masing-masing bernilai 0–100. Maksimum <?= (int) ($session['max_score'] ?? 500) ?>.</p>
                        </div>
                        <div class="divide-y divide-slate-100">
                            <?php foreach ($components as $componentIndex => $component): ?>
                                <?php $componentId = preg_replace('/[^a-zA-Z0-9_-]/', '-', (string) ($component['id'] ?? $componentIndex)); ?>
                                <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                                    <div class="min-w-0 flex-1">
                                        <div class="flex items-center gap-2">
                                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-600"><?= $componentIndex + 1 ?></span>
                                            <h3 class="text-sm font-semibold text-slate-800"><?= $escape($component['name'] ?? '-') ?></h3>
                                        </div>
                                        <p class="mt-1.5 pl-9 text-xs leading-relaxed text-slate-500"><?= $escape($component['description'] ?? '') ?></p>
                                    </div>
                                    <div class="w-full sm:w-36">
                                        <label for="score-<?= $memberIndex ?>-<?= $componentId ?>" class="mb-1 block text-xs font-semibold text-slate-600">Nilai (0–100)</label>
                                        <input id="score-<?= $memberIndex ?>-<?= $componentId ?>" name="scores[<?= $escape($member['id'] ?? $memberIndex) ?>][<?= $componentId ?>]" type="number" min="0" max="100" step="1" inputmode="numeric" placeholder="0–100" value="<?= $escape($member['scores'][$component['id'] ?? ''] ?? '') ?>" data-score-input class="<?= $inputClass ?>" <?= (!$isChair || !$isStarted || $isClosed) ? 'disabled' : '' ?>>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="revision-heading-<?= $memberIndex ?>">
                        <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                            <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <h2 id="revision-heading-<?= $memberIndex ?>" class="text-base font-bold text-slate-800">Catatan Revisi</h2>
                                    <p class="mt-1 text-sm text-slate-500">Catatan disimpan terpisah untuk mahasiswa ini.</p>
                                </div>
                                <span class="inline-flex self-start rounded-lg border border-primary/20 bg-primary/5 px-2.5 py-1 text-xs font-semibold text-primary">Khusus Ketua Penguji</span>
                            </div>
                        </div>
                        <div class="p-5 sm:p-6">
                            <label for="revision-<?= $memberIndex ?>" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">Arahan revisi</label>
                            <textarea id="revision-<?= $memberIndex ?>" name="revision[<?= $escape($member['id'] ?? $memberIndex) ?>]" rows="4" placeholder="Tuliskan catatan revisi untuk mahasiswa ini..." data-chair-note class="<?= $inputClass ?> resize-y" <?= (!$isChair || !$isStarted || $isClosed) ? 'disabled' : '' ?>><?= $escape($member['revision'] ?? '') ?></textarea>
                            <p class="mt-2 text-xs text-slate-500"><?= $isChair ? 'Dapat diisi Ketua Penguji setelah sesi dimulai.' : 'Hanya dapat diisi oleh Ketua Penguji.' ?></p>
                        </div>
                    </section>
                </div>
            <?php endforeach; ?>
        </section>

        <aside class="lg:sticky lg:top-6" aria-labelledby="summary-heading">
            <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 id="summary-heading" class="text-base font-bold text-slate-800">Ringkasan Nilai</h2>
                    <p id="summary-member" class="mt-1 text-sm text-slate-500"><?= $escape($members[0]['name'] ?? 'Mahasiswa') ?></p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 text-center">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Nilai</p>
                    <p class="mt-2 text-4xl font-bold tracking-tight text-slate-800"><span id="total-score" aria-live="polite">0</span><span class="ml-1 text-base font-semibold text-slate-400">/ <?= (int) ($session['max_score'] ?? 500) ?></span></p>
                    <p id="score-progress" class="mt-2 text-xs text-slate-500">0 dari <?= count($components) ?> komponen sudah dinilai.</p>
                    <p id="pass-preview" class="mt-2 text-xs font-semibold text-slate-600" role="status">Nilai sementara akan ditampilkan setelah semua komponen dinilai.</p>
                </div>

                <div class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-8-4a1 1 0 100 2 1 1 0 000-2zm-1 4a1 1 0 000 2h.5v2a1 1 0 002 0v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <p class="text-sm leading-relaxed text-blue-900">Nilai minimum kelulusan: <strong><?= (int) ($session['minimum_score'] ?? 400) ?> dari <?= (int) ($session['max_score'] ?? 500) ?></strong></p>
                </div>

                <div id="session-notice" class="rounded-xl border border-slate-200 bg-white p-4 text-xs leading-relaxed text-slate-500" role="status">
                    <?= $isClosed ? 'Sesi telah ditutup. Hasil akhir tersedia untuk mahasiswa.' : ($isStarted ? 'Sesi aktif. Penilaian dilakukan per mahasiswa.' : 'Sesi penilaian hanya dapat dimulai oleh Ketua Penguji pada waktu jadwal dimulai.') ?>
                </div>

                <div id="final-results" class="hidden space-y-2" aria-live="polite"></div>
                <?php if ($isChair && !$isClosed): ?>
                    <button id="submit-session" type="button" <?= $isStarted ? '' : 'disabled' ?> class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600 disabled:shadow-none disabled:hover:bg-slate-300">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg>
                        Tutup Sesi & Kirim Hasil
                    </button>
                <?php endif; ?>
                <p id="submit-feedback" class="hidden text-xs font-medium text-emerald-700" role="status">Mockup: hasil dikirim setelah sesi ditutup.</p>
            </section>
        </aside>
    </div>
</main>

<script>
  (function () {
    var isChair = <?= $isChair ? 'true' : 'false' ?>;
    var canStart = <?= $canStart ? 'true' : 'false' ?>;
    var sessionStarted = <?= $isStarted ? 'true' : 'false' ?>;
    var sessionClosed = <?= $isClosed ? 'true' : 'false' ?>;
    var minimumScore = <?= (int) ($session['minimum_score'] ?? 400) ?>;
    var maxScore = <?= (int) ($session['max_score'] ?? 500) ?>;
    var viewDelaySeconds = <?= $viewDelaySeconds ?>;
    var previewRole = <?= json_encode($previewRole, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var isStudentPreview = <?= $isStudentPreview ? 'true' : 'false' ?>;
    var storageKey = 'spirit-sempro-preview-' + <?= json_encode((string) ($session['id'] ?? 'session'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var memberPanels = Array.from(document.querySelectorAll('[data-member-panel]'));
    var memberTabs = Array.from(document.querySelectorAll('[data-member-tab]'));
    var scoreOutput = document.getElementById('total-score');
    var progressOutput = document.getElementById('score-progress');
    var summaryMember = document.getElementById('summary-member');
    var statusBadge = document.getElementById('session-status');
    var startButton = document.getElementById('start-session');
    var submitButton = document.getElementById('submit-session');
    var notice = document.getElementById('session-notice');
    var finalResults = document.getElementById('final-results');
    var passPreview = document.getElementById('pass-preview');
    var resetPreviewButton = document.getElementById('reset-preview');
    var resultsTimer = null;

    function readSavedState() {
      try {
        var saved = JSON.parse(window.localStorage.getItem(storageKey) || 'null');
        return saved && typeof saved === 'object' ? saved : null;
      } catch (error) {
        return null;
      }
    }

    if (resetPreviewButton) {
      resetPreviewButton.addEventListener('click', function () {
        try { window.localStorage.removeItem(storageKey); } catch (error) { /* Tidak ada state server yang diubah. */ }
        window.location.href = window.location.pathname + '?preview_role=' + encodeURIComponent(previewRole);
      });
    }

    function saveDraft() {
      if (!isChair || sessionClosed) return;
      var previousState = readSavedState() || {};
      var state = { scores: {}, revisions: {}, started: sessionStarted, closedAt: previousState.closedAt || null };
      memberPanels.forEach(function (panel) {
        var memberId = panel.getAttribute('data-member-panel');
        state.scores[memberId] = Array.from(panel.querySelectorAll('[data-score-input]')).map(function (input) { return input.value; });
        var note = panel.querySelector('[data-chair-note]');
        state.revisions[memberId] = note ? note.value : '';
      });
      try {
        window.localStorage.setItem(storageKey, JSON.stringify(state));
      } catch (error) {
        notice.textContent = 'Browser tidak mengizinkan penyimpanan draft lokal. Nilai tetap tersedia selama halaman ini terbuka.';
      }
    }

    function restoreDraft() {
      var state = readSavedState();
      if (!state) return;
      sessionStarted = Boolean(state.started || state.closedAt);
      sessionClosed = Boolean(state.closedAt);
      if (!isChair) {
        statusBadge.textContent = sessionClosed ? 'Sesi Ditutup' : (sessionStarted ? 'Sesi Sedang Berjalan' : 'Sesi Belum Dimulai');
        if (sessionStarted) statusBadge.classList.remove('border-amber-200', 'bg-amber-50', 'text-amber-800');
        if (sessionStarted) statusBadge.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-800');
        if (sessionClosed && state.scores) {
          memberPanels.forEach(function (panel) {
            var values = state.scores[panel.getAttribute('data-member-panel')];
            if (Array.isArray(values)) {
              Array.from(panel.querySelectorAll('[data-score-input]')).forEach(function (input, index) {
                if (typeof values[index] === 'string') input.value = values[index];
              });
            }
            if (isStudentPreview) {
              var revision = panel.querySelector('[data-chair-note]');
              var note = state.revisions && state.revisions[panel.getAttribute('data-member-panel')];
              if (revision && typeof note === 'string') revision.value = note;
            }
          });
        }
        return;
      }
      memberPanels.forEach(function (panel) {
        var memberId = panel.getAttribute('data-member-panel');
        var values = state.scores && state.scores[memberId];
        if (Array.isArray(values)) {
          Array.from(panel.querySelectorAll('[data-score-input]')).forEach(function (input, index) {
            if (typeof values[index] === 'string') input.value = values[index];
          });
        }
        var note = panel.querySelector('[data-chair-note]');
        if (note && state.revisions && typeof state.revisions[memberId] === 'string') note.value = state.revisions[memberId];
      });
      if (sessionStarted) {
        statusBadge.textContent = sessionClosed ? 'Sesi Ditutup' : 'Sesi Sedang Berjalan';
        statusBadge.classList.remove('border-amber-200', 'bg-amber-50', 'text-amber-800');
        statusBadge.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-800');
        if (startButton) startButton.remove();
        var startHelp = document.getElementById('start-help');
        if (startHelp) startHelp.remove();
      }
      if (sessionClosed) {
        document.querySelectorAll('[data-score-input], [data-chair-note]').forEach(function (input) { input.disabled = true; });
        if (submitButton) submitButton.remove();
          notice.textContent = isStudentPreview
            ? 'Hasil akhir seminar telah tersedia setelah sesi ditutup.'
            : 'Sesi ditutup. Hasil akhir preview tersedia.';
      }
    }

    function showResults() {
      if (!sessionClosed || !finalResults) return;
      var state = readSavedState();
      var elapsed = state && state.closedAt ? Math.floor((Date.now() - state.closedAt) / 1000) : 0;
      if (previewRole === 'penguji' && elapsed < viewDelaySeconds) {
        var remaining = viewDelaySeconds - elapsed;
        notice.textContent = 'Hasil belum tersedia untuk penguji lain. Nilai akan terbuka dalam ' + remaining + ' detik.';
        finalResults.classList.remove('hidden');
        finalResults.innerHTML = '';
        var waitCard = document.createElement('div');
        waitCard.className = 'rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm text-slate-600';
        waitCard.textContent = 'Penilaian Ketua Penguji sedang menunggu jeda publikasi.';
        finalResults.appendChild(waitCard);
        if (resultsTimer) window.clearTimeout(resultsTimer);
        resultsTimer = window.setTimeout(showResults, 1000);
        return;
      }

      finalResults.classList.remove('hidden');
      finalResults.innerHTML = '';
      memberPanels.forEach(function (panel) {
        var memberName = panel.querySelector('h2') ? panel.querySelector('h2').textContent : 'Mahasiswa';
        var result = calculatePanel(panel);
        var accepted = result.count === result.max && result.total >= minimumScore;
        var row = document.createElement('div');
        row.className = 'rounded-lg border border-slate-200 bg-slate-50 p-3 text-sm';
        var label = document.createElement('p');
        label.className = 'font-semibold text-slate-800';
        label.textContent = memberName + ': ' + result.total + ' / ' + maxScore;
        var outcome = document.createElement('p');
        outcome.className = 'mt-1 text-xs font-semibold ' + (accepted ? 'text-emerald-700' : 'text-red-700');
        if (accepted) {
          outcome.textContent = 'Diterima · lanjut ke Revisi Proposal';
        } else {
          var priorGuidance = Number(panel.getAttribute('data-prior-guidance') || 0);
          outcome.textContent = 'Tidak Diterima · lanjutkan bimbingan sampai ' + (priorGuidance + 1) + ' kali total; riwayat ' + priorGuidance + ' kali sebelumnya tetap dihitung.';
        }
        row.appendChild(label);
        row.appendChild(outcome);
        if (isChair || isStudentPreview) {
          var note = panel.querySelector('[data-chair-note]');
          if (note && note.value.trim()) {
            var revision = document.createElement('p');
            revision.className = 'mt-2 border-t border-slate-200 pt-2 text-xs leading-relaxed text-slate-600';
            revision.textContent = 'Catatan revisi: ' + note.value.trim();
            row.appendChild(revision);
          }
        }
        finalResults.appendChild(row);
      });
    }

    function activePanel() {
      return memberPanels.find(function (panel) { return !panel.classList.contains('hidden'); }) || memberPanels[0];
    }

    function calculatePanel(panel) {
      var inputs = Array.from(panel.querySelectorAll('[data-score-input]'));
      var values = inputs.map(function (input) {
        if (input.value.trim() === '') return null;
        var value = Number(input.value);
        return Number.isFinite(value) && value >= 0 && value <= 100 ? value : null;
      });
      var total = values.reduce(function (sum, value) { return sum + (value === null ? 0 : value); }, 0);
      var count = values.filter(function (value) { return value !== null; }).length;
      return { total: total, count: count, max: inputs.length };
    }

    function updateSummary() {
      var panel = activePanel();
      if (!panel) return;
      var result = calculatePanel(panel);
      scoreOutput.textContent = String(result.total);
      progressOutput.textContent = result.count + ' dari ' + result.max + ' komponen sudah dinilai.';
      if (passPreview) {
        passPreview.textContent = result.count === result.max
          ? (result.total >= minimumScore ? 'Memenuhi nilai minimum kelulusan.' : 'Belum memenuhi nilai minimum kelulusan.')
          : 'Nilai sementara akan ditampilkan setelah semua komponen dinilai.';
      }
      var heading = panel.querySelector('h2');
      if (heading) summaryMember.textContent = heading.textContent;
    }

    function enableChairInputs() {
      if (!isChair || !sessionStarted || sessionClosed) return;
      document.querySelectorAll('[data-score-input], [data-chair-note]').forEach(function (input) {
        input.disabled = false;
      });
      if (submitButton) submitButton.disabled = false;
    }

    memberTabs.forEach(function (tab) {
      tab.addEventListener('click', function () {
        var selected = tab.getAttribute('data-member-tab');
        memberPanels.forEach(function (panel) {
          var active = panel.getAttribute('data-member-panel') === selected;
          panel.classList.toggle('hidden', !active);
        });
        memberTabs.forEach(function (item) {
          var active = item === tab;
          item.setAttribute('aria-selected', active ? 'true' : 'false');
          item.classList.toggle('border-primary', active);
          item.classList.toggle('bg-primary/5', active);
          item.classList.toggle('text-primary', active);
          item.classList.toggle('border-slate-200', !active);
          item.classList.toggle('bg-white', !active);
          item.classList.toggle('text-slate-600', !active);
        });
        updateSummary();
      });
    });

    document.querySelectorAll('[data-score-input]').forEach(function (input) {
      input.addEventListener('input', function () { updateSummary(); saveDraft(); });
      input.addEventListener('change', function () { updateSummary(); saveDraft(); });
    });
    document.querySelectorAll('[data-chair-note]').forEach(function (input) {
      input.addEventListener('input', saveDraft);
      input.addEventListener('change', saveDraft);
    });

    if (startButton) {
      startButton.addEventListener('click', function () {
        if (!isChair || !canStart || sessionStarted || sessionClosed) return;
        sessionStarted = true;
        statusBadge.textContent = 'Sesi Sedang Berjalan';
        statusBadge.classList.remove('border-amber-200', 'bg-amber-50', 'text-amber-800');
        statusBadge.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-800');
        startButton.remove();
        var startHelp = document.getElementById('start-help');
        if (startHelp) startHelp.remove();
        notice.textContent = 'Sesi aktif. Isi nilai dan catatan revisi untuk setiap mahasiswa secara terpisah.';
        enableChairInputs();
        saveDraft();
      });
    }

    if (submitButton) {
      submitButton.addEventListener('click', function () {
        if (!isChair || !sessionStarted || sessionClosed) return;
        var invalidMember = memberPanels.find(function (panel) {
          var result = calculatePanel(panel);
          var inputsValid = Array.from(panel.querySelectorAll('[data-score-input]')).every(function (input) {
            var value = Number(input.value);
            return input.value.trim() !== '' && Number.isFinite(value) && value >= 0 && value <= 100;
          });
          return result.count !== result.max || !inputsValid;
        });
        if (invalidMember) {
          notice.textContent = 'Lengkapi seluruh komponen penilaian untuk setiap mahasiswa sebelum menutup sesi.';
          notice.classList.add('border-amber-200', 'bg-amber-50', 'text-amber-900');
          invalidMember.querySelector('[data-score-input]:invalid, [data-score-input][value=""]')?.focus();
          return;
        }

        sessionClosed = true;
        statusBadge.textContent = 'Sesi Ditutup';
        submitButton.remove();
        notice.classList.remove('border-amber-200', 'bg-amber-50', 'text-amber-900');
          notice.textContent = isStudentPreview
            ? 'Hasil seminar sudah tersedia setelah sesi ditutup oleh Ketua Penguji (simulasi preview).'
            : 'Sesi ditutup oleh Ketua Penguji. Hasil akhir setiap mahasiswa telah dikirim (simulasi preview).';
        document.querySelectorAll('[data-score-input], [data-chair-note]').forEach(function (input) { input.disabled = true; });
        var saved = readSavedState() || { scores: {}, revisions: {} };
        saved.closedAt = Date.now();
        saved.started = true;
        try { window.localStorage.setItem(storageKey, JSON.stringify(saved)); } catch (error) { /* Preview masih dapat menampilkan hasil pada halaman aktif. */ }
        if (previewRole === 'ketua') showResults();
      });
    }

    restoreDraft();
    enableChairInputs();
    updateSummary();
    if (sessionClosed) showResults();
  })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
