<?php
$page = 'bimbingan';
$title = 'Detail Bimbingan Skripsi - SPIRIT Academic';
$bimbinganRoute = '/admin/skripsi/bimbingan';
require_once __DIR__ . '/../../layout/header.php';
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$dosen = trim(($request['gelar_depan'] ? $request['gelar_depan'] . ' ' : '') . ($request['dosen_nama'] ?? '-') . (!empty($request['gelar_belakang']) ? ', ' . $request['gelar_belakang'] : ''));
$status = strtolower((string) ($request['status'] ?? 'pending'));
$statusClass = match ($status) {
    'diterima' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
    default => 'border-amber-200 bg-amber-50 text-amber-700',
};
?>
<main class="mx-auto max-w-7xl space-y-6 font-sans">
  <header class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
    <div>
      <a href="<?= BASE_URL . $bimbinganRoute ?>" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"></path><path d="m12 19-7-7 7-7"></path></svg>
        Kembali ke daftar
      </a>
      <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-800">Detail Bimbingan Skripsi</h1>
    </div>
    <div class="flex items-center gap-2">
      <a href="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($request['id']) ?>/edit" class="inline-flex items-center gap-2 rounded-lg bg-primary px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
        <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>
        Edit
      </a>
      <form method="post" action="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($request['id']) ?>/delete" onsubmit="return confirm('Hapus bimbingan ini?')" class="inline">
        <?= Auth::csrfField() ?>
        <button type="submit" class="inline-flex items-center gap-2 rounded-lg border border-red-200 bg-white px-4 py-2.5 text-sm font-semibold text-red-600 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">
          <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"></path><path d="M8 6V4h8v2"></path><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6M14 11v6"></path></svg>
          Hapus
        </button>
      </form>
    </div>
  </header>

  <?php foreach (['success' => 'emerald', 'error' => 'red'] as $key => $color): if (!empty($$key)): ?>
    <div class="rounded-xl border border-<?= $color ?>-200 bg-<?= $color ?>-50 p-4 text-sm text-<?= $color ?>-800" role="<?= $key === 'error' ? 'alert' : 'status' ?>"><?= $escape($$key) ?></div>
  <?php endif; endforeach; ?>

  <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-3">
    <div class="space-y-6 lg:col-span-2">
      <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-5">
          <h2 class="text-lg font-bold text-slate-800">Data Mahasiswa</h2>
          <p class="mt-1 text-sm text-slate-500">Identitas mahasiswa dan informasi tugas akhirnya.</p>
        </div>
        <dl class="grid grid-cols-1 gap-5 p-6 sm:grid-cols-2">
          <?php foreach (['mahasiswa_nama'=>'Nama Mahasiswa','nim'=>'NIM','kelas'=>'Kelas','judul_penelitian'=>'Judul Penelitian'] as $key => $label): ?>
            <div class="<?= $key === 'judul_penelitian' ? 'sm:col-span-2' : '' ?>">
              <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500"><?= $label ?></dt>
              <dd class="mt-1.5 break-words text-sm font-semibold leading-relaxed text-slate-800"><?= nl2br($escape($request[$key] ?? '-')) ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
      </section>

      <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-5">
          <h2 class="text-lg font-bold text-slate-800">Detail Bimbingan</h2>
          <p class="mt-1 text-sm text-slate-500">Ringkasan sesi bimbingan, lokasi, tujuan, hasil, dan biaya.</p>
        </div>
        <dl class="grid grid-cols-1 gap-5 p-6 sm:grid-cols-2">
          <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal Bimbingan</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-800"><?= nl2br($escape($request['tanggal_bimbingan'] ?? '-')) ?></dd>
          </div>
          <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tahapan</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-800"><?= nl2br($escape($request['tahapan'] ?? '-')) ?></dd>
          </div>
          <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Lokasi Bimbingan</dt>
            <dd class="mt-1.5 break-words text-sm font-semibold text-slate-800"><?= $escape($request['lokasi'] ?? '-') ?></dd>
          </div>
          <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Biaya</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-800">Rp <?= number_format((float) ($request['biaya'] ?? 0), 2, ',', '.') ?></dd>
          </div>
          <div class="sm:col-span-2">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tujuan Bimbingan</dt>
            <dd class="mt-1.5 whitespace-pre-line break-words text-sm leading-relaxed text-slate-700"><?= $escape($request['tujuan'] ?? '-') ?></dd>
          </div>
          <div class="sm:col-span-2">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Hasil Bimbingan</dt>
            <dd class="mt-1.5 whitespace-pre-line break-words text-sm leading-relaxed text-slate-700"><?= $escape($request['hasil'] ?? '-') ?></dd>
          </div>
        </dl>
      </section>
    </div>

    <aside class="space-y-6">
      <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-lg font-bold text-slate-800">Status Bimbingan</h2>
        <p class="mt-4"><span class="inline-flex rounded-full border px-3 py-1 text-xs font-semibold <?= $statusClass ?>"><?= $escape(ucfirst($status)) ?></span></p>
        <dl class="mt-6 space-y-4 border-t border-slate-100 pt-5">
          <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dosen Pembimbing</dt>
            <dd class="mt-1.5 break-words text-sm font-semibold text-slate-800"><?= $escape($dosen) ?></dd>
          </div>
          <div>
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tahap</dt>
            <dd class="mt-1.5 text-sm font-semibold text-slate-800"><?= $escape($request['tahapan'] ?? '-') ?></dd>
          </div>
        </dl>
      </section>
    </aside>
  </div>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
