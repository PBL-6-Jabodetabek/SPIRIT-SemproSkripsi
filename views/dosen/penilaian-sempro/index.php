<?php
$page = 'penilaian-sempro';
$title = 'Form Penilaian Seminar Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$student = [
    'name' => 'Bagas Wicaksono',
    'nim' => '2307411001',
    'title' => 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Web',
    'date' => 'Senin, 23 November 2026',
    'time' => '09.00–10.30 WIB',
    'location' => 'Ruang A-303',
];
$components = ['Presentasi', 'Penguasaan Materi', 'Metodologi', 'Sistematika'];
?>

<!-- Struktur: informasi mahasiswa dan sesi, form penilaian di kiri, ringkasan sticky di kanan. -->
<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <a href="<?= BASE_URL ?>/dosen/sempro/penjadwalan" class="inline-flex items-center gap-2 rounded-lg text-sm font-semibold text-slate-600 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/40">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 18-6-6 6-6"></path><path d="M20 12H9"></path></svg>
        Kembali ke Jadwal Menguji
    </a>

    <header class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
        <div class="flex flex-col gap-5 xl:flex-row xl:items-start xl:justify-between">
            <div class="min-w-0 flex-1">
                <p class="text-xs font-semibold uppercase tracking-wider text-primary">Seminar Proposal · Tahun Akademik 2026/2027</p>
                <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Form Penilaian Seminar Proposal</h1>
                <dl class="mt-4 grid grid-cols-1 gap-x-8 gap-y-3 sm:grid-cols-2">
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Nama Mahasiswa</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">NIM</dt><dd class="mt-1 text-sm font-medium tabular-nums text-slate-700"><?= htmlspecialchars($student['nim'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                    <div class="sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Proposal</dt><dd class="mt-1 text-sm leading-relaxed text-slate-700"><?= htmlspecialchars($student['title'], ENT_QUOTES, 'UTF-8') ?></dd></div>
                </dl>
            </div>
            <div class="flex shrink-0 flex-col gap-3 xl:items-end">
                <span id="session-status" class="inline-flex w-fit items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-xs font-semibold text-amber-800" role="status" aria-live="polite">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M12 6v6l4 2"></path></svg>
                    <span id="session-status-label">Menunggu Waktu Mulai</span>
                </span>
                <div class="text-sm text-slate-600 xl:text-right"><p><strong class="font-semibold text-slate-700">Jadwal:</strong> <?= htmlspecialchars($student['date'] . ' · ' . $student['time'], ENT_QUOTES, 'UTF-8') ?></p><p><strong class="font-semibold text-slate-700">Lokasi:</strong> <?= htmlspecialchars($student['location'], ENT_QUOTES, 'UTF-8') ?></p></div>
                <div class="flex flex-wrap gap-2 xl:justify-end">
                    <button id="start-session" type="button" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600 disabled:shadow-none">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 5v14l11-7z"></path></svg>Mulai Sesi
                    </button>
                    <button id="close-session" type="button" disabled class="inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600 disabled:shadow-none">
                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="6" y="6" width="12" height="12" rx="1"></rect></svg>Tutup Sesi
                    </button>
                </div>
            </div>
        </div>
    </header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
        <section class="space-y-6 lg:col-span-2" aria-labelledby="score-form-heading">
            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <h2 id="score-form-heading" class="text-base font-bold text-slate-800">Form Penilaian</h2>
                    <p class="mt-1 text-sm text-slate-500">Isi nilai untuk setiap komponen dengan rentang 0 sampai 100.</p>
                </div>
                <div class="divide-y divide-slate-100">
                    <?php foreach ($components as $index => $component): ?>
                        <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between sm:px-6">
                            <div class="flex min-w-0 items-center gap-3"><span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg bg-primary/10 text-sm font-bold text-primary" aria-hidden="true"><?= $index + 1 ?></span><div><h3 class="text-sm font-semibold text-slate-800"><?= htmlspecialchars($component, ENT_QUOTES, 'UTF-8') ?></h3><p class="mt-0.5 text-xs text-slate-500">Nilai komponen (maksimal 100)</p></div></div>
                            <div class="w-full sm:w-40">
                                <label for="score-<?= $index ?>" class="mb-1 block text-xs font-semibold text-slate-600">Nilai <span class="font-normal">(0–100)</span></label>
                                <input id="score-<?= $index ?>" name="nilai[]" type="number" min="0" max="100" step="1" inputmode="numeric" placeholder="0–100" data-score-input disabled class="block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400" aria-describedby="score-help-<?= $index ?>">
                                <p id="score-help-<?= $index ?>" class="mt-1 text-xs text-slate-500">Masukkan nilai 0–100.</p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>

            <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="revision-note-heading">
                <div class="border-b border-slate-100 px-5 py-4 sm:px-6">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between"><div><h2 id="revision-note-heading" class="text-base font-bold text-slate-800">Catatan Revisi</h2><p class="mt-1 text-sm text-slate-500">Tuliskan arahan perbaikan proposal untuk mahasiswa.</p></div><span class="inline-flex w-fit items-center rounded-lg border border-primary/20 bg-primary/5 px-2.5 py-1 text-xs font-semibold text-primary">Penguji 1 · Ketua</span></div>
                </div>
                <div class="p-5 sm:p-6">
                    <label for="revision-note" class="mb-1.5 block text-sm font-semibold text-slate-700">Catatan dari Penguji 1 (Ketua)</label>
                    <textarea id="revision-note" name="catatan_revisi" rows="5" placeholder="Tuliskan catatan revisi untuk mahasiswa..." disabled class="block w-full resize-y rounded-lg border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 disabled:cursor-not-allowed disabled:bg-slate-50 disabled:text-slate-400"></textarea>
                    <p class="mt-2 text-xs leading-relaxed text-slate-500">Mahasiswa yang lulus tetap wajib melakukan revisi berdasarkan catatan Ketua Penguji. Jika nilai mencapai 400, catatan ini harus diisi sebelum sesi ditutup.</p>
                    <p id="revision-note-error" class="mt-2 hidden text-xs font-semibold text-red-700" role="alert">Isi catatan revisi Ketua Penguji sebelum menutup sesi untuk mahasiswa yang lulus.</p>
                </div>
            </section>
        </section>

        <aside class="lg:sticky lg:top-6" aria-labelledby="summary-heading">
            <section class="space-y-5 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                <div class="border-b border-slate-100 pb-4"><h2 id="summary-heading" class="text-base font-bold text-slate-800">Ringkasan Nilai</h2><p class="mt-1 text-sm text-slate-500"><?= htmlspecialchars($student['name'], ENT_QUOTES, 'UTF-8') ?></p></div>
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-5 text-center">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Total Nilai</p>
                    <p class="mt-2 text-4xl font-bold tabular-nums tracking-tight text-slate-800"><span id="total-score" aria-live="polite">0</span><span class="ml-1 text-base font-semibold text-slate-400">/ 400</span></p>
                    <p id="score-progress" class="mt-2 text-xs text-slate-500">0 dari 4 komponen sudah dinilai.</p>
                </div>
                <div class="flex items-start gap-3 rounded-xl border border-blue-200 bg-blue-50 p-4">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-blue-700" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10A8 8 0 112 10a8 8 0 0116 0zm-8-4a1 1 0 100 2 1 1 0 000-2zm-1 4a1 1 0 000 2h.5v2a1 1 0 002 0v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"></path></svg>
                    <p class="text-sm leading-relaxed text-blue-900">Nilai minimum kelulusan: <strong>400</strong></p>
                </div>
                <div id="pass-status" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="status" aria-live="polite">
                    <p id="pass-status-title" class="font-bold">Tidak Lulus</p>
                    <p id="pass-status-detail" class="mt-1 leading-relaxed">Nilai belum mencapai batas minimum 400.</p>
                </div>
                <button id="send-result" type="button" disabled class="inline-flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-3 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500/40 focus:ring-offset-2 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-600 disabled:shadow-none">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 2 11 13"></path><path d="M22 2 15 22l-4-9-9-4Z"></path></svg>Kirim Hasil Akhir
                </button>
                <p id="preview-feedback" class="hidden rounded-lg border border-emerald-200 bg-emerald-50 p-3 text-xs font-medium text-emerald-800" role="status" aria-live="polite"></p>
            </section>
        </aside>
    </div>
</main>

<script>
    (() => {
        const threshold = 400;
        const scoreInputs = Array.from(document.querySelectorAll('[data-score-input]'));
        const totalOutput = document.getElementById('total-score');
        const progressOutput = document.getElementById('score-progress');
        const passStatus = document.getElementById('pass-status');
        const passStatusTitle = document.getElementById('pass-status-title');
        const passStatusDetail = document.getElementById('pass-status-detail');
        const startButton = document.getElementById('start-session');
        const closeButton = document.getElementById('close-session');
        const sendButton = document.getElementById('send-result');
        const sessionStatus = document.getElementById('session-status');
        const sessionStatusLabel = document.getElementById('session-status-label');
        const feedback = document.getElementById('preview-feedback');
        const revisionNote = document.getElementById('revision-note');
        const revisionNoteError = document.getElementById('revision-note-error');
        let sessionStarted = false;
        let sessionClosed = false;

        const updateSummary = () => {
            let total = 0;
            let completed = 0;
            scoreInputs.forEach((input) => {
                const rawValue = input.value.trim();
                input.setCustomValidity('');
                if (rawValue === '') return;
                const value = Number(rawValue);
                if (!Number.isFinite(value)) return;
                const boundedValue = Math.min(100, Math.max(0, value));
                total += boundedValue;
                completed++;
                if (value < 0 || value > 100) input.setCustomValidity('Nilai harus antara 0 dan 100.');
                else input.setCustomValidity('');
            });

            totalOutput.textContent = String(total);
            progressOutput.textContent = `${completed} dari ${scoreInputs.length} komponen sudah dinilai.`;
            const passed = total >= threshold;
            passStatusTitle.textContent = passed ? 'Lulus · Wajib Revisi Proposal' : 'Tidak Lulus';
            passStatusDetail.textContent = passed
                ? 'Mahasiswa wajib merevisi proposal berdasarkan catatan dari Penguji 1 (Ketua).'
                : 'Nilai di bawah 400. Mahasiswa belum lulus seminar proposal.';
            passStatus.className = 'rounded-xl border p-4 text-sm ' + (passed ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-red-200 bg-red-50 text-red-800');
            if (!passed) revisionNoteError.classList.add('hidden');
        };

        const setSessionState = (state) => {
            sessionStatusLabel.textContent = state;
            sessionStatus.className = 'inline-flex w-fit items-center gap-2 rounded-lg border px-3 py-1.5 text-xs font-semibold ' + (state === 'Sesi Sedang Berjalan'
                ? 'border-emerald-200 bg-emerald-50 text-emerald-800'
                : (state === 'Sesi Ditutup' ? 'border-slate-200 bg-slate-100 text-slate-700' : 'border-amber-200 bg-amber-50 text-amber-800'));
        };

        scoreInputs.forEach((input) => input.addEventListener('input', updateSummary));
        startButton.addEventListener('click', () => {
            if (sessionStarted || sessionClosed) return;
            sessionStarted = true;
            setSessionState('Sesi Sedang Berjalan');
            startButton.disabled = true;
            closeButton.disabled = false;
            scoreInputs.forEach((input) => { input.disabled = false; });
            revisionNote.disabled = false;
        });
        closeButton.addEventListener('click', () => {
            if (!sessionStarted || sessionClosed) return;
            const total = Number(totalOutput.textContent || 0);
            if (total >= threshold && revisionNote.value.trim() === '') {
                revisionNoteError.classList.remove('hidden');
                revisionNote.focus();
                return;
            }
            revisionNoteError.classList.add('hidden');
            sessionClosed = true;
            setSessionState('Sesi Ditutup');
            closeButton.disabled = true;
            scoreInputs.forEach((input) => { input.disabled = true; });
            revisionNote.disabled = true;
            sendButton.disabled = false;
        });
        revisionNote.addEventListener('input', () => {
            if (revisionNote.value.trim() !== '') revisionNoteError.classList.add('hidden');
        });
        sendButton.addEventListener('click', () => {
            feedback.textContent = 'Mockup: hasil akhir berhasil disiapkan untuk dikirim ke mahasiswa.';
            feedback.classList.remove('hidden');
            sendButton.disabled = true;
        });

        updateSummary();
    })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
