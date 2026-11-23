<?php
$page = 'revisi-skripsi';
$title = 'Daftar Revisi Sidang Skripsi - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');

// Ambil data riil dari controller ($revisiList), jika kosong gunakan data dummy antrean
$dummyStudents = [
    [
        'id'             => 'ta-skripsi-101',
        'nama_mahasiswa' => 'Ahmad Fauzi',
        'nim'            => '2101012345',
        'prodi'          => 'Teknik Informatika',
        'judul'          => 'Rancang Bangun Sistem Informasi Manajemen Tugas Akhir dan Skripsi Berbasis Web Menggunakan Arsitektur Clean Enterprise',
        'tanggal_sidang' => '25 November 2026',
        'status_revisi'  => 'Lulus dengan Revisi',
        'status_detail'  => 'Proses Offline',
        'deadline'       => '09 Des 2026',
    ],
    [
        'id'             => 'ta-skripsi-102',
        'nama_mahasiswa' => 'Siti Aisyah Rahma',
        'nim'            => '2101012388',
        'prodi'          => 'Teknik Informatika',
        'judul'          => 'Analisis Sentimen Ulasan Pengguna Aplikasi Mobile Menggunakan Algoritma IndoBERT dan BiLSTM',
        'tanggal_sidang' => '24 November 2026',
        'status_revisi'  => 'Lulus dengan Revisi',
        'status_detail'  => 'Proses Offline',
        'deadline'       => '08 Des 2026',
    ],
    [
        'id'             => 'ta-skripsi-103',
        'nama_mahasiswa' => 'Rian Pratama',
        'nim'            => '2101012401',
        'prodi'          => 'Teknik Informatika',
        'judul'          => 'Pengembangan Model Deteksi Anomali Jaringan Berbasis Deep Autoencoder pada Lalu Lintas Cloud Computing',
        'tanggal_sidang' => '22 November 2026',
        'status_revisi'  => 'Lulus dengan Revisi',
        'status_detail'  => 'Proses Offline',
        'deadline'       => '06 Des 2026',
    ],
];

// Mapping data riil $revisiList jika tersedia dari database
$students = [];
if (!empty($revisiList) && is_array($revisiList)) {
    foreach ($revisiList as $item) {
        $students[] = [
            'id'             => $item['revisi_id'] ?? ($item['id'] ?? ''),
            'nama_mahasiswa' => $item['nama_mahasiswa'] ?? ($item['nama'] ?? '-'),
            'nim'            => $item['nim'] ?? '-',
            'prodi'          => $item['nama_prodi'] ?? ($item['prodi'] ?? 'Teknik Informatika'),
            'judul'          => $item['judul_skripsi'] ?? ($item['judul'] ?? '-'),
            'tanggal_sidang' => $item['tanggal_format'] ?? ($item['tanggal_pengajuan'] ?? date('d M Y')),
            'status_revisi'  => $item['status_label'] ?? 'Lulus dengan Revisi',
            'status_detail'  => 'Proses Offline',
            'deadline'       => date('d M Y', strtotime('+14 days')),
        ];
    }
} else {
    $students = $dummyStudents;
}
?>

<main class="mx-auto max-w-7xl space-y-6 font-sans">
    <!-- Notifikasi Sukses / Error -->
    <?php if (!empty($success)): ?>
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-semantic-success flex items-start gap-3" role="status">
            <svg class="h-5 w-5 shrink-0 text-semantic-success mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div><?= $escape($success) ?></div>
        </div>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <div class="rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-semantic-danger flex items-start gap-3" role="alert">
            <svg class="h-5 w-5 shrink-0 text-semantic-danger mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                    Khusus Ketua Penguji
                </span>
                <span class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-semibold text-neutral-dark">
                    Sidang Skripsi
                </span>
            </div>
            <h1 class="text-2xl font-bold tracking-tight text-neutral-dark mt-2">
                Antrean Konfirmasi Revisi Sidang Skripsi
            </h1>
            <p class="text-xs text-neutral-muted mt-1 leading-relaxed">
                Daftar mahasiswa yang berstatus <strong>Lulus dengan Revisi</strong>. Proses revisi naskah dilakukan secara offline. Konfirmasi penyelesaian revisi akan otomatis memperbarui Berita Acara dan menerbitkan SK Kelulusan.
            </p>
        </div>

        <div class="flex items-center gap-2">
            <span class="inline-flex items-center gap-1.5 rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs font-semibold text-neutral-dark shadow-sm">
                <span>Total Menunggu Konfirmasi:</span>
                <strong class="rounded-md bg-amber-50 px-2 py-0.5 text-amber-800 border border-amber-200"><?= count($students) ?> Mahasiswa</strong>
            </span>
        </div>
    </header>

    <!-- Card Tabel Antrean Mahasiswa -->
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="heading-antrean-revisi">
        <div class="border-b border-slate-100 p-5 sm:px-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
            <div>
                <h2 id="heading-antrean-revisi" class="text-base font-bold text-neutral-dark">
                    Mahasiswa Berstatus "Lulus dengan Revisi"
                </h2>
                <p class="text-xs text-neutral-muted mt-0.5">
                    Pastikan mahasiswa telah menyerahkan lembar pengesahan revisi fisik bertandatangan lengkap sebelum melakukan konfirmasi.
                </p>
            </div>
            <div class="relative w-full sm:w-64">
                <input
                    type="text"
                    id="tableSearchInput"
                    placeholder="Cari mahasiswa / NIM..."
                    class="block w-full rounded-xl border border-slate-200 bg-white px-3.5 py-2 text-xs text-neutral-dark placeholder:text-neutral-muted transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary-light"
                >
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full border-collapse text-left text-sm" id="tableRevisiSkripsi">
                <thead class="border-b border-slate-200 bg-slate-50/70 text-xs font-bold uppercase tracking-wider text-neutral-muted">
                    <tr>
                        <th scope="col" class="w-12 px-4 py-3.5 text-center">No</th>
                        <th scope="col" class="px-5 py-3.5">Nama Mahasiswa</th>
                        <th scope="col" class="min-w-64 px-5 py-3.5">Judul Skripsi</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5">Tanggal Sidang</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5">Status Revisi</th>
                        <th scope="col" class="whitespace-nowrap px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-xs">
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="6" class="px-6 py-12 text-center text-neutral-muted">
                                Tidak ada antrean revisi sidang skripsi yang menunggu konfirmasi saat ini.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $index => $row): ?>
                            <tr class="transition-colors hover:bg-slate-50/60 table-row-item">
                                <td class="px-4 py-4 text-center font-bold text-neutral-muted">
                                    <?= $index + 1 ?>
                                </td>
                                <td class="px-5 py-4">
                                    <p class="font-bold text-neutral-dark text-sm"><?= $escape($row['nama_mahasiswa']) ?></p>
                                    <p class="mt-0.5 text-neutral-muted font-medium">NIM <?= $escape($row['nim']) ?> · <?= $escape($row['prodi']) ?></p>
                                </td>
                                <td class="px-5 py-4 max-w-md">
                                    <p class="font-medium text-neutral-dark leading-relaxed line-clamp-2">
                                        <?= $escape($row['judul']) ?>
                                    </p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <p class="font-bold text-neutral-dark"><?= $escape($row['tanggal_sidang']) ?></p>
                                    <p class="text-neutral-muted mt-0.5">Batas: <span class="text-semantic-danger font-semibold"><?= $escape($row['deadline']) ?></span></p>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4">
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center gap-1.5 rounded-lg border border-amber-200 bg-amber-50 px-2.5 py-1 text-xs font-bold text-amber-800">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                            <?= $escape($row['status_revisi']) ?>
                                        </span>
                                        <p class="text-neutral-muted text-xs pl-1">Revisi di Luar Sistem</p>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-5 py-4 text-right">
                                    <button
                                        type="button"
                                        class="btn-konfirmasi-selesai inline-flex items-center justify-center gap-1.5 rounded-xl bg-emerald-600 px-3.5 py-2.5 text-xs font-bold text-white shadow-xs transition hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400"
                                        data-id="<?= $escape($row['id']) ?>"
                                        data-nama="<?= $escape($row['nama_mahasiswa']) ?>"
                                        data-nim="<?= $escape($row['nim']) ?>"
                                        data-judul="<?= $escape($row['judul']) ?>"
                                    >
                                        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                            <polyline points="20 6 9 17 4 12"></polyline>
                                        </svg>
                                        <span>Konfirmasi Revisi Selesai</span>
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <footer class="border-t border-slate-100 bg-slate-50/50 p-4 px-6 text-xs text-neutral-muted flex items-center justify-between">
            <span>Menampilkan <strong><?= count($students) ?></strong> mahasiswa dalam antrean</span>
            <span>SPIRIT Academic · Modul Revisi Sidang Skripsi</span>
        </footer>
    </section>
</main>

<!-- MODAL KONFIRMASI PENYELESAIAN REVISI (KHUSUS KETUA PENGUJI) -->
<div id="modalKonfirmasiRevisi" class="fixed inset-0 z-50 hidden overflow-y-auto" role="dialog" aria-modal="true" aria-labelledby="modal-title">
    <!-- Backdrop Overlay -->
    <div id="modalBackdrop" class="fixed inset-0 bg-neutral-dark/40 backdrop-blur-xs transition-opacity"></div>

    <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
        <div class="relative transform overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg space-y-5">
            <!-- Icon & Header Modal -->
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-100 text-semantic-success">
                    <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                        <polyline points="22 4 12 14.01 9 11.01"></polyline>
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <h3 id="modal-title" class="text-base font-bold text-neutral-dark">
                        Konfirmasi Penyelesaian Revisi Sidang Skripsi
                    </h3>
                    <p class="text-xs text-neutral-muted mt-1">
                        Verifikasi persetujuan akhir dari Ketua Penguji.
                    </p>
                </div>
            </div>

            <!-- Detail Mahasiswa yang Dipilih -->
            <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 text-xs space-y-1.5">
                <div class="flex justify-between">
                    <span class="text-neutral-muted font-medium">Mahasiswa:</span>
                    <span id="modalStudentName" class="font-bold text-neutral-dark">-</span>
                </div>
                <div class="flex justify-between">
                    <span class="text-neutral-muted font-medium">NIM:</span>
                    <span id="modalStudentNim" class="font-bold text-neutral-dark">-</span>
                </div>
                <div class="pt-1 border-t border-slate-200">
                    <span class="text-neutral-muted font-medium block mb-0.5">Judul Skripsi:</span>
                    <p id="modalStudentTitle" class="font-medium text-neutral-dark leading-relaxed line-clamp-2">-</p>
                </div>
            </div>

            <!-- Pesan Peringatan & Dampak Aksi Sesuai Instruksi Jira -->
            <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 flex items-start gap-3">
                <svg class="h-5 w-5 shrink-0 text-amber-700 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                <div class="space-y-1">
                    <p class="font-bold text-amber-950">
                        Tindakan ini akan mengupdate Berita Acara dan mengirim Surat Keputusan (SK) secara otomatis ke mahasiswa. Lanjutkan?
                    </p>
                    <p class="text-amber-800 text-xs">
                        Status tugas akhir mahasiswa akan resmi dinyatakan <strong>Lulus Sidang</strong> secara permanen.
                    </p>
                </div>
            </div>

            <!-- Form Submit Aksi Konfirmasi -->
            <form id="formConfirmRevisi" method="POST" action="" class="flex items-center justify-end gap-3 pt-3 border-t border-slate-100">
                <?= Auth::csrfField() ?>
                <input type="hidden" name="catatan_dosen" value="Revisi skripsi telah diperiksa offline dan dikonfirmasi selesai.">

                <button
                    type="button"
                    id="btnBatalModal"
                    class="rounded-xl border border-slate-200 bg-white px-4 py-2.5 text-xs font-bold text-neutral-dark hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary-light"
                >
                    Batal
                </button>
                <button
                    type="submit"
                    id="btnSubmitModal"
                    class="inline-flex items-center gap-1.5 rounded-xl bg-emerald-600 px-4 py-2.5 text-xs font-bold text-white shadow-xs hover:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-400"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="20 6 9 17 4 12"></polyline>
                    </svg>
                    Ya, Konfirmasi &amp; Terbitkan SK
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
