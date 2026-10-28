<?php
$title = 'Akun Dosen - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$currentPage = max(1, (int) ($currentPage ?? $page ?? 1));
$perPageValue = max(1, (int) ($perPage ?? 10));
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$totalDataValue = max(0, (int) ($totalData ?? 0));
$startIndex = ($currentPage - 1) * $perPageValue;

// Helper function untuk generate URL pagination
$buildPageUrl = function(int $targetPage) use ($search, $perPageValue): string {
    $params = ['page' => $targetPage];
    if (!empty($search)) {
        $params['q'] = $search;
    }
    if ($perPageValue !== 10) {
        $params['per_page'] = $perPageValue;
    }
    return BASE_URL . '/admin/dosen?' . http_build_query($params);
};
?>

<div class="space-y-6 max-w-7xl mx-auto">

  <!-- 1. Page Header -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <div class="flex items-center gap-3">
      <h1 class="text-xl font-bold text-slate-800 tracking-tight">Akun Dosen</h1>
      <span class="text-sm text-slate-400 pl-3.5 border-l border-slate-200 font-medium hidden sm:inline-block">
        Semester Ganjil 2025/2026
      </span>
    </div>

    <!-- Breadcrumb info / Total Data Badge -->
    <div class="text-xs text-slate-500 font-medium bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm self-start sm:self-auto">
      Total Data: <span class="font-bold text-slate-800"><?= (int)($totalData ?? 0) ?></span> Dosen
    </div>
  </div>

  <!-- Flash Notifications -->
  <?php if (!empty($success)): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between shadow-sm">
      <div class="flex items-center gap-2">
        <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
        </svg>
        <span><?= htmlspecialchars($success) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!empty($error)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center justify-between shadow-sm">
      <div class="flex items-center gap-2">
        <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
        </svg>
        <span><?= htmlspecialchars($error) ?></span>
      </div>
    </div>
  <?php endif; ?>

  <!-- 2. Toolbar (Search & Add Button) -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
    <!-- Search Bar -->
    <form action="<?= BASE_URL ?>/admin/dosen" method="GET" class="relative w-full sm:w-80">
      <?php if (!empty($perPage) && (int)$perPage !== 10): ?>
        <input type="hidden" name="per_page" value="<?= (int)$perPage ?>">
      <?php endif; ?>
      <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="11" cy="11" r="8"></circle>
          <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
        </svg>
      </div>
      <input 
        type="text" 
        name="q" 
        value="<?= htmlspecialchars($search ?? '') ?>" 
        placeholder="Cari Nama/NIDN..."
        class="block w-full pl-10 pr-9 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition shadow-sm"
      >
      <?php if (!empty($search)): ?>
        <a href="<?= BASE_URL ?>/admin/dosen" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600" title="Hapus pencarian">
          <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor">
            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
          </svg>
        </a>
      <?php endif; ?>
    </form>

    <!-- Tombol + Tambah Dosen -->
    <a href="<?= BASE_URL ?>/admin/dosen/create" class="inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold rounded-lg px-4 py-2.5 shadow-sm transition-colors duration-150 shrink-0">
      <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
        <line x1="12" y1="5" x2="12" y2="19"></line>
        <line x1="5" y1="12" x2="19" y2="12"></line>
      </svg>
      <span>Tambah Dosen</span>
    </a>
  </div>

  <!-- 3. Card Container Tabel (Clean Enterprise Table) -->
  <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm border-collapse">
        <!-- Header Tabel -->
        <thead class="bg-slate-50 text-slate-500 text-xs uppercase tracking-wider font-bold border-b border-slate-200">
          <tr>
            <th scope="col" class="py-3.5 px-4 text-center font-semibold w-16">No</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">Nama Dosen</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">NIDN / NIP</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">Prodi</th>
            <th scope="col" class="py-3.5 px-6 font-semibold">Peminatan</th>
            <th scope="col" class="py-3.5 px-6 font-semibold text-center">Status</th>
            <th scope="col" class="py-3.5 px-6 font-semibold text-right w-44">Aksi</th>
          </tr>
        </thead>

        <!-- Baris Tabel -->
        <tbody class="divide-y divide-slate-100">
          <?php if (empty($dosenList)): ?>
            <tr>
              <td colspan="7" class="py-12 px-6 text-center text-slate-400">
                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                  <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                  <circle cx="9" cy="7" r="4"></circle>
                  <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                  <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
                <p class="text-sm font-medium text-slate-600">Tidak ada data dosen yang ditemukan.</p>
                <p class="text-xs text-slate-400 mt-1">Coba gunakan kata kunci pencarian yang lain atau tambahkan dosen baru.</p>
              </td>
            </tr>
          <?php else: ?>
            <?php 
              $no = $startIndex;
            ?>
            <?php foreach ($dosenList as $d): ?>
              <?php 
                $no++;
                // Gabungan Gelar Depan & Belakang
                $namaLengkap = trim(($d['gelar_depan'] ? $d['gelar_depan'] . ' ' : '') . $d['nama_lengkap'] . ($d['gelar_belakang'] ? ', ' . $d['gelar_belakang'] : ''));
                $peminatan = $d['peminatan'] ?? '-';
              ?>
              <tr class="hover:bg-slate-50/50 transition-colors">
                <!-- No -->
                <td class="py-4 px-4 text-center text-slate-500 font-medium">
                  <?= $no ?>
                </td>

                <!-- Nama Dosen -->
                <td class="py-4 px-6">
                  <div class="font-semibold text-slate-800"><?= htmlspecialchars($namaLengkap) ?></div>
                  <div class="text-xs text-slate-400 mt-0.5"><?= htmlspecialchars($d['email'] ?? '-') ?></div>
                </td>

                <!-- NIDN / NIP -->
                <td class="py-4 px-6">
                  <div class="text-slate-800 font-medium"><?= htmlspecialchars($d['nidn'] ?: '-') ?></div>
                  <div class="text-xs text-slate-400 mt-0.5">NIP: <?= htmlspecialchars($d['nip'] ?: '-') ?></div>
                </td>

                <!-- Prodi -->
                <td class="py-4 px-6 text-slate-700">
                  <?= htmlspecialchars($d['nama_prodi'] ?? '-') ?>
                  <?php if (!empty($d['jenjang'])): ?>
                    <span class="text-xs text-slate-400 block"><?= htmlspecialchars($d['jenjang']) ?></span>
                  <?php endif; ?>
                </td>

                <!-- Peminatan -->
                <td class="py-4 px-6 text-slate-600">
                  <?= htmlspecialchars($peminatan) ?>
                </td>

                <td class="py-4 px-6 text-center whitespace-nowrap">
                  <?php if (!empty($d['is_active'])): ?>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-700 border border-emerald-200">
                      <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span> Aktif
                    </span>
                  <?php else: ?>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                      <span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span> Tidak Aktif
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-4 px-6 text-right whitespace-nowrap">
                  <div class="inline-flex items-center justify-end gap-3">
                    <a href="<?= BASE_URL ?>/admin/dosen/<?= $d['id'] ?>/detail"
                       class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors"
                       title="Lihat Detail">
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                    </a>

                    <!-- Tombol Edit: Icon Pensil -->
                    <a href="<?= BASE_URL ?>/admin/dosen/<?= $d['id'] ?>/edit" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors" title="Edit Akun Dosen">
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                      </svg>
                    </a>

                    <!-- Tombol Hapus: Icon Tempat Sampah -->
                    <form action="<?= BASE_URL ?>/admin/dosen/<?= $d['id'] ?>/delete" method="POST" class="inline" onsubmit="return confirm('Apakah Anda yakin ingin menghapus data dosen <?= htmlspecialchars(addslashes($d['nama_lengkap'])) ?>?');">
                      <button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Akun Dosen">
                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                          <polyline points="3 6 5 6 21 6"></polyline>
                          <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                          <line x1="10" y1="11" x2="10" y2="17"></line>
                          <line x1="14" y1="11" x2="14" y2="17"></line>
                        </svg>
                      </button>
                    </form>
                  </div>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>

    <!-- 5. Pagination (Di Bagian Bawah Card Tabel) -->
    <?php if (($totalPages ?? 1) > 1 || !empty($totalData)): ?>
      <div class="px-6 py-4 bg-white border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-4">
        <!-- Informasi Data -->
        <p class="text-xs text-slate-500">
          Menampilkan <span class="font-semibold text-slate-700"><?= !empty($dosenList) ? $startIndex + 1 : 0 ?></span> - <span class="font-semibold text-slate-700"><?= min($startIndex + $perPageValue, $totalDataValue) ?></span> dari <span class="font-semibold text-slate-700"><?= $totalDataValue ?></span> data dosen
        </p>

        <!-- Navigasi Halaman -->
        <?php if ($totalPagesValue > 1): ?>
          <nav class="inline-flex items-center gap-1">
            <!-- Tombol Previous -->
            <?php if ($currentPage > 1): ?>
              <a href="<?= $buildPageUrl($currentPage - 1) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                Sebelumnya
              </a>
            <?php else: ?>
              <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed">
                Sebelumnya
              </span>
            <?php endif; ?>

            <!-- Nomor Halaman -->
            <?php
              $startPage = max(1, $currentPage - 2);
              $endPage   = min($totalPagesValue, $currentPage + 2);
            ?>

            <?php if ($startPage > 1): ?>
              <a href="<?= $buildPageUrl(1) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50">1</a>
              <?php if ($startPage > 2): ?>
                <span class="px-1 text-slate-400 text-xs">&hellip;</span>
              <?php endif; ?>
            <?php endif; ?>

            <?php for ($i = $startPage; $i <= $endPage; $i++): ?>
              <?php if ($i === $currentPage): ?>
                <span class="w-8 h-8 flex items-center justify-center rounded-lg bg-primary text-white text-xs font-bold shadow-sm">
                  <?= $i ?>
                </span>
              <?php else: ?>
                <a href="<?= $buildPageUrl($i) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                  <?= $i ?>
                </a>
              <?php endif; ?>
            <?php endfor; ?>

            <?php if ($endPage < $totalPagesValue): ?>
              <?php if ($endPage < $totalPagesValue - 1): ?>
                <span class="px-1 text-slate-400 text-xs">&hellip;</span>
              <?php endif; ?>
              <a href="<?= $buildPageUrl($totalPagesValue) ?>" class="w-8 h-8 flex items-center justify-center rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50"><?= $totalPagesValue ?></a>
            <?php endif; ?>

            <!-- Tombol Next -->
            <?php if ($currentPage < $totalPagesValue): ?>
              <a href="<?= $buildPageUrl($currentPage + 1) ?>" class="px-3 py-1.5 rounded-lg border border-slate-300 bg-white text-xs font-medium text-slate-700 hover:bg-slate-50 transition-colors">
                Selanjutnya
              </a>
            <?php else: ?>
              <span class="px-3 py-1.5 rounded-lg border border-slate-200 bg-slate-50 text-xs font-medium text-slate-300 cursor-not-allowed">
                Selanjutnya
              </span>
            <?php endif; ?>
          </nav>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </div>

</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
