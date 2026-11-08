<?php
$page = 'bimbingan';
$tipeBimbingan = strtolower((string) ($tipeBimbingan ?? $tipe ?? 'sempro'));
$tipeBimbingan = in_array($tipeBimbingan, ['sempro', 'skripsi'], true) ? $tipeBimbingan : 'sempro';
$jenisLabel = $tipeBimbingan === 'skripsi' ? 'Skripsi' : 'Proposal';
$minimumBimbingan = $tipeBimbingan === 'skripsi' ? 10 : 3;
$title = 'Log Bimbingan ' . $jenisLabel . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$studentData = is_array($mahasiswa ?? null) ? $mahasiswa : [];
$taskData = is_array($tugasAkhir ?? null) ? $tugasAkhir : (is_array($submission ?? null) ? $submission : []);
$userData = is_array($currentUser ?? null) ? $currentUser : (Auth::user() ?? []);
$studentName = (string) ($studentData['nama_lengkap'] ?? $studentData['nama'] ?? $userData['nama_lengkap'] ?? 'Mahasiswa');
$studentNim = (string) ($studentData['nim'] ?? $userData['nim'] ?? '');
$topicTitle = (string) ($taskData['judul'] ?? $taskData['judul_topik'] ?? $taskData['topik_judul'] ?? 'Topik belum tersedia');
$topicSubtitle = (string) ($taskData['sub_judul'] ?? $taskData['subjudul'] ?? '');
?>

<!-- Layout dua kolom: informasi dan form mockup di kiri, daftar riwayat di kanan. -->
<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <header class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <div class="flex flex-col justify-between gap-5 md:flex-row md:items-center">
            <div>
                <p class="text-xs font-bold uppercase tracking-wider text-primary">Bimbingan Tugas Akhir · <?= htmlspecialchars($jenisLabel) ?></p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight text-slate-800">Log Bimbingan <?= htmlspecialchars($jenisLabel) ?></h1>
                <p class="mt-1.5 text-sm text-slate-500">Catat waktu, lokasi, dan pembahasan setiap sesi bimbingan.</p>
            </div>
            <nav class="inline-flex w-fit rounded-xl border border-slate-200 bg-white p-1 shadow-sm" aria-label="Jenis bimbingan">
                <a href="<?= htmlspecialchars(BASE_URL . '/mahasiswa/bimbingan?tipe=sempro', ENT_QUOTES, 'UTF-8') ?>" class="rounded-lg px-3 py-2 text-sm font-semibold <?= $tipeBimbingan === 'sempro' ? 'bg-primary text-white' : 'text-slate-600 hover:bg-slate-50' ?>">Proposal</a>
                <a href="<?= htmlspecialchars(BASE_URL . '/mahasiswa/bimbingan?tipe=skripsi', ENT_QUOTES, 'UTF-8') ?>" class="rounded-lg px-3 py-2 text-sm font-semibold <?= $tipeBimbingan === 'skripsi' ? 'bg-primary text-white' : 'text-slate-600 hover:bg-slate-50' ?>">Skripsi</a>
            </nav>
            <div class="rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 md:min-w-72">
                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mahasiswa</p>
                <p class="mt-1 text-sm font-bold text-slate-800"><?= htmlspecialchars($studentName) ?><?= $studentNim !== '' ? ' · ' . htmlspecialchars($studentNim) : '' ?></p>
                <p class="mt-2 text-xs font-semibold uppercase tracking-wide text-slate-500">Topik</p>
                <p class="mt-1 text-sm font-medium text-slate-700"><?= htmlspecialchars($topicTitle) ?></p>
                <?php if ($topicSubtitle !== ''): ?><p class="mt-0.5 text-xs text-slate-500"><?= htmlspecialchars($topicSubtitle) ?></p><?php endif; ?>
            </div>
        </div>
    </header>

    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="form-title">
            <div class="border-b border-slate-100 px-6 py-5">
                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Pertemuan</p>
                    <h2 id="form-title" class="mt-1 text-lg font-bold text-slate-800">Tambah Log Bimbingan</h2>
                <p class="mt-1 text-sm text-slate-500">Isi detail sesi bimbingan yang sudah dilakukan.</p>
            </div>
            <form id="bimbingan-form" class="space-y-5 p-6">
                <div>
                    <label for="waktu-bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Waktu Bimbingan <span class="text-red-500">*</span></label>
                    <input id="waktu-bimbingan" name="waktu" type="datetime-local" required class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <div>
                    <label for="lokasi-bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Lokasi <span class="text-red-500">*</span></label>
                    <input id="lokasi-bimbingan" name="lokasi" type="text" maxlength="255" required placeholder="Contoh: Ruang dosen atau Google Meet" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <div>
                    <label for="tujuan-bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Tujuan Bimbingan <span class="text-red-500">*</span></label>
                    <textarea id="tujuan-bimbingan" name="tujuan" rows="3" required placeholder="Apa yang ingin dibahas dalam sesi ini?" class="block w-full resize-y rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></textarea>
                </div>
                <div>
                    <label for="hasil-bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Hasil Bimbingan <span class="text-red-500">*</span></label>
                    <textarea id="hasil-bimbingan" name="hasil" rows="4" required placeholder="Tuliskan arahan, keputusan, atau tindak lanjut dari dosen." class="block w-full resize-y rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"></textarea>
                </div>
                <div>
                    <label for="biaya-bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Biaya <span class="font-normal text-slate-400">(Opsional)</span></label>
                    <input id="biaya-bimbingan" name="biaya" type="text" maxlength="50" placeholder="Contoh: Rp50.000" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                </div>
                <div class="flex justify-end border-t border-slate-100 pt-5">
                    <button id="cancel-edit" type="button" class="mr-2 hidden items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal Edit</button>
                    <button id="submit-log" type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                        <span id="submit-label">Tambah Log</span>
                    </button>
                </div>
            </form>
        </section>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="history-title">
            <div class="flex items-center justify-between gap-4 border-b border-slate-100 px-6 py-5">
                <div>
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Riwayat</p>
                    <h2 id="history-title" class="mt-1 text-lg font-bold text-slate-800">Riwayat Bimbingan</h2>
                </div>
                <span id="history-count" class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-600">0 log</span>
            </div>
            <div class="border-b border-slate-100 p-5 sm:px-6">
                <div class="flex items-center justify-between gap-3">
                    <p class="text-sm font-semibold text-slate-700">Progress bimbingan diterima</p>
                    <p class="text-sm font-bold text-emerald-700"><span id="accepted-count">0</span> / <span id="minimum-count"><?= $minimumBimbingan ?></span></p>
                </div>
                <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100"><div id="accepted-progress" class="h-full rounded-full bg-emerald-500 transition-all" style="width: 0%"></div></div>
                <p class="mt-2 text-xs leading-relaxed text-slate-500">Yang dihitung hanya log berstatus Diterima. Jika seminar atau sidang tidak lulus, target berikutnya dapat bertambah 1 log; pemberitahuan log yang tidak diterima disampaikan di luar sistem.</p>
            </div>
            <div id="history-list" class="space-y-4 p-5 sm:p-6">
                <div id="history-empty" class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-12 text-center">
                    <h3 class="text-sm font-semibold text-slate-700">Belum ada riwayat bimbingan</h3>
                    <p class="mt-1.5 text-sm text-slate-500">Log yang ditambahkan akan muncul di sini.</p>
                </div>
            </div>
        </section>
    </div>
</main>

<div id="mock-toast" class="pointer-events-none fixed bottom-5 right-5 z-50 translate-y-3 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-semibold text-emerald-800 opacity-0 shadow-lg transition duration-200" role="status" aria-live="polite">Log bimbingan berhasil ditambahkan (Mockup)</div>

<script>
(() => {
    const form = document.getElementById('bimbingan-form');
    const list = document.getElementById('history-list');
    const emptyState = document.getElementById('history-empty');
    const count = document.getElementById('history-count');
    const acceptedCount = document.getElementById('accepted-count');
    const minimumCount = document.getElementById('minimum-count');
    const acceptedProgress = document.getElementById('accepted-progress');
    const toast = document.getElementById('mock-toast');
    const heading = document.getElementById('form-title');
    const submitLabel = document.getElementById('submit-label');
    const cancelEdit = document.getElementById('cancel-edit');
    const minimumBimbingan = Number(minimumCount.textContent) || 0;
    let editingCard = null;
    let toastTimer;

    const updateCount = () => {
        const cards = list.querySelectorAll('.mock-log-card').length;
        count.textContent = `${cards} log`;
        if (emptyState) emptyState.classList.toggle('hidden', cards > 0);
        const accepted = [...list.querySelectorAll('.mock-log-card')].filter((card) => card.dataset.status === 'diterima').length;
        acceptedCount.textContent = String(accepted);
        acceptedProgress.style.width = `${minimumBimbingan > 0 ? Math.min(100, (accepted / minimumBimbingan) * 100) : 0}%`;
    };

    const showToast = (message) => {
        toast.textContent = message;
        toast.classList.remove('translate-y-3', 'opacity-0');
        toast.classList.add('translate-y-0', 'opacity-100');
        window.clearTimeout(toastTimer);
        toastTimer = window.setTimeout(() => {
            toast.classList.add('translate-y-3', 'opacity-0');
            toast.classList.remove('translate-y-0', 'opacity-100');
        }, 3500);
    };

    const formatDate = (value) => {
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return value;
        return new Intl.DateTimeFormat('id-ID', {
            day: '2-digit', month: 'short', year: 'numeric',
            hour: '2-digit', minute: '2-digit'
        }).format(date);
    };

    const makeText = (tag, classes, text) => {
        const element = document.createElement(tag);
        element.className = classes;
        element.textContent = text;
        return element;
    };

    const createCard = ({ waktu, lokasi, tujuan, hasil, biaya }) => {
        const card = document.createElement('article');
        card.className = 'mock-log-card rounded-xl border border-slate-200 bg-white p-5 shadow-sm';
        card.dataset.status = 'pending';
        card.dataset.waktu = waktu;
        card.dataset.lokasi = lokasi;
        card.dataset.tujuan = tujuan;
        card.dataset.hasil = hasil;
        card.dataset.biaya = biaya;

        const header = document.createElement('div');
        header.className = 'flex flex-wrap items-center justify-between gap-3';
        header.append(makeText('time', 'text-sm font-bold text-slate-800', formatDate(waktu)));

        const actions = document.createElement('div');
        actions.className = 'flex items-center gap-2';
        actions.append(makeText('span', 'inline-flex items-center rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700 ring-1 ring-inset ring-amber-600/20', 'Pending'));
        const editButton = makeText('button', 'inline-flex items-center rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/20', 'Edit');
        editButton.type = 'button';
        editButton.dataset.editCard = '';
        actions.append(editButton);
        const deleteButton = makeText('button', 'inline-flex items-center rounded-lg border border-red-200 bg-white px-2.5 py-1.5 text-xs font-semibold text-red-600 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200', 'Hapus');
        deleteButton.type = 'button';
        deleteButton.setAttribute('aria-label', 'Hapus log bimbingan');
        deleteButton.dataset.deleteCard = '';
        actions.append(deleteButton);
        header.append(actions);

        const details = document.createElement('div');
        details.className = 'mt-4 space-y-3';
        const locationBlock = document.createElement('div');
        locationBlock.append(makeText('p', 'text-xs font-semibold uppercase tracking-wide text-slate-500', 'Lokasi'));
        locationBlock.append(makeText('p', 'mt-1 text-sm text-slate-700', lokasi));

        const purposeBlock = document.createElement('div');
        purposeBlock.className = 'rounded-lg bg-slate-50 p-3';
        purposeBlock.append(makeText('p', 'text-xs font-semibold uppercase tracking-wide text-slate-500', 'Tujuan'));
        purposeBlock.append(makeText('p', 'mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700', tujuan));

        const resultBlock = document.createElement('div');
        resultBlock.className = 'rounded-lg bg-slate-50 p-3';
        resultBlock.append(makeText('p', 'text-xs font-semibold uppercase tracking-wide text-slate-500', 'Hasil'));
        resultBlock.append(makeText('p', 'mt-1 whitespace-pre-line text-sm leading-relaxed text-slate-700', hasil));

        details.replaceChildren(locationBlock, purposeBlock, resultBlock);
        if (biaya) {
            const costBlock = document.createElement('p');
            costBlock.className = 'text-sm text-slate-500';
            costBlock.append(makeText('span', 'font-semibold text-slate-600', 'Biaya: '));
            costBlock.append(document.createTextNode(biaya));
            details.append(costBlock);
        }
        card.append(header, details);
        return card;
    };

    const resetEditor = () => {
        form.reset();
        editingCard = null;
        heading.textContent = 'Tambah Log Bimbingan';
        submitLabel.textContent = 'Tambah Log';
        cancelEdit.classList.add('hidden');
        cancelEdit.classList.remove('inline-flex');
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        if (!form.reportValidity()) return;

        const data = new FormData(form);
        const entry = {
            waktu: String(data.get('waktu') || ''),
            lokasi: String(data.get('lokasi') || '').trim(),
            tujuan: String(data.get('tujuan') || '').trim(),
            hasil: String(data.get('hasil') || '').trim(),
            biaya: String(data.get('biaya') || '').trim()
        };

        emptyState?.classList.add('hidden');
        if (editingCard) {
            const replacement = createCard(entry);
            editingCard.replaceWith(replacement);
            resetEditor();
            showToast('Log bimbingan berhasil diperbarui (Mockup)');
        } else {
            list.prepend(createCard(entry));
            form.reset();
            showToast('Log bimbingan berhasil ditambahkan (Mockup)');
        }
        updateCount();
    });

    list.addEventListener('click', (event) => {
        const editButton = event.target.closest('[data-edit-card]');
        if (editButton) {
            editingCard = editButton.closest('.mock-log-card');
            form.elements.waktu.value = editingCard.dataset.waktu || '';
            form.elements.lokasi.value = editingCard.dataset.lokasi || '';
            form.elements.tujuan.value = editingCard.dataset.tujuan || '';
            form.elements.hasil.value = editingCard.dataset.hasil || '';
            form.elements.biaya.value = editingCard.dataset.biaya || '';
            heading.textContent = 'Edit Log Bimbingan';
            submitLabel.textContent = 'Simpan Perubahan';
            cancelEdit.classList.remove('hidden');
            cancelEdit.classList.add('inline-flex');
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            form.elements.waktu.focus({ preventScroll: true });
            return;
        }

        const button = event.target.closest('[data-delete-card]');
        if (!button) return;
        const card = button.closest('.mock-log-card');
        if (editingCard === card) resetEditor();
        card?.remove();
        updateCount();
    });

    cancelEdit.addEventListener('click', resetEditor);

    updateCount();
})();
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
