<?php
$page = 'penjadwalan';
$title = 'Atur Jadwal Seminar / Sidang - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$inputClass = 'block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm transition placeholder:text-slate-400 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20';
$dummyMahasiswa = [
    ['nim' => '23.11.0001', 'nama' => 'Alya Putri', 'judul' => 'Sistem Informasi Monitoring Kinerja Akademik'],
    ['nim' => '23.11.0002', 'nama' => 'Bima Pratama', 'judul' => 'Aplikasi Pengelolaan Dokumen Akademik'],
    ['nim' => '23.11.0003', 'nama' => 'Citra Lestari', 'judul' => 'Analisis Usability Layanan Akademik'],
];
$dummyDosen = ['Dr. Ratna Wulandari, M.Kom.', 'Ir. Dedi Saputra, M.T.', 'Nina Kurnia, S.Kom., M.Cs.'];
$dummyLokasi = ['Ruang A-303', 'Ruang Sidang TIK', 'Ruang B-205'];
?>

<main class="mx-auto max-w-5xl space-y-6 font-sans">
    <!-- Header halaman -->
    <header class="flex flex-col gap-3 sm:flex-row sm:items-center">
        <a href="<?= BASE_URL ?>/admin/sempro/pendaftaran" class="inline-flex w-fit items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"></path><path d="m12 19-7-7 7-7"></path></svg>
            Kembali
        </a>
        <div>
            <h1 class="text-xl font-bold tracking-tight text-slate-800 sm:text-2xl">Atur Jadwal Seminar / Sidang</h1>
            <p class="mt-1 text-sm text-slate-500">Tentukan waktu, lokasi, dan dosen penguji untuk mahasiswa.</p>
        </div>
    </header>

    <!-- Form mockup: identitas, waktu dan lokasi, lalu dosen penguji. -->
    <form id="jadwal-form" action="#" method="post" class="space-y-6">
        <!-- Informasi mahasiswa dan tipe pengajuan -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="mahasiswa-heading">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 id="mahasiswa-heading" class="text-base font-bold text-slate-800">Informasi Mahasiswa & Tipe</h2>
                <p class="mt-1 text-sm text-slate-500">Pilih mahasiswa yang akan dijadwalkan.</p>
            </div>
            <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="mahasiswa_id" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Pilih Mahasiswa <span class="text-red-500">*</span></label>
                    <select id="mahasiswa_id" name="mahasiswa_id" required class="<?= $inputClass ?>">
                        <option value="">Pilih mahasiswa</option>
                        <?php foreach ($dummyMahasiswa as $mahasiswa): ?>
                            <option value="<?= htmlspecialchars($mahasiswa['nim'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($mahasiswa['nama'] . ' — ' . $mahasiswa['nim'], ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p id="judul-mahasiswa" class="text-xs text-slate-500">Judul tugas akhir akan ditampilkan setelah mahasiswa dipilih.</p>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="tipe_pengajuan" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Tipe Pengajuan <span class="text-red-500">*</span></label>
                    <select id="tipe_pengajuan" name="tipe_pengajuan" required class="<?= $inputClass ?>">
                        <option value="seminar">Seminar Proposal</option>
                        <option value="skripsi">Sidang Skripsi</option>
                    </select>
                </div>
            </div>
        </section>

        <!-- Waktu dan lokasi -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="waktu-heading">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 id="waktu-heading" class="text-base font-bold text-slate-800">Waktu & Lokasi</h2>
                <p class="mt-1 text-sm text-slate-500">Durasi sesi ditetapkan 90 menit dari waktu mulai.</p>
            </div>
            <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-2">
                <div class="flex flex-col gap-1.5">
                    <label for="tanggal" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Tanggal <span class="text-red-500">*</span></label>
                    <input class="<?= $inputClass ?>" type="date" id="tanggal" name="tanggal" required>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="waktu_mulai" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Waktu Mulai <span class="text-red-500">*</span></label>
                    <input class="<?= $inputClass ?>" type="time" id="waktu_mulai" name="waktu_mulai" max="22:30" required>
                    <p class="text-xs text-slate-500">Pilih waktu mulai paling lambat 22.30.</p>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="waktu_selesai" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Waktu Selesai</label>
                    <input class="<?= $inputClass ?> cursor-not-allowed bg-slate-50 text-slate-600" type="time" id="waktu_selesai" name="waktu_selesai" readonly aria-readonly="true" placeholder="Otomatis dihitung">
                    <p class="text-xs text-slate-500">Otomatis diatur +90 menit dari waktu mulai.</p>
                </div>

                <div id="field-link" class="flex flex-col gap-1.5">
                    <label for="link_rapat" id="lokasi-label" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Link Zoom/Meet <span class="text-red-500">*</span></label>
                    <input class="<?= $inputClass ?>" type="url" id="link_rapat" name="link_rapat" placeholder="https://meet.google.com/..." required>
                    <p class="text-xs text-slate-500">Masukkan tautan rapat yang akan digunakan mahasiswa dan penguji.</p>
                </div>
                <div id="field-ruangan" class="hidden flex-col gap-1.5">
                    <label for="lokasi_id" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Ruangan Sidang <span class="text-red-500">*</span></label>
                    <select class="<?= $inputClass ?>" id="lokasi_id" name="lokasi_id" disabled>
                        <option value="">Pilih ruangan</option>
                        <?php foreach ($dummyLokasi as $lokasi): ?>
                            <option value="<?= htmlspecialchars($lokasi, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($lokasi, ENT_QUOTES, 'UTF-8') ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="text-xs text-slate-500">Daftar lokasi ini hanya contoh tampilan.</p>
                </div>
            </div>
        </section>

        <!-- Dosen penguji -->
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm" aria-labelledby="penguji-heading">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 id="penguji-heading" class="text-base font-bold text-slate-800">Dosen Penguji</h2>
                <p class="mt-1 text-sm text-slate-500">Urutan penguji menentukan peran pada sesi seminar atau sidang.</p>
            </div>
            <div class="grid grid-cols-1 gap-6 p-6 md:grid-cols-3">
                <?php for ($i = 1; $i <= 3; $i++): ?>
                    <div class="flex flex-col gap-1.5">
                        <label for="penguji_<?= $i ?>" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Penguji <?= $i ?><?= $i === 1 ? ' (Ketua)' : '' ?> <span class="text-red-500">*</span></label>
                        <select id="penguji_<?= $i ?>" name="penguji_<?= $i ?>" required class="<?= $inputClass ?>">
                            <option value="">Pilih dosen penguji</option>
                            <?php foreach ($dummyDosen as $index => $dosen): ?>
                                <option value="dosen-<?= $index + 1 ?>"><?= htmlspecialchars($dosen, ENT_QUOTES, 'UTF-8') ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php endfor; ?>
            </div>
            <div class="mx-6 mb-6 flex items-start gap-3 rounded-xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-600">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><path d="M12 16v-4M12 8h.01"></path></svg>
                <p>Jika mahasiswa merupakan bagian dari kelompok, semua anggota yang maju pada sesi tersebut otomatis memiliki jadwal yang sama.</p>
            </div>
        </section>

        <!-- Tombol aksi -->
        <div class="flex flex-col-reverse gap-3 pb-2 sm:flex-row sm:items-center sm:justify-end">
            <a href="<?= BASE_URL ?>/admin/sempro/pendaftaran" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</a>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M8 2v4M16 2v4M3 10h18"></path><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="m9 16 2 2 4-4"></path></svg>
                Simpan Jadwal
            </button>
        </div>
    </form>
</main>

<script>
  (function () {
    var typeSelect = document.getElementById('tipe_pengajuan');
    var startInput = document.getElementById('waktu_mulai');
    var endInput = document.getElementById('waktu_selesai');
    var linkField = document.getElementById('field-link');
    var roomField = document.getElementById('field-ruangan');
    var linkInput = document.getElementById('link_rapat');
    var roomSelect = document.getElementById('lokasi_id');

    function updateEndTime() {
      if (!startInput.value) {
        endInput.value = '';
        return;
      }

      var parts = startInput.value.split(':');
      var minutes = (Number(parts[0]) * 60) + Number(parts[1]) + 90;
      var hours = Math.floor(minutes / 60);
      var remainingMinutes = minutes % 60;
      endInput.value = String(hours).padStart(2, '0') + ':' + String(remainingMinutes).padStart(2, '0');
    }

    function updateLocationField() {
      var isSeminar = typeSelect.value === 'seminar';
      linkField.classList.toggle('hidden', !isSeminar);
      roomField.classList.toggle('hidden', isSeminar);
      roomField.classList.toggle('flex', !isSeminar);
      linkInput.disabled = !isSeminar;
      linkInput.required = isSeminar;
      roomSelect.disabled = isSeminar;
      roomSelect.required = !isSeminar;
    }

    startInput.addEventListener('input', updateEndTime);
    typeSelect.addEventListener('change', updateLocationField);
    updateEndTime();
    updateLocationField();
  })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
