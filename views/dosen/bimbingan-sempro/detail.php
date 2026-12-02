<?php
$currentTipe = str_contains((string) ($basePath ?? ''), 'skripsi') ? 'skripsi' : 'sempro';
$page = $currentTipe === 'skripsi' ? 'bimbingan-skripsi' : 'bimbingan-sempro';
$routePath = rtrim((string) ($basePath ?? ($currentTipe === 'skripsi' ? '/dosen/skripsi/bimbingan' : '/dosen/sempro/bimbingan')), '/');
$title = ($title ?? 'Detail Bimbingan') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
$data = is_array($request ?? null) ? $request : [];
$jenisLabel = $currentTipe === 'skripsi' ? 'Skripsi' : 'Proposal';
$status = strtolower((string) ($data['status'] ?? 'pending'));
$statusClass = match ($status) {
    'diterima' => 'bg-emerald-50 text-emerald-700 border-emerald-200',
    default    => 'bg-amber-50 text-amber-700 border-amber-200',
};
$formatDate = static function (?string $value): string {
    if (!$value) return '-';
    $ts = strtotime($value);
    return $ts ? date('d M Y, H:i', $ts) : '-';
};
$nama = (string) ($data['mahasiswa_nama'] ?? '-');
$inisial = '';
foreach (preg_split('/\s+/', trim($nama)) ?: [] as $part) {
    if ($part !== '') { $inisial .= strtoupper(substr($part, 0, 1)); }
    if (strlen($inisial) >= 2) break;
}
$inisial = $inisial !== '' ? $inisial : 'MH';
?>

<div class="space-y-6 max-w-6xl mx-auto">

  <!-- Top Navigation & Actions -->
  <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-2">
    <a href="<?= BASE_URL . $routePath ?>" class="inline-flex items-center gap-2 text-sm font-semibold text-slate-500 hover:text-primary transition-colors focus:outline-none focus:ring-2 focus:ring-primary/30 rounded-md px-1 py-0.5">
      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"></path><path d="m12 19-7-7 7-7"></path></svg>
      <span>Kembali ke Daftar</span>
    </a>
    <div class="flex items-center gap-2.5 self-start sm:self-auto">
      <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-full text-xs font-semibold border <?= $statusClass ?>">
        <span class="w-1.5 h-1.5 rounded-full bg-current"></span>
        <?= $escape(ucfirst($status ?: 'pending')) ?>
      </span>
      <?php if ($status !== 'pending'): ?>
        <a href="<?= BASE_URL . $routePath . '/' . rawurlencode((string) ($data['id'] ?? '')) ?>/edit" class="inline-flex items-center gap-1.5 rounded-lg bg-primary px-3.5 py-2 text-xs font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
          <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>
          Edit
        </a>
      <?php endif; ?>
      <form method="post" action="<?= BASE_URL . $routePath . '/' . rawurlencode((string) ($data['id'] ?? '')) ?>/delete" onsubmit="return confirm('Hapus bimbingan ini?')" class="inline">
        <?= Auth::csrfField() ?>
        <button type="submit" class="inline-flex items-center gap-1.5 rounded-lg border border-red-200 bg-white px-3.5 py-2 text-xs font-semibold text-red-600 transition hover:bg-red-50 focus:outline-none focus:ring-2 focus:ring-red-200">
          <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
          Hapus
        </button>
      </form>
    </div>
  </div>

  <!-- Flash Messages -->
  <?php if (!empty($success)): ?>
    <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center gap-2 shadow-sm" role="status">
      <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd"/></svg>
      <span><?= $escape($success) ?></span>
    </div>
  <?php endif; ?>
  <?php if (!empty($error)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center gap-2 shadow-sm" role="alert">
      <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
      <span><?= $escape($error) ?></span>
    </div>
  <?php endif; ?>

  <!-- Card 1: Profil Mahasiswa -->
  <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6 md:p-8">
    <div class="flex flex-col sm:flex-row items-center sm:items-start gap-6 text-center sm:text-left">
      <div class="w-20 h-20 rounded-full bg-primary/10 text-primary font-bold text-2xl flex items-center justify-center border border-primary/20 shrink-0 shadow-sm">
        <?= $escape($inisial) ?>
      </div>
      <div class="flex-1 min-w-0">
        <p class="text-xs font-bold uppercase tracking-wider text-primary">Bimbingan <?= $escape($jenisLabel) ?></p>
        <h1 class="mt-1 text-2xl font-bold text-slate-800 tracking-tight"><?= $escape($nama) ?></h1>
        <div class="mt-2 flex flex-wrap items-center justify-center sm:justify-start gap-2">
          <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 bg-slate-50 border border-slate-200 px-2.5 py-1 rounded-md">
            <svg class="w-3.5 h-3.5 text-slate-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2"></rect><path d="M16 2v4M8 2v4M3 10h18"></path></svg>
            NIM <?= $escape($data['nim'] ?? '-') ?>
          </span>
          <?php if (!empty($data['kelas'])): ?>
            <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 bg-slate-50 border border-slate-200 px-2.5 py-1 rounded-md">Kelas <?= $escape($data['kelas']) ?></span>
          <?php endif; ?>
        </div>
        <?php if (!empty($data['judul_penelitian'])): ?>
          <p class="mt-4 text-sm text-slate-500 leading-relaxed"><?= $escape($data['judul_penelitian']) ?></p>
        <?php endif; ?>
      </div>
    </div>
  </section>

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

    <!-- Card 2: Detail Bimbingan -->
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
        </div>
        <h2 class="text-sm font-bold text-slate-800">Detail Bimbingan</h2>
      </div>
      <div class="p-6 space-y-4">
        <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100">
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Lokasi</span>
          <span class="text-sm font-medium text-slate-800 text-right"><?= $escape($data['lokasi'] ?? '-') ?></span>
        </div>
        <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100">
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Biaya</span>
          <span class="text-sm font-medium text-slate-800 text-right">Rp <?= number_format((float) ($data['biaya'] ?? 0), 2, ',', '.') ?></span>
        </div>
        <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100">
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tanggal</span>
          <span class="text-sm font-medium text-slate-800 text-right"><?= $escape($formatDate($data['tanggal_bimbingan'] ?? null)) ?></span>
        </div>
        <div class="flex items-start justify-between gap-4 pb-4 border-b border-slate-100">
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Tahapan</span>
          <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-primary/10 text-primary border border-primary/20">Tahap <?= $escape($data['tahapan'] ?? '-') ?></span>
        </div>
        <div class="flex items-start justify-between gap-4">
          <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status</span>
          <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold border <?= $statusClass ?>"><?= $escape(ucfirst($status ?: 'pending')) ?></span>
        </div>
      </div>
    </section>

    <!-- Card 3: Tujuan, Hasil & Keputusan -->
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"></path><path d="M16.5 3.5a2.12 2.12 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>
        </div>
        <h2 class="text-sm font-bold text-slate-800">Tujuan, Hasil &amp; Keputusan</h2>
      </div>
      <div class="p-6 space-y-4">
        <?php if ($status === 'pending'): ?>
          <?php
            $rawTgl = (string) ($data['tanggal_bimbingan'] ?? '');
            $tglInputVal = $rawTgl !== '' ? date('Y-m-d\TH:i', strtotime($rawTgl)) : date('Y-m-d\TH:i');
            $biayaInputVal = isset($data['biaya']) && $data['biaya'] !== '' ? (string) $data['biaya'] : '0';
          ?>
          <form method="post" action="<?= BASE_URL . $routePath . '/' . rawurlencode((string) ($data['id'] ?? '')) . '/terima' ?>" class="space-y-4">
            <?= Auth::csrfField() ?>
            <p class="text-xs text-slate-500">Anda dapat mengubah data bimbingan di bawah ini sebelum menerima. Baik diubah maupun tidak, status bimbingan akan menjadi <strong>Diterima</strong>.</p>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
              <div>
                <label for="review-tanggal" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Tanggal &amp; Waktu <span class="text-red-500">*</span></label>
                <input id="review-tanggal" type="datetime-local" name="tanggal_bimbingan" required value="<?= $escape($tglInputVal) ?>" class="block w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
              </div>
              <div>
                <label for="review-biaya" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Biaya (Rp)</label>
                <input id="review-biaya" type="number" step="0.01" min="0" name="biaya" value="<?= $escape($biayaInputVal) ?>" class="block w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
              </div>
            </div>
            <div>
              <label for="review-lokasi" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Lokasi Bimbingan <span class="text-red-500">*</span></label>
              <input id="review-lokasi" type="text" maxlength="255" name="lokasi" required value="<?= $escape($data['lokasi'] ?? '') ?>" class="block w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20">
            </div>
            <div>
              <label for="review-tujuan" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Tujuan Bimbingan <span class="text-red-500">*</span></label>
              <textarea id="review-tujuan" name="tujuan" rows="3" required class="block w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"><?= $escape($data['tujuan'] ?? '') ?></textarea>
            </div>
            <div>
              <label for="review-hasil" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Hasil Bimbingan <span class="text-red-500">*</span></label>
              <textarea id="review-hasil" name="hasil" rows="3" required class="block w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20"><?= $escape($data['hasil'] ?? '') ?></textarea>
            </div>
            <div class="pt-2 border-t border-slate-100">
              <button type="submit" class="w-full inline-flex items-center justify-center gap-2 bg-primary hover:bg-primaryhover text-white text-sm font-semibold px-4 py-2.5 rounded-lg shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/50 transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                Terima Bimbingan
              </button>
            </div>
          </form>
        <?php else: ?>
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Tujuan Bimbingan</p>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm text-slate-700 leading-relaxed">
              <?= !empty($data['tujuan']) ? nl2br($escape($data['tujuan'])) : '<span class="text-slate-400 italic">-</span>' ?>
            </div>
          </div>
          <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500 mb-2">Hasil Bimbingan</p>
            <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 text-sm text-slate-700 leading-relaxed">
              <?= !empty($data['hasil']) ? nl2br($escape($data['hasil'])) : '<span class="text-slate-400 italic">-</span>' ?>
            </div>
          </div>
          <div class="mt-5 pt-5 border-t border-slate-100">
            <p class="text-xs text-slate-500">Bimbingan ini sudah direview dengan status <span class="font-semibold text-slate-700"><?= $escape(ucfirst($status)) ?></span>.</p>
          </div>
        <?php endif; ?>
      </div>
    </section>

  </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
