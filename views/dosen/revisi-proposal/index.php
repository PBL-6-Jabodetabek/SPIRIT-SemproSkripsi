<?php
$page = 'revisi-proposal';
$title = 'Daftar Revisi Proposal - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$revisionRows = [
    ['id' => 'REV-001', 'nama' => 'Bagas Wicaksono', 'nim' => '2307411001', 'prodi' => 'Teknik Informatika', 'judul' => 'Sistem Rekomendasi Topik Tugas Akhir Berbasis Web', 'tanggal' => '17 November 2026', 'status' => 'Menunggu Review', 'file' => 'proposal-revisi-bagas.pdf', 'catatan' => 'Bab I sudah diperbarui sesuai arahan. Saya menambahkan sumber primer dan memperjelas rumusan masalah.'],
    ['id' => 'REV-002', 'nama' => 'Nadia Putri', 'nim' => '2307411008', 'prodi' => 'Teknik Informatika', 'judul' => 'Analisis Sentimen Ulasan Layanan Akademik', 'tanggal' => '16 November 2026', 'status' => 'Perlu Perbaikan', 'file' => 'proposal-revisi-nadia.pdf', 'catatan' => 'Saya sudah memperbaiki metode pengujian dan menambahkan penjelasan dataset pada Bab III.'],
    ['id' => 'REV-003', 'nama' => 'Rizky Pratama', 'nim' => '2307411012', 'prodi' => 'Teknik Informatika', 'judul' => 'Aplikasi Monitoring Bimbingan Tugas Akhir', 'tanggal' => '14 November 2026', 'status' => 'Diterima', 'file' => 'proposal-revisi-rizky.pdf', 'catatan' => 'Seluruh catatan revisi telah diterapkan pada dokumen terbaru.'],
];
$statusStyles = [
    'Menunggu Review' => 'border-amber-200 bg-amber-50 text-amber-800',
    'Perlu Perbaikan' => 'border-red-200 bg-red-50 text-red-800',
    'Diterima' => 'border-emerald-200 bg-emerald-50 text-emerald-800',
];
?>

<!-- Struktur: judul dan ringkasan daftar, tabel pengajuan revisi, lalu modal review yang diisi melalui data baris. -->
<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-primary">Seminar Proposal</p>
            <h1 class="mt-1 text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Daftar Revisi Mahasiswa</h1>
            <p class="mt-1 text-sm text-slate-500">Tinjau dokumen revisi proposal dan berikan keputusan untuk setiap pengajuan.</p>
        </div>
        <div class="inline-flex w-fit items-center gap-2 rounded-xl border border-slate-200 bg-white px-4 py-3 shadow-sm">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-primary/10 text-primary" aria-hidden="true"><svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8m-8 4h8"></path></svg></span>
            <span><span class="block text-xs text-slate-500">Total pengajuan</span><strong class="block text-sm text-slate-800"><?= count($revisionRows) ?> revisi</strong></span>
        </div>
    </header>

    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="revision-table-heading">
        <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-6">
            <div><h2 id="revision-table-heading" class="text-base font-bold text-slate-800">Pengajuan Revisi Proposal</h2><p class="mt-1 text-sm text-slate-500">Daftar contoh untuk pratinjau antarmuka.</p></div>
            <label class="relative block w-full sm:max-w-xs">
                <span class="sr-only">Cari mahasiswa atau judul proposal</span>
                <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>
                <input id="revision-search" type="search" placeholder="Cari nama atau judul..." class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-10 pr-3 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm">
                <thead class="border-b border-slate-200 bg-slate-50 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr><th scope="col" class="w-16 px-4 py-3.5 text-center font-semibold">No</th><th scope="col" class="px-5 py-3.5 font-semibold">Nama Mahasiswa</th><th scope="col" class="min-w-64 px-5 py-3.5 font-semibold">Judul</th><th scope="col" class="whitespace-nowrap px-5 py-3.5 font-semibold">Tanggal Diajukan</th><th scope="col" class="px-5 py-3.5 font-semibold">Status</th><th scope="col" class="px-5 py-3.5 text-right font-semibold">Aksi</th></tr>
                </thead>
                <tbody id="revision-table-body" class="divide-y divide-slate-100">
                    <?php foreach ($revisionRows as $index => $revision): ?>
                        <?php $rowStatus = (string) $revision['status']; ?>
                        <tr data-revision-row data-search="<?= $escape(mb_strtolower($revision['nama'] . ' ' . $revision['nim'] . ' ' . $revision['judul'])) ?>" class="transition-colors hover:bg-slate-50/70">
                            <td class="px-4 py-4 text-center font-medium text-slate-500"><?= $index + 1 ?></td>
                            <td class="px-5 py-4"><p class="font-semibold text-slate-800"><?= $escape($revision['nama']) ?></p><p class="mt-0.5 text-xs text-slate-500"><?= $escape($revision['nim']) ?> <span aria-hidden="true">·</span> <?= $escape($revision['prodi']) ?></p></td>
                            <td class="max-w-md px-5 py-4"><p class="line-clamp-2 font-medium leading-relaxed text-slate-700"><?= $escape($revision['judul']) ?></p></td>
                            <td class="whitespace-nowrap px-5 py-4 text-slate-600"><?= $escape($revision['tanggal']) ?></td>
                            <td class="px-5 py-4"><span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $statusStyles[$rowStatus] ?? 'border-slate-200 bg-slate-50 text-slate-700' ?>"><?= $escape($rowStatus) ?></span></td>
                            <td class="whitespace-nowrap px-5 py-4 text-right">
                                <button type="button" data-review-button data-id="<?= $escape($revision['id']) ?>" data-name="<?= $escape($revision['nama']) ?>" data-nim="<?= $escape($revision['nim']) ?>" data-prodi="<?= $escape($revision['prodi']) ?>" data-title="<?= $escape($revision['judul']) ?>" data-date="<?= $escape($revision['tanggal']) ?>" data-status="<?= $escape($rowStatus) ?>" data-file="<?= $escape($revision['file']) ?>" data-note="<?= $escape($revision['catatan']) ?>" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40 focus:ring-offset-2">
                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L8 18l-4 1 1-4Z"></path></svg>Review
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <tr id="revision-empty-row" class="hidden"><td colspan="6" class="px-6 py-12 text-center text-sm text-slate-500">Tidak ada pengajuan yang cocok dengan pencarian.</td></tr>
                </tbody>
            </table>
        </div>
        <footer class="flex flex-col gap-2 border-t border-slate-200 px-5 py-4 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6"><p>Menampilkan <strong id="revision-visible-count" class="font-semibold text-slate-700"><?= count($revisionRows) ?></strong> pengajuan revisi</p><p>Data pada halaman ini merupakan mockup untuk pratinjau.</p></footer>
    </section>
</main>

<div id="revision-modal" class="fixed inset-0 z-50 hidden items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="revision-modal-title" aria-hidden="true">
    <button type="button" data-close-modal class="absolute inset-0 cursor-default bg-slate-900/50" aria-label="Tutup dialog review"></button>
    <section class="relative z-10 flex max-h-screen w-full max-w-2xl flex-col overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xl">
        <header class="flex items-start justify-between gap-4 border-b border-slate-100 px-5 py-4 sm:px-6">
            <div><p class="text-xs font-semibold uppercase tracking-wider text-primary">Review Pengajuan</p><h2 id="revision-modal-title" class="mt-1 text-lg font-bold text-slate-800">Detail Revisi Proposal</h2><p id="modal-revision-id" class="mt-1 text-xs text-slate-500"></p></div>
            <button type="button" data-close-modal class="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary/40" aria-label="Tutup modal"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg></button>
        </header>
        <div class="min-h-0 space-y-5 overflow-y-auto p-5 sm:p-6">
            <section class="rounded-xl border border-slate-200 bg-slate-50 p-4" aria-labelledby="modal-student-heading">
                <div class="flex flex-wrap items-start justify-between gap-3"><div><h3 id="modal-student-heading" class="text-sm font-bold text-slate-800">Informasi Mahasiswa</h3><p id="modal-student-name" class="mt-2 text-sm font-semibold text-slate-800"></p><p id="modal-student-meta" class="mt-0.5 text-xs text-slate-500"></p></div><span id="modal-status" class="inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold"></span></div>
                <dl class="mt-4 border-t border-slate-200 pt-3"><dt class="text-xs font-semibold uppercase tracking-wider text-slate-500">Judul Proposal</dt><dd id="modal-student-title" class="mt-1 text-sm leading-relaxed text-slate-700"></dd></dl>
            </section>
            <section aria-labelledby="modal-file-heading"><h3 id="modal-file-heading" class="text-sm font-bold text-slate-800">Dokumen Revisi</h3><a id="modal-file-link" href="#" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex max-w-full items-center gap-2 break-all rounded-lg border border-slate-200 bg-white px-3 py-2.5 text-sm font-semibold text-primary transition-colors hover:bg-primary/5 focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><path d="M14 2v6h6M8 13h8m-8 4h5"></path></svg><span id="modal-file-name"></span><span class="sr-only">(tautan dummy)</span></a><p class="mt-1.5 text-xs text-slate-500">Tautan dokumen ini hanya untuk pratinjau.</p></section>
            <section class="rounded-xl border border-slate-200 p-4" aria-labelledby="modal-student-note-heading"><h3 id="modal-student-note-heading" class="text-sm font-bold text-slate-800">Catatan Mahasiswa</h3><p id="modal-student-note" class="mt-2 whitespace-pre-line text-sm leading-relaxed text-slate-600"></p></section>
            <div><label for="reviewer-note" class="mb-1.5 block text-sm font-semibold text-slate-700">Catatan Dosen <span class="font-normal text-slate-500">(opsional)</span></label><textarea id="reviewer-note" rows="4" placeholder="Tuliskan catatan untuk mahasiswa..." class="block w-full resize-y rounded-lg border border-slate-300 bg-white px-3.5 py-3 text-sm text-slate-800 shadow-sm placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></textarea></div>
        </div>
        <footer class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/70 px-5 py-4 sm:flex-row sm:justify-end sm:px-6">
            <button type="button" data-decision="reject" class="inline-flex items-center justify-center gap-2 rounded-lg bg-red-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400 focus:ring-offset-2"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m18 6-12 12M6 6l12 12"></path></svg>Tolak</button>
            <button type="button" data-decision="accept" class="inline-flex items-center justify-center gap-2 rounded-lg bg-emerald-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400 focus:ring-offset-2"><svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6"></path></svg>Terima Revisi</button>
        </footer>
    </section>
</div>

<script>
    (() => {
        const modal = document.getElementById('revision-modal');
        const reviewButtons = document.querySelectorAll('[data-review-button]');
        const closeButtons = modal?.querySelectorAll('[data-close-modal]') ?? [];
        const searchInput = document.getElementById('revision-search');
        const rows = Array.from(document.querySelectorAll('[data-revision-row]'));
        const emptyRow = document.getElementById('revision-empty-row');
        const visibleCount = document.getElementById('revision-visible-count');
        let previousFocus = null;

        const closeModal = () => {
            if (!modal) return;
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            modal.setAttribute('aria-hidden', 'true');
            document.body.classList.remove('overflow-hidden');
            previousFocus?.focus();
        };

        reviewButtons.forEach((button) => button.addEventListener('click', () => {
            if (!modal) return;
            previousFocus = button;
            const data = button.dataset;
            document.getElementById('modal-revision-id').textContent = data.id || '';
            document.getElementById('modal-student-name').textContent = data.name || '-';
            document.getElementById('modal-student-meta').textContent = `${data.nim || '-'} · ${data.prodi || '-'}`;
            document.getElementById('modal-student-title').textContent = data.title || '-';
            document.getElementById('modal-student-note').textContent = data.note || 'Tidak ada catatan dari mahasiswa.';
            document.getElementById('modal-file-name').textContent = data.file || 'Dokumen revisi';
            document.getElementById('modal-file-link').href = `#dokumen-${encodeURIComponent(data.id || 'revisi')}`;
            const status = document.getElementById('modal-status');
            status.textContent = data.status || 'Status tidak tersedia';
            status.className = 'inline-flex rounded-lg border px-2.5 py-1 text-xs font-semibold ' + (data.status === 'Diterima' ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : (data.status === 'Perlu Perbaikan' ? 'border-red-200 bg-red-50 text-red-800' : 'border-amber-200 bg-amber-50 text-amber-800'));
            document.getElementById('reviewer-note').value = '';
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            modal.setAttribute('aria-hidden', 'false');
            document.body.classList.add('overflow-hidden');
            modal.querySelector('button[aria-label="Tutup modal"]')?.focus();
        }));

        closeButtons.forEach((button) => button.addEventListener('click', closeModal));
        modal?.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                closeModal();
            }
            if (event.key === 'Tab') {
                const focusable = Array.from(modal.querySelectorAll('button:not([disabled]), a[href], textarea'));
                const first = focusable[0];
                const last = focusable[focusable.length - 1];
                if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
            }
        });

        searchInput?.addEventListener('input', () => {
            const query = searchInput.value.trim().toLocaleLowerCase('id');
            let count = 0;
            rows.forEach((row) => {
                const visible = (row.dataset.search || '').includes(query);
                row.classList.toggle('hidden', !visible);
                if (visible) count++;
            });
            emptyRow?.classList.toggle('hidden', count > 0);
            if (visibleCount) visibleCount.textContent = String(count);
        });

        modal?.querySelectorAll('[data-decision]').forEach((button) => button.addEventListener('click', () => {
            const decision = button.dataset.decision === 'accept' ? 'Terima Revisi' : 'Tolak Revisi';
            window.alert(`${decision} dipilih. Aksi ini hanya simulasi UI.`);
        }));
    })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
