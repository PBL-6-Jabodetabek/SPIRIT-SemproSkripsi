<?php
$page   = 'lokasi';
$isEdit = !empty($isEdit);
$title  = ($isEdit ? 'Edit Lokasi' : 'Tambah Lokasi') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$lokasi = $lokasi ?? [];
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <!-- Header halaman -->
    <div class="flex items-center gap-3">
        <a href="<?= BASE_URL ?>/admin/lokasi" class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300" aria-label="Kembali ke daftar lokasi">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M19 12H5M12 5l-7 7 7 7"></path></svg>
        </a>
        <div>
            <h1 class="text-xl font-bold text-slate-800 leading-tight"><?= $isEdit ? 'Edit Lokasi' : 'Tambah Lokasi' ?></h1>
            <p class="text-sm text-slate-500 mt-0.5">Lengkapi informasi lokasi seminar atau sidang.</p>
        </div>
    </div>

    <!-- Form lokasi -->
    <form action="#" method="post" class="space-y-6">
        <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-800">Informasi Lokasi</h2>
                <p class="text-xs text-slate-500 mt-1">Masukkan nama dan jenis lokasi yang akan digunakan.</p>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="md:col-span-2 flex flex-col gap-1.5">
                    <label for="nama_lokasi" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Nama Lokasi <span class="text-red-500">*</span></label>
                    <input type="text" id="nama_lokasi" name="nama_lokasi" value="<?= htmlspecialchars($lokasi['nama'] ?? '') ?>" placeholder="Contoh: Ruang A-303" required class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition">
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="tipe" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Tipe Lokasi <span class="text-red-500">*</span></label>
                    <select id="tipe" name="tipe" required class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition">
                        <option value="">Pilih tipe lokasi</option>
                        <option value="Offline" <?= ($lokasi['tipe'] ?? '') === 'Offline' ? 'selected' : '' ?>>Offline</option>
                        <option value="Online" <?= ($lokasi['tipe'] ?? '') === 'Online' ? 'selected' : '' ?>>Online</option>
                    </select>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="keterangan" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Link / Keterangan Tambahan <span class="text-slate-400 normal-case tracking-normal font-medium">(Opsional)</span></label>
                    <input type="text" id="keterangan" name="keterangan" value="<?= htmlspecialchars($lokasi['keterangan'] ?? '') ?>" placeholder="Contoh: tautan rapat atau lantai 3" class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition">
                </div>
            </div>
        </section>

        <!-- Aksi form -->
        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-3 pb-2">
            <a href="<?= BASE_URL ?>/admin/lokasi" class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:border-slate-400 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</a>
            <button type="submit" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white font-semibold text-sm px-6 py-2.5 rounded-lg shadow-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-primary/50">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline></svg>
                <span>Simpan</span>
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
