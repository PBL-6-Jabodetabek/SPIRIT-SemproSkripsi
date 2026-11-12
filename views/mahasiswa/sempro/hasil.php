<?php
$page = 'hasil-sempro';
$title = 'Hasil Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$result = is_array($result ?? null) ? $result : [];
$members = is_array($members ?? null) ? $members : [];
$selectedMemberId = (string) ($selectedMemberId ?? ($result['id'] ?? ''));
$sessionId = (string) ($sessionId ?? 'JDL-SEM-2026-1102');
$scores = is_array($result['scores'] ?? null) ? $result['scores'] : [];
$sessionClosed = (bool) ($sessionClosed ?? false);
$accepted = ($result['status'] ?? '') === 'Diterima';
$statusClass = $accepted ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800';
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="rounded-2xl border border-slate-200 bg-gradient-to-r from-primary to-primaryhover p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 lg:flex-row lg:items-start lg:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-white/75">Seminar Proposal · Tahun Akademik <?= $escape($result['academic_year'] ?? '-') ?></p>
                <h1 class="mt-2 text-xl font-bold tracking-tight text-white sm:text-2xl"><?= $escape($result['student'] ?? '-') ?></h1>
                <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-white/80"><span>NIM <?= $escape($result['nim'] ?? '-') ?></span><span><?= $escape($result['class'] ?? '-') ?></span></div>
                <div class="mt-4 max-w-3xl"><p class="text-xs font-semibold uppercase tracking-wider text-white/75">Judul Topik</p><p class="mt-1 text-sm font-medium leading-relaxed text-white"><?= $escape($result['topic'] ?? '-') ?></p></div>
            </div>
            <div class="flex shrink-0 flex-col gap-3 lg:items-end">
                <?php if ($sessionClosed): ?>
                    <span id="result-status-top" class="inline-flex items-center rounded-lg border px-3 py-1.5 text-xs font-semibold <?= $statusClass ?>" role="status"><?= $escape($result['status'] ?? '-') ?></span>
                <?php else: ?>
                    <span id="result-status-top" class="inline-flex items-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800" role="status">Hasil Belum Diumumkan</span>
                <?php endif; ?>
                <div class="text-sm text-white/85 lg:text-right"><p><span class="font-semibold text-white">Jadwal:</span> <?= $escape($result['date'] ?? '-') ?> · <?= $escape($result['time'] ?? '-') ?></p><p><span class="font-semibold text-white">Lokasi:</span> <?= $escape($result['location'] ?? '-') ?></p></div>
            </div>
        </div>
    </header>

    <?php if (count($members) > 1): ?>
        <nav class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5" aria-label="Pilih hasil anggota kelompok">
            <div class="mb-3"><h2 class="text-sm font-bold text-slate-800">Hasil Seminar Anggota Kelompok</h2><p class="mt-1 text-xs text-slate-500">Penilaian dan status kelulusan ditentukan per mahasiswa.</p></div>
            <div class="flex flex-wrap gap-2">
                <?php foreach ($members as $member): ?>
                    <?php $memberUrl = BASE_URL . '/hasil-sempro?mahasiswa=' . rawurlencode((string) $member['id']) . '&preview_status=' . ($sessionClosed ? 'ditutup' : 'menunggu'); ?>
                    <a href="<?= $memberUrl ?>" class="rounded-lg border px-4 py-2 text-sm font-semibold transition-colors focus:outline-none focus:ring-2 focus:ring-primary/40 <?= $member['id'] === $selectedMemberId ? 'border-primary bg-primary/5 text-primary' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' ?>" <?= $member['id'] === $selectedMemberId ? 'aria-current="page"' : '' ?>><?= $escape($member['student']) ?><span class="mt-0.5 block text-xs font-normal text-slate-500">NIM <?= $escape($member['nim']) ?></span></a>
                <?php endforeach; ?>
            </div>
        </nav>
    <?php endif; ?>

    <section id="waiting-state" class="flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900 shadow-sm <?= $sessionClosed ? 'hidden' : '' ?>" role="status" aria-live="polite">
        <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11a.75.75 0 00-1.5 0v4a.75.75 0 001.5 0V7zm-.75 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"></path></svg>
        <div><h2 class="font-semibold">Hasil seminar belum tersedia</h2><p class="mt-1 leading-relaxed">Nilai dan status kelulusan akan ditampilkan setelah Ketua Penguji menutup sesi penilaian.</p></div>
    </section>

    <div id="published-result" class="space-y-6 <?= $sessionClosed ? '' : 'hidden' ?>">
        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="score-heading">
            <div class="flex flex-col gap-2 border-b border-slate-200 pb-4 sm:flex-row sm:items-end sm:justify-between">
                <div><h2 id="score-heading" class="text-base font-bold text-slate-800">Rincian Penilaian</h2><p class="mt-1 text-sm text-slate-500">Nilai akhir merupakan jumlah nilai dari seluruh komponen.</p></div>
                <p class="text-xs font-medium text-slate-500">Nilai minimum kelulusan: <?= (int) ($result['minimum_score'] ?? 400) ?> / 500</p>
            </div>
            <div class="mt-2 divide-y divide-slate-200">
                <?php foreach ($scores as $index => $score): ?>
                    <div class="flex items-center justify-between gap-4 py-3"><span class="text-sm font-medium text-slate-700"><?= $escape($score['name'] ?? '-') ?></span><span class="text-sm font-bold tabular-nums text-slate-800"><span data-rubric-score><?= (int) ($score['score'] ?? 0) ?></span> <span class="font-normal text-slate-500">/ 100</span></span></div>
                <?php endforeach; ?>
            </div>
            <div class="mt-1 flex flex-col gap-3 border-t border-slate-300 pt-4 sm:flex-row sm:items-center sm:justify-between">
                <div><p class="text-sm font-bold text-slate-800">Total Nilai</p><p class="mt-1 text-xs text-slate-500">Maksimum <?= count($scores) * 100 ?> dari <?= count($scores) ?> komponen</p></div>
                <p class="text-3xl font-bold tabular-nums text-slate-900"><span id="result-total"><?= (int) ($result['total'] ?? 0) ?></span><span class="ml-1 text-base font-semibold text-slate-400">/ 500</span></p>
            </div>
            <div class="mt-4 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-center sm:justify-between"><p class="text-sm font-semibold text-slate-800">Status Kelulusan</p><span id="result-status" class="inline-flex self-start rounded-lg border px-3 py-1.5 text-sm font-semibold <?= $statusClass ?>" role="status"><?= $escape($result['status'] ?? '-') ?></span></div>
        </section>

        <section id="revision-card" class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 <?= empty($result['revision']) ? 'hidden' : '' ?>" aria-labelledby="revision-heading">
            <div class="border-b border-slate-200 pb-4"><h2 id="revision-heading" class="text-base font-bold text-slate-800">Catatan Revisi</h2><p class="mt-1 text-sm text-slate-500">Arahan dari Ketua Penguji setelah sesi seminar ditutup.</p></div>
            <article class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                <div class="flex items-start gap-3"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-primary/10 text-xs font-bold text-primary" aria-hidden="true">BW</span><div class="min-w-0"><p class="text-sm font-semibold text-slate-800"><?= $escape($result['reviewer'] ?? '-') ?></p><p class="text-xs text-slate-500"><?= $escape($result['reviewer_role'] ?? 'Penguji') ?></p></div></div>
                <p id="revision-text" class="mt-3 text-sm leading-relaxed text-slate-700"><?= $escape($result['revision'] ?? '') ?></p>
            </article>
        </section>

        <div id="accepted-message" class="flex items-start gap-3 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm text-emerald-900 <?= $accepted ? '' : 'hidden' ?>" role="status">
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"></path></svg><p>Seminar proposal diterima. Silakan lanjutkan ke tahap Revisi Proposal sesuai catatan penguji.</p>
        </div>
        <div id="rejected-message" class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-900 <?= !$accepted ? '' : 'hidden' ?>" role="status">
            <svg class="mt-0.5 h-5 w-5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-10.293-1.414-1.414L10 8.586 7.707 6.293 6.293 7.707 8.586 10l-2.293 2.293 1.414 1.414L10 11.414l2.293 2.293 1.414-1.414L11.414 10z" clip-rule="evenodd"></path></svg>
            <div><p>Seminar proposal belum mencapai nilai minimum. Proses kembali ke bimbingan; riwayat sebelumnya tetap dihitung.</p><p class="mt-1">Target bimbingan: <strong id="guidance-target"><?= (int) ($result['guidance_before'] ?? 0) + 1 ?> kali total</strong>, jadi perlu satu bimbingan tambahan.</p><a href="<?= BASE_URL ?>/mahasiswa/sempro/bimbingan" class="mt-2 inline-flex font-semibold underline decoration-red-300 underline-offset-2 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-400">Buka Bimbingan Sempro</a></div>
        </div>
    </div>
</main>

<script>
  (function () {
    var storageKey = 'spirit-sempro-preview-' + <?= json_encode($sessionId, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var memberIndex = <?= json_encode((string) ($result['storage_index'] ?? '0'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;
    var forceWaiting = <?= $sessionClosed ? 'false' : 'true' ?>;
    var published = document.getElementById('published-result');
    var waiting = document.getElementById('waiting-state');
    if (!published) return;

    try {
      var state = JSON.parse(window.localStorage.getItem(storageKey) || 'null');
      if (forceWaiting) return;
      if (!state || !state.started) return;
      if (!state.closedAt) {
        published.classList.add('hidden');
        waiting.classList.remove('hidden');
        var topStatus = document.getElementById('result-status-top');
        if (topStatus) {
          topStatus.textContent = 'Hasil Belum Diumumkan';
          topStatus.classList.remove('border-emerald-200', 'bg-emerald-50', 'text-emerald-800', 'border-red-200', 'bg-red-50', 'text-red-800');
          topStatus.classList.add('border-amber-200', 'bg-amber-50', 'text-amber-800');
        }
        return;
      }

      var memberScores = state.scores && state.scores[memberIndex];
      var scoreElements = Array.from(document.querySelectorAll('[data-rubric-score]'));
      if (!Array.isArray(memberScores) || memberScores.length !== scoreElements.length) return;
      var total = 0;
      var validScores = memberScores.every(function (value) {
        var score = Number(value);
        if (value === '' || !Number.isFinite(score) || score < 0 || score > 100) return false;
        total += score;
        return true;
      });
      if (!validScores) return;

      scoreElements.forEach(function (element, index) { element.textContent = String(memberScores[index]); });
      document.getElementById('result-total').textContent = String(total);
      var accepted = total >= <?= (int) ($result['minimum_score'] ?? 400) ?>;
      var status = accepted ? 'Diterima' : 'Tidak Diterima';
      var statusClasses = ['border-emerald-200', 'bg-emerald-50', 'text-emerald-800', 'border-red-200', 'bg-red-50', 'text-red-800'];
      ['result-status-top', 'result-status'].forEach(function (id) {
        var badge = document.getElementById(id);
        if (!badge) return;
        badge.textContent = status;
        badge.classList.remove.apply(badge.classList, statusClasses);
        badge.classList.add.apply(badge.classList, accepted ? statusClasses.slice(0, 3) : statusClasses.slice(3));
      });
      document.getElementById('accepted-message').classList.toggle('hidden', !accepted);
      document.getElementById('rejected-message').classList.toggle('hidden', accepted);
      var target = document.getElementById('guidance-target');
      if (target) target.textContent = (<?= (int) ($result['guidance_before'] ?? 0) ?> + 1) + ' kali total';
      var revision = state.revisions && state.revisions[memberIndex] ? String(state.revisions[memberIndex]).trim() : '';
      var revisionCard = document.getElementById('revision-card');
      document.getElementById('revision-text').textContent = revision;
      revisionCard.classList.toggle('hidden', revision === '');
    } catch (error) {
      // Data dummy tetap tampil jika browser tidak mendukung localStorage.
    }
  })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
