<?php
$page  = 'dosen';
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
        <?= htmlspecialchars($activeTaText ?? 'Data Master', ENT_QUOTES, 'UTF-8') ?>
      </span>
    </div>

    <!-- Breadcrumb info / Total Data Badge -->
    <div class="text-xs text-slate-500 font-medium bg-white px-3 py-1.5 rounded-lg border border-slate-200 shadow-sm self-start sm:self-auto">
      Total Data: <span class="font-bold text-slate-800"><?= (int)($totalData ?? 0) ?></span> Dosen
    </div>
  </div>

  <!-- Flash Notifications -->
  <?php if (!empty($success) || !empty($successDelete)): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between shadow-sm">
      <div class="flex items-center gap-2">
        <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
        </svg>
        <span><?= htmlspecialchars($successDelete ?: $success) ?></span>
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
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
    <!-- Search Bar -->
    <form action="<?= BASE_URL ?>/admin/dosen" method="GET" class="flex w-full min-w-0 flex-1 items-center gap-2">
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
        class="block w-full pl-3.5 pr-3.5 py-2.5 bg-white border border-slate-300 rounded-lg text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition shadow-sm"
      >

    <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"></circle><path d="m20 20-4-4"></path></svg><span>Cari</span></button>
            <a href="<?= BASE_URL ?>/admin/dosen" class="inline-flex shrink-0 items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset</a>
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
                      Aktif
                    </span>
                  <?php else: ?>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-500 border border-slate-200">
                      Tidak Aktif
                    </span>
                  <?php endif; ?>
                </td>

                <td class="py-4 px-6 text-right whitespace-nowrap">
                  <div class="inline-flex items-center justify-end gap-3">
                    <a href="<?= BASE_URL ?>/admin/dosen/<?= $d['id'] ?>/detail"
                       class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30"
                       title="Lihat Detail"
                       aria-label="Lihat detail dosen <?= htmlspecialchars($namaLengkap, ENT_QUOTES, 'UTF-8') ?>">
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                      </svg>
                    </a>

                    <!-- Tombol Edit: Icon Pensil -->
                    <a href="<?= BASE_URL ?>/admin/dosen/<?= $d['id'] ?>/edit" class="p-1.5 text-slate-400 hover:text-primary hover:bg-slate-100 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30" title="Edit Akun Dosen" aria-label="Edit akun dosen <?= htmlspecialchars($namaLengkap, ENT_QUOTES, 'UTF-8') ?>">
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path>
                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path>
                      </svg>
                    </a>

                    <!-- Tombol Hapus: Buka Modal Konfirmasi -->
                    <button type="button"
                            class="btn-delete-dosen p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors focus:outline-none focus:ring-2 focus:ring-red-300"
                            title="Hapus Akun Dosen"
                            aria-label="Hapus Akun Dosen <?= htmlspecialchars($namaLengkap, ENT_QUOTES, 'UTF-8') ?>"
                            data-action="<?= BASE_URL ?>/admin/dosen/<?= htmlspecialchars((string) $d['id'], ENT_QUOTES, 'UTF-8') ?>/delete"
                            data-nama="<?= htmlspecialchars($namaLengkap, ENT_QUOTES, 'UTF-8') ?>">
                      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                        <line x1="10" y1="11" x2="10" y2="17"></line>
                        <line x1="14" y1="11" x2="14" y2="17"></line>
                      </svg>
                    </button>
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

<!-- Modal Konfirmasi Hapus Dosen -->
<div id="modalDeleteDosen" class="fixed inset-0 z-50 hidden overflow-y-auto font-sans" role="dialog" aria-modal="true" aria-labelledby="modal-delete-dosen-title">
  <div id="modalDeleteDosenBackdrop" class="fixed inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity"></div>

  <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
    <div class="relative w-full max-w-md transform overflow-hidden rounded-2xl border border-slate-200 bg-white p-6 text-left shadow-xl transition-all space-y-5">
      <div class="flex items-start gap-4">
        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl bg-red-50 text-red-600">
          <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path>
            <line x1="12" y1="9" x2="12" y2="13"></line>
            <line x1="12" y1="17" x2="12.01" y2="17"></line>
          </svg>
        </div>
        <div class="min-w-0 flex-1">
          <h3 id="modal-delete-dosen-title" class="text-base font-bold text-slate-800">
            Hapus Akun Dosen
          </h3>
          <p class="mt-1 text-sm leading-relaxed text-slate-600">
            Apakah Anda yakin ingin menghapus data dosen <strong id="modalDeleteDosenName" class="text-slate-800">-</strong>? Akun akan dinonaktifkan dari sistem.
          </p>
        </div>
      </div>

      <form id="formDeleteDosen" method="POST" action="" class="flex items-center justify-end gap-3 border-t border-slate-100 pt-4">
        <?= Auth::csrfField() ?>
        <button type="button" id="btnCancelDeleteDosen"
                class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/30 disabled:cursor-not-allowed disabled:opacity-50">
          Batal
        </button>
        <button type="submit" id="btnConfirmDeleteDosen"
                class="inline-flex items-center gap-1.5 rounded-lg bg-red-600 px-4 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-red-400 disabled:cursor-not-allowed disabled:opacity-50">
          <span>Ya, Hapus</span>
        </button>
      </form>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
  const modal = document.getElementById('modalDeleteDosen');
  const backdrop = document.getElementById('modalDeleteDosenBackdrop');
  const btnCancel = document.getElementById('btnCancelDeleteDosen');
  const form = document.getElementById('formDeleteDosen');
  const nameLabel = document.getElementById('modalDeleteDosenName');
  const deleteButtons = document.querySelectorAll('.btn-delete-dosen');

  function openModal(actionUrl, dosenName) {
    if (!modal || !form) return;
    form.action = actionUrl || '';
    if (nameLabel) nameLabel.textContent = dosenName || '-';
    modal.classList.remove('hidden');
    document.body.classList.add('overflow-hidden');
    if (btnCancel) btnCancel.focus();
  }

  function closeModal() {
    if (!modal) return;
    modal.classList.add('hidden');
    document.body.classList.remove('overflow-hidden');
  }

  deleteButtons.forEach(function (btn) {
    btn.addEventListener('click', function () {
      openModal(this.dataset.action, this.dataset.nama);
    });
  });

  if (btnCancel) btnCancel.addEventListener('click', closeModal);
  if (backdrop) backdrop.addEventListener('click', closeModal);

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && modal && !modal.classList.contains('hidden')) {
      closeModal();
    }
  });
});
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
