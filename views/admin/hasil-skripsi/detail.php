<?php
$page = 'hasil-skripsi';
$title = 'Detail Hasil Sidang Skripsi - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/skripsi/hasil'), '/');
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? '-'), ENT_QUOTES, 'UTF-8');
$detail = is_array($detail ?? null) ? $detail : [];
$id = (string) ($detail['tugas_akhir_id'] ?? '');
$components = is_array($detail['components'] ?? null) ? $detail['components'] : [];
$assessors = is_array($detail['assessors'] ?? null) ? $detail['assessors'] : [];
$status = (string) ($detail['status_hasil'] ?? 'Belum Dinilai');
$badgeClass = match ($status) {
    'Lulus'       => 'border-emerald-200 bg-emerald-50 text-emerald-700',
    'Tidak Lulus' => 'border-red-200 bg-red-50 text-red-700',
    default       => 'border-amber-200 bg-amber-50 text-amber-700',
};
?>
<div class="mx-auto max-w-5xl space-y-6 font-sans">
  <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <?php
      $backHref = BASE_URL . $baseRoute;
      $backLabel = 'Kembali ke Daftar Hasil Skripsi';
      require __DIR__ . '/../../components/back-button.php';
      ?>
      <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800">Detail Hasil Sidang Skripsi</h1>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold <?= $badgeClass ?>"><?= $escape($status) ?></span>
      <?php if (!empty($hasBeritaAcara)): ?>
        <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>/berita-acara" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-light">
          <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"></path>
            <circle cx="12" cy="12" r="3"></circle>
          </svg>
          <span>Lihat Berita Acara</span>
        </a>
        <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>/berita-acara?download=1" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-light">
          <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
            <polyline points="7 10 12 15 17 10"></polyline>
            <line x1="12" y1="15" x2="12" y2="3"></line>
          </svg>
          <span>Unduh Berita Acara</span>
        </a>
      <?php endif; ?>
      <?php if (!empty($hasClosedSk)): ?>
        <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>/sk?download=1" class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-4 py-2 text-xs font-semibold text-slate-700 transition hover:bg-slate-50 hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary-light">
          <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
            <polyline points="7 10 12 15 17 10"></polyline>
            <line x1="12" y1="15" x2="12" y2="3"></line>
          </svg>
          <span>Unduh SK</span>
        </a>
      <?php endif; ?>
      <a href="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>/edit" class="rounded-lg bg-primary px-4 py-2 text-xs font-semibold text-white transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary-light">Edit Nilai</a>
      <?php if ((int) ($detail['jumlah_nilai'] ?? 0) > 0): ?>
        <form method="post" action="<?= BASE_URL . $baseRoute . '/' . rawurlencode($id) ?>/delete" class="inline" onsubmit="return confirm('Hapus seluruh nilai hasil sidang skripsi mahasiswa ini?')">
          <?= Auth::csrfField() ?>
          <button type="submit" class="rounded-lg border border-red-200 bg-white px-4 py-2 text-xs font-semibold text-red-600 hover:bg-red-50">Hapus Nilai</button>
        </form>
      <?php endif; ?>
    </div>
  </header>

  <?php if (!empty($success)): ?>
    <div class="rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800" role="status"><?= $escape($success) ?></div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800" role="alert"><?= $escape($error) ?></div>
  <?php endif; ?>

  <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <h2 class="text-base font-bold text-slate-800">Informasi Mahasiswa &amp; Sidang</h2>
    <dl class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
      <div><dt class="text-xs font-semibold uppercase text-slate-400">Nama Mahasiswa</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($detail['mahasiswa_nama']) ?></dd></div>
      <div><dt class="text-xs font-semibold uppercase text-slate-400">NIM</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($detail['nim']) ?></dd></div>
      <div><dt class="text-xs font-semibold uppercase text-slate-400">Program Studi</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($detail['nama_prodi']) ?></dd></div>
      <div><dt class="text-xs font-semibold uppercase text-slate-400">Dosen Pembimbing</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($detail['pembimbing_nama']) ?></dd></div>
      <div><dt class="text-xs font-semibold uppercase text-slate-400">Tanggal &amp; Waktu</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($detail['tanggal_sidang']) ?> (<?= $escape($detail['waktu_sidang']) ?>)</dd></div>
      <div><dt class="text-xs font-semibold uppercase text-slate-400">Lokasi</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($detail['lokasi'] ?? '-') ?></dd></div>
      <div class="sm:col-span-3"><dt class="text-xs font-semibold uppercase text-slate-400">Judul Skripsi</dt><dd class="mt-1 text-sm font-semibold text-slate-800"><?= $escape($detail['judul']) ?></dd></div>
    </dl>
  </section>

  <section class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <p class="text-xs font-semibold uppercase text-slate-400">Nilai Sidang (NS)</p>
      <p class="mt-2 text-2xl font-bold text-slate-800 tabular-nums"><?= number_format((float) ($detail['ns'] ?? 0), 2) ?> <span class="text-sm font-semibold text-slate-400">/ 100</span></p>
      <p class="mt-1 text-xs text-slate-500">NRP: <?= number_format((float) ($detail['nrp'] ?? 0), 2) ?> · NRB: <?= number_format((float) ($detail['nrb'] ?? 0), 2) ?></p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <p class="text-xs font-semibold uppercase text-slate-400">Angka &amp; Huruf Mutu</p>
      <p class="mt-2 text-2xl font-bold text-primary tabular-nums"><?= $escape($detail['huruf_mutu'] ?? '-') ?> <span class="text-base font-semibold text-slate-500">(<?= number_format((float) ($detail['angka_mutu'] ?? 0), 2) ?>)</span></p>
      <p class="mt-1 text-xs text-slate-500">NS = (NRB + 2 × NRP) / 3</p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <p class="text-xs font-semibold uppercase text-slate-400">Nilai Minimum Kelulusan</p>
      <p class="mt-2 text-2xl font-bold text-slate-800 tabular-nums"><?= number_format((float) ($detail['min_skripsi'] ?? 0), 2) ?></p>
    </div>
    <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
      <p class="text-xs font-semibold uppercase text-slate-400">Status Kelulusan</p>
      <p class="mt-2"><span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold <?= $badgeClass ?>"><?= $escape($status) ?></span></p>
    </div>
  </section>

  <?php foreach ($assessors as $assessor): ?>
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="flex flex-col justify-between gap-2 border-b border-slate-100 px-6 py-4 sm:flex-row sm:items-center">
        <div>
          <h3 class="text-sm font-bold text-slate-800"><?= $escape($assessor['peran_label']) ?> — <?= $escape($assessor['dosen_nama']) ?></h3>
        </div>
        <span class="text-sm font-bold text-primary tabular-nums">NA: <?= number_format((float) ($assessor['na'] ?? 0), 2) ?> · NB: <?= number_format((float) ($assessor['nb'] ?? 0), 2) ?> · Total: <?= number_format((float) $assessor['subtotal'], 2) ?></span>
      </div>
      <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead class="border-b border-slate-200 bg-slate-50 text-xs font-semibold uppercase text-slate-500">
            <tr>
              <th scope="col" class="px-6 py-3">Komponen Penilaian</th>
              <th scope="col" class="px-6 py-3 text-center">Rentang Nilai</th>
              <th scope="col" class="px-6 py-3 text-right">Skor</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100">
            <?php foreach ($components as $comp): ?>
              <?php
              $cid = (string) $comp['id'];
              $minVal = (float) ($comp['min_nilai'] ?? 0);
              $maxVal = (float) ($comp['max_nilai'] ?? 100);
              $paramUji = trim((string) ($comp['parameter_uji'] ?? ''));
              ?>
              <tr>
                <td class="px-6 py-3 font-medium text-slate-800">
                  <?= $escape($comp['nama']) ?>
                  <?php if ($paramUji !== ''): ?>
                    <span class="block text-xs font-normal text-slate-500"><?= $escape($paramUji) ?></span>
                  <?php endif; ?>
                </td>
                <td class="px-6 py-3 text-center text-slate-500 tabular-nums"><?= number_format($minVal, 0) ?>–<?= number_format($maxVal, 0) ?></td>
                <td class="px-6 py-3 text-right font-bold text-slate-800 tabular-nums">
                  <?= isset($assessor['scores'][$cid]) ? number_format((float) $assessor['scores'][$cid], 2) : '-' ?>
                </td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <?php if (!empty($assessor['catatan'])): ?>
        <div class="border-t border-slate-100 bg-slate-50 px-6 py-3 text-xs text-slate-600">
          <span class="font-semibold text-slate-700">Catatan:</span> <?= nl2br($escape($assessor['catatan'])) ?>
        </div>
      <?php endif; ?>
    </section>
  <?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
