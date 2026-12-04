<?php
$page = 'revisi-skripsi';
$title = 'Daftar Revisi Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');

// Mapping data riil $revisiList dari database (tanpa dummy fallback)
$students = [];
if (!empty($revisiList) && is_array($revisiList)) {
    foreach ($revisiList as $item) {
        $isAccepted = !empty($item['revisi_status']);

        $students[] = [
            'id'                      => (string) ($item['revisi_id'] ?? ($item['id'] ?? '')),
            'nama_mahasiswa'          => (string) ($item['nama_mahasiswa'] ?? ($item['nama'] ?? '-')),
            'nim'                     => (string) ($item['nim'] ?? '-'),
            'prodi'                   => (string) ($item['nama_prodi'] ?? ($item['prodi'] ?? '-')),
            'judul'                   => (string) ($item['judul_skripsi'] ?? ($item['judul'] ?? '-')),
            'tanggal_sidang'          => (string) ($item['tanggal_format'] ?? ($item['tanggal_pengajuan'] ?? '-')),
            'status_revisi'           => (string) ($item['status_label'] ?? ($isAccepted ? 'Diterima' : 'Menunggu Review')),
            'status_badge'            => (string) ($item['status_badge'] ?? ($isAccepted ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-amber-200 bg-amber-50 text-amber-800')),
            'is_accepted'             => $isAccepted,
            'peran_label'             => (string) ($item['peran_label'] ?? 'Dosen'),
            'is_pembimbing'           => !empty($item['is_pembimbing']),
            'is_rejected'             => !empty($item['is_rejected']),
            'can_approve'             => !empty($item['can_approve']),
            'all_examiners_approved'  => !empty($item['all_examiners_approved']),
            'examiner_approved_count' => (int) ($item['examiner_approved_count'] ?? 0),
            'examiner_total_count'    => (int) ($item['examiner_total_count'] ?? 3),
        ];
    }
}
$pendingCount = count(array_filter($students, static fn (array $r): bool => empty($r['is_accepted']) && empty($r['is_rejected'])));
?>

<div class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Notifikasi Sukses / Error -->
    <?php if (!empty($success)): ?>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800 flex items-start gap-3" role="status">
            <svg class="h-5 w-5 shrink-0 text-emerald-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div><?= $escape($success) ?></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 flex items-start gap-3" role="alert">
            <svg class="h-5 w-5 shrink-0 text-red-600 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div><?= $escape($error) ?></div>
        </div>
    <?php endif; ?>

    <!-- Header Halaman Antrean Revisi -->
    <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <div class="flex items-center gap-2">
                <span class="rounded-lg bg-primary/10 px-2.5 py-1 text-xs font-semibold text-primary">
                    Penguji &amp; Pembimbing
                </span>
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-800">
                    Sidang Skripsi
                </span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-800 mt-2">
                Daftar Revisi Sidang Skripsi
            </h1>
            <p class="text-xs text-slate-500 mt-1 leading-relaxed">
                Ketua Penguji, Penguji 2, dan Penguji 3 menyetujui revisi terlebih dahulu. Setelah seluruh penguji menyetujui, Dosen Pembimbing menyetujui revisi sebagai penutup hingga mahasiswa dinyatakan <strong>Lulus</strong>.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-slate-800 shadow-sm">
                <span>Menunggu Review:</span>
                <strong class="rounded-md bg-amber-50 px-2 py-0.5 text-amber-800 border border-amber-200"><?= $pendingCount ?> Mahasiswa</strong>
            </span>
        </div>
    </header>

    <div class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:flex-row sm:items-center">
        <label class="relative block min-w-0 flex-1">
            <span class="sr-only">Cari mahasiswa atau NIM</span>
            <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="8"></circle><path d="m21 21-4.3-4.3"></path></svg>
            <input
                type="text"
                id="tableSearchInput"
                placeholder="Cari mahasiswa / NIM..."
                class="block w-full rounded-lg border border-slate-300 bg-white py-2.5 pl-3.5 pr-4 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
            >
        </label>
        <div class="flex shrink-0 gap-2">
            <button type="button" onclick="document.getElementById('tableSearchInput').dispatchEvent(new Event('input', { bubbles: true }))" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
            <button type="button" onclick="const field = document.getElementById('tableSearchInput'); field.value = ''; field.dispatchEvent(new Event('input', { bubbles: true })); field.focus()" class="inline-flex h-10 shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</button>
        </div>
    </div>

    <!-- Card Tabel Antrean Mahasiswa -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="heading-antrean-revisi">
        <div class="border-b border-slate-100 p-5 sm:px-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 id="heading-antrean-revisi" class="text-base font-bold text-slate-800">
                    Pengajuan Revisi Mahasiswa Bimbingan
                </h2>
                <p class="text-xs text-slate-500 mt-0.5">
                    Pastikan seluruh catatan perbaikan dari dewan penguji telah diselesaikan sebelum menyetujui revisi.
                </p>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm" id="tableRevisiSkripsi">
                <thead class="border-b border-slate-200 bg-slate-50/70 text-xs font-bold uppercase tracking-wider text-slate-500">
                    <tr>
                        <th scope="col" class="w-12 px-4 py-3.5 text-center">No</th>
                        <th scope="col" class="px-5 py-3.5">Nama Mahasiswa</th>
                        <th scope="col" class="min-w-64 px-5 py-3.5">Judul Skripsi</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5">Tanggal Pengajuan</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5">Status Revisi</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                                Tidak ada antrean revisi sidang skripsi yang menunggu konfirmasi saat ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $index => $row): ?>
                            <tr class="transition-colors hover:bg-slate-50/60 table-row-item">
                                <td class="px-4 py-4 text-center font-bold text-slate-500">
                                    <?= $index + 1 ?>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-slate-800 text-sm"><?= $escape($row['nama_mahasiswa']) ?></p>
                                    <p class="mt-0.5 text-slate-500 font-medium">NIM <?= $escape($row['nim']) ?> · <?= $escape($row['prodi']) ?></p>
                                </td>
                                <td class="px-5 py-4 max-w-md">
                                    <p class="font-medium text-slate-800 leading-relaxed line-clamp-2">
                                        <?= $escape($row['judul']) ?>
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <p class="font-bold text-slate-800"><?= $escape($row['tanggal_sidang']) ?></p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <span class="inline-flex items-center rounded-lg border px-2.5 py-1 text-xs font-semibold <?= $escape($row['status_badge']) ?>">
                                        <?= $escape($row['status_revisi']) ?>
                                    </span>
                                    <p class="mt-1 text-[11px] font-medium text-slate-500">
                                        Peran: <span class="font-semibold text-slate-700"><?= $escape($row['peran_label']) ?></span>
                                        · Penguji ACC: <span class="font-semibold text-slate-700"><?= (int) $row['examiner_approved_count'] ?>/<?= (int) $row['examiner_total_count'] ?></span>
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a href="<?= BASE_URL ?>/dosen/skripsi/revisi/<?= rawurlencode($row['id']) ?>"
                                           class="inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white px-3 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30">
                                            Detail
                                        </a>
                                        <?php if (empty($row['is_accepted'])): ?>
                                            <?php if (!empty($row['is_rejected'])): ?>
                                                <button
                                                    type="button"
                                                    disabled
                                                    title="Revisi telah ditolak dan menunggu mahasiswa mengirim ulang catatan revisi"
                                                    class="inline-flex cursor-not-allowed items-center justify-center gap-1.5 rounded-lg border border-red-200 bg-red-50 px-3.5 py-2 text-xs font-semibold text-red-700 opacity-85"
                                                >
                                                    <span>Menunggu Kirim Ulang</span>
                                                </button>
                                            <?php elseif (!empty($row['can_approve'])): ?>
                                                <button
                                                    type="button"
                                                    class="btn-konfirmasi-selesai inline-flex items-center justify-center gap-1.5 rounded-lg bg-emerald-600 px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400"
                                                    data-id="<?= $escape($row['id']) ?>"
                                                    data-nama="<?= $escape($row['nama_mahasiswa']) ?>"
                                                    data-nim="<?= $escape($row['nim']) ?>"
                                                    data-judul="<?= $escape($row['judul']) ?>"
                                                >
                                                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                        <polyline points="20 6 9 17 4 12"></polyline>
                                                    </svg>
                                                    <span><?= !empty($row['is_pembimbing']) ? 'Tutup Revisi & Lulus' : 'Konfirmasi Selesai' ?></span>
                                                </button>
                                            <?php else: ?>
                                                <button
                                                    type="button"
                                                    disabled
                                                    title="Menunggu persetujuan seluruh dosen penguji (<?= (int) $row['examiner_approved_count'] ?>/<?= (int) $row['examiner_total_count'] ?>)"
                                                    class="inline-flex cursor-not-allowed items-center justify-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-700 opacity-80"
                                                >
                                                    <span>Menunggu Penguji (<?= (int) $row['examiner_approved_count'] ?>/<?= (int) $row['examiner_total_count'] ?>)</span>
                                                </button>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <footer class="border-t border-slate-100 bg-slate-50/50 p-4 px-6 text-xs text-slate-500 flex items-center justify-between">
            <span>Menampilkan <strong><?= count($students) ?></strong> pengajuan revisi</span>
            <span>SPIRIT Academic · Modul Revisi Sidang Skripsi</span>
        </footer>
    </section>
</div>

<!-- MODAL KONFIRMASI PENYELESAIAN REVISI (KETUA PENGUJI) -->
<div id="modalKonfirmasiRevisi" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <!-- Backdrop Overlay -->
    <div id="modalBackdrop" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity"></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div class="relative transform overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg space-y-5">
            <!-- Icon & Header Modal -->
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-emerald-700">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 id="modal-title" class="text-base font-bold text-slate-800">
                        Konfirmasi Persetujuan Revisi Skripsi
                    </h3>
                    <p class="text-xs text-slate-500 mt-1">
                        Verifikasi penyelesaian revisi sesuai peran Anda pada dewan penguji/pembimbing.
                    </p>
                </div>
            </div>

            <!-- Detail Mahasiswa yang Dipilih -->
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-xs space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-slate-500 font-medium">Mahasiswa:</span>
                    <span id="modalStudentName" class="font-bold text-slate-800">-</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-slate-500 font-medium">NIM:</span>
                    <span id="modalStudentNim" class="font-bold text-slate-800">-</span>
                </div>
                <div class="pt-1 border-t border-slate-200">
                    <span class="text-slate-500 font-medium block mb-0.5">Judul Skripsi:</span>
                    <p id="modalStudentTitle" class="font-medium text-slate-800 leading-relaxed line-clamp-2">-</p>
                </div>
            </div>

            <!-- Pesan Peringatan & Dampak Aksi -->
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 flex items-start gap-3">
                <svg class="h-5 w-5 shrink-0 text-amber-700 mt-0.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                <div class="space-y-1">
                    <p class="font-bold text-amber-950">
                        Pastikan seluruh catatan revisi mahasiswa sesuai peran Anda telah diselesaikan.
                    </p>
                    <p class="text-amber-800 text-xs">
                        Jika Anda Penguji, persetujuan Anda akan diteruskan ke Dosen Pembimbing setelah ketiga penguji menyetujui. Jika Anda Dosen Pembimbing (penutup revisi), persetujuan Anda resmi menyatakan mahasiswa <strong>Lulus</strong>.
                    </p>
                </div>
            </div>

            <!-- Form Submit Aksi Konfirmasi -->
            <form id="formConfirmRevisi" method="POST" action="" class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <?= Auth::csrfField() ?>

                <button
                    type="button"
                    id="btnBatalModal"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    id="btnSubmitModal"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-sm hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    Ya, Setujui Revisi
                </button>
            </form>
        </div>
    </div>
</div>

<!-- JAVASCRIPT: Logika Modal Konfirmasi & Pencarian Tabel -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modal = document.getElementById('modalKonfirmasiRevisi');
    const modalBackdrop = document.getElementById('modalBackdrop');
    const btnBatal = document.getElementById('btnBatalModal');
    const formConfirm = document.getElementById('formConfirmRevisi');
    const modalStudentName = document.getElementById('modalStudentName');
    const modalStudentNim = document.getElementById('modalStudentNim');
    const modalStudentTitle = document.getElementById('modalStudentTitle');
    const buttons = document.querySelectorAll('.btn-konfirmasi-selesai');
    const searchInput = document.getElementById('tableSearchInput');
    const baseActionUrl = <?= json_encode(BASE_URL . '/dosen/skripsi/revisi') ?>;

    function openModal(data) {
        if (!modal) return;
        if (modalStudentName) modalStudentName.textContent = data.nama || '-';
        if (modalStudentNim) modalStudentNim.textContent = data.nim || '-';
        if (modalStudentTitle) modalStudentTitle.textContent = data.judul || '-';
        
        // Arahkan action form ke endpoint bawaan: /dosen/skripsi/revisi/{id}/terima
        if (formConfirm && data.id) {
            formConfirm.action = baseActionUrl + '/' + encodeURIComponent(data.id) + '/terima';
        }
        
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
    }

    function closeModal() {
        if (!modal) return;
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
    }

    buttons.forEach(btn => {
        btn.addEventListener('click', function () {
            const data = {
                id: this.dataset.id,
                nama: this.dataset.nama,
                nim: this.dataset.nim,
                judul: this.dataset.judul,
            };
            openModal(data);
        });
    });

    if (btnBatal) {
        btnBatal.addEventListener('click', closeModal);
    }

    if (modalBackdrop) {
        modalBackdrop.addEventListener('click', closeModal);
    }

    // Tutup modal dengan tombol Escape
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
            closeModal();
        }
    });

    // Fitur Live Search Mahasiswa di Tabel
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            const rows = document.querySelectorAll('.table-row-item');

            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                if (text.includes(query)) {
                    row.style.display = '';
                } else {
                    row.style.display = 'none';
                }
            });
        });
    }
});
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
