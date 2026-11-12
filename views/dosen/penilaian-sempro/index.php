<?php
$page = 'penilaian-sempro';
$title = 'Penilaian Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

// Data dan peran berikut hanya untuk pratinjau UI.
$isKetuaPenguji = true;
$components = [
    ['id' => 'presentasi', 'nama' => 'Presentasi', 'deskripsi' => 'Kejelasan penyampaian dan struktur presentasi.'],
    ['id' => 'penguasaan', 'nama' => 'Penguasaan Materi', 'deskripsi' => 'Pemahaman terhadap topik dan landasan penelitian.'],
    ['id' => 'metodologi', 'nama' => 'Metodologi', 'deskripsi' => 'Ketepatan metode dan rancangan penelitian.'],
    ['id' => 'tanya-jawab', 'nama' => 'Tanya Jawab', 'deskripsi' => 'Ketepatan dan kejelasan dalam menjawab pertanyaan.'],
];
$inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400';
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Header informasi sesi dan status -->
    <header class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
            <div class="min-w-0">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Seminar Proposal · Tahun Akademik 2025/2026</p>
                <h1 class="mt-2 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Muhammad Islami Kaffah</h1>
                <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-500">
                    <span>NIM <strong class="font-semibold text-slate-700">2507411004</strong></span>
                    <span>TI - 3A</span>
                </div>
                <div class="mt-4 max-w-3xl">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Proposal</p>
                    <p class="mt-1 text-sm font-medium leading-relaxed text-slate-800">Implementasi Machine Learning untuk Deteksi Anomali Jaringan pada Infrastruktur Enterprise</p>
                </div>
            </div>

            <div class="flex flex-col gap-3 sm:flex-row sm:items-center xl:flex-col xl:items-end">
                <span id="session-status" class="inline-flex items-center justify-center rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800" role="status">Sesi Belum Dimulai</span>
                <div class="text-sm text-slate-600 sm:text-right">
                    <p><span class="font-semibold text-slate-700">Jadwal:</span> Senin, 2 Nov 2026 · 09.00 WIB</p>
                    <p><span class="font-semibold text-slate-700">Lokasi:</span> Ruang A-303</p>
                    <p class="mt-1 text-xs text-slate-500">Peran Anda: <?= $isKetuaPenguji ? 'Penguji 1 · Ketua' : 'Anggota Penguji' ?></p>
                </div>
                <button id="start-session" type="button" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg>
                    Mulai Sesi Penilaian
                </button>
            </div>
        </div>
    </header>

    <!-- Form penilaian dan ringkasan nilai -->
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <section class="space-y-6 lg:col-span-2" aria-labelledby="rubric-heading">
            <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 id="rubric-heading" class="text-base font-bold text-slate-800">Form Penilaian & Rubrik</h2>
                    <p class="mt-1 text-sm text-slate-500">Masukkan nilai setiap komponen dengan rentang 0–100.</p>
                </div>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($components as $index => $component): ?>
                        <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-bold text-slate-600"><?= $index + 1 ?></span>
                                    <h3 class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($component['nama'], ENT_QUOTES, 'UTF-8') ?></h3>
                                </div>
                                <p class="mt-1.5 pl-9 text-xs leading-relaxed text-slate-500"><?= htmlspecialchars($component['deskripsi'], ENT_QUOTES, 'UTF-8') ?></p>
                            </div>
                            <div class="w-full sm:w-36">
                                <label for="nilai-<?= htmlspecialchars($component['id'], ENT_QUOTES, 'UTF-8') ?>" class="mb-1 block text-xs font-semibold text-slate-600">Nilai</label>
                                <input id="nilai-<?= htmlspecialchars($component['id'], ENT_QUOTES, 'UTF-8') ?>" name="nilai[<?= htmlspecialchars($component['id'], ENT_QUOTES, 'UTF-8') ?>]" type="number" min="0" max="100" step="0.1" inputmode="decimal" placeholder="0–100" data-score-input disabled class="<?= $inputClass ?>">
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="revision-heading">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 id="revision-heading" class="text-base font-bold text-slate-800">Catatan Revisi</h2>
                            <p class="mt-1 text-sm text-slate-500">Tuliskan arahan revisi proposal untuk mahasiswa.</p>
                        </div>
                        <span class="inline-flex self-start rounded-lg border border-primary/20 bg-primary/5 px-2.5 py-1 text-xs font-semibold text-primary">Khusus Ketua Penguji</span>
                    </div>
                </div>
                <div class="p-5 sm:p-6">
                    <label for="catatan-revisi" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-600">Catatan Revisi <?= $isKetuaPenguji ? '' : '(hanya dapat diisi ketua penguji)' ?></label>
                    <textarea id="catatan-revisi" name="catatan_revisi" rows="5" placeholder="Tuliskan catatan revisi yang perlu diperbaiki mahasiswa..." disabled data-chair-note class="<?= $inputClass ?> resize-y"></textarea>
                    <p class="mt-2 text-xs text-slate-500"><?= $isKetuaPenguji ? 'Catatan revisi dapat diisi setelah sesi penilaian dimulai.' : 'Catatan revisi hanya dapat diisi oleh Ketua Penguji.' ?></p>
                </div>
            </section>
        </section>

        <!-- Ringkasan sticky -->
        <aside class="lg:sticky lg:top-6" aria-labelledby="summary-heading">
            <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="border-b border-slate-100 pb-4">
                    <h2 id="summary-heading" class="text-base font-bold text-slate-800">Ringkasan Nilai</h2>
                    <p class="mt-1 text-sm text-slate-500">Rata-rata dari komponen yang sudah dinilai.</p>
                </div>

                <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 text-center">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Nilai Rata-rata</p>
                    <p class="mt-2 text-4xl font-bold tracking-tight text-slate-800"><span id="average-score" aria-live="polite">—</span><span class="ml-1 text-base font-semibold text-slate-400">/ 100</span></p>
                    <p id="score-progress" class="mt-2 text-xs text-slate-500">Belum ada komponen yang dinilai.</p>
                </div>

                <div class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-8-4a1 1 0 100 2 1 1 0 000-2zm-1 4a1 1 0 000 2h.5v2a1 1 0 002 0v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <p class="text-sm leading-relaxed text-blue-900">Nilai minimum kelulusan: <strong>400</strong></p>
                </div>

                <div id="session-notice" class="rounded-xl border border-slate-200 bg-white p-4 text-xs leading-relaxed text-slate-500">Mulai sesi terlebih dahulu untuk mengisi nilai dan catatan revisi.</div>

                <button id="submit-session" type="button" class="hidden w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/40">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5"></path></svg>
                    Tutup Sesi & Kirim Hasil
                </button>
                <p id="submit-feedback" class="hidden text-xs font-medium text-emerald-700" role="status">Mockup: hasil penilaian belum dikirim.</p>
            </section>
        </aside>
    </div>
</main>

<script>
  (function () {
    var startButton = document.getElementById('start-session');
    var statusBadge = document.getElementById('session-status');
    var scoreInputs = Array.from(document.querySelectorAll('[data-score-input]'));
    var chairNote = document.querySelector('[data-chair-note]');
    var averageOutput = document.getElementById('average-score');
    var progressOutput = document.getElementById('score-progress');
    var sessionNotice = document.getElementById('session-notice');
    var submitButton = document.getElementById('submit-session');
    var submitFeedback = document.getElementById('submit-feedback');
    var isChair = <?= $isKetuaPenguji ? 'true' : 'false' ?>;
    var sessionStarted = false;

    function updateAverage() {
      var enteredScores = scoreInputs
        .map(function (input) { return input.value.trim() === '' ? null : Number(input.value); })
        .filter(function (score) { return score !== null && Number.isFinite(score) && score >= 0 && score <= 100; });

      if (enteredScores.length === 0) {
        averageOutput.textContent = '—';
        progressOutput.textContent = 'Belum ada komponen yang dinilai.';
        return;
      }

      var average = enteredScores.reduce(function (sum, score) { return sum + score; }, 0) / enteredScores.length;
      averageOutput.textContent = average.toFixed(1);
      progressOutput.textContent = enteredScores.length + ' dari ' + scoreInputs.length + ' komponen sudah dinilai.';
    }

    startButton.addEventListener('click', function () {
      sessionStarted = true;
      statusBadge.textContent = 'Sesi Sedang Berjalan';
      statusBadge.classList.remove('border-amber-200', 'bg-amber-50', 'text-amber-800');
      statusBadge.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-800');
      startButton.classList.add('hidden');
      scoreInputs.forEach(function (input) { input.disabled = false; });
      chairNote.disabled = !isChair;
      sessionNotice.textContent = isChair
        ? 'Sesi aktif. Isi nilai komponen dan catatan revisi bila diperlukan.'
        : 'Sesi aktif. Catatan revisi hanya dapat diisi oleh Ketua Penguji.';
      submitButton.classList.remove('hidden');
      submitButton.classList.add('flex');
    });

    scoreInputs.forEach(function (input) {
      input.addEventListener('input', updateAverage);
      input.addEventListener('change', updateAverage);
    });

    submitButton.addEventListener('click', function () {
      submitFeedback.classList.remove('hidden');
    });

    updateAverage();
  })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
