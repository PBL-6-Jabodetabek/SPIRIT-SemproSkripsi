<?php
$page = 'hasil-seminar';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit' : 'Tambah') . ' Hasil Seminar Proposal - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/sempro/hasil'), '/');
require_once __DIR__ . '/../../layout/header.php';

$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$options = is_array($options ?? null) ? $options : [];
$detail = is_array($detail ?? null) ? $detail : null;
$selectedTaId = (string) ($selectedTaId ?? '');
$action = BASE_URL . $baseRoute . ($isEdit ? '/' . rawurlencode($selectedTaId) . '/update' : '/store');
?>
<div class="mx-auto max-w-5xl space-y-6 font-sans">
  <header class="flex items-center gap-3">
    <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"></path><path d="m12 19-7-7 7-7"></path></svg>
      Kembali
    </a>
    <h1 class="text-2xl font-bold tracking-tight text-slate-800"><?= $isEdit ? 'Edit' : 'Tambah' ?> Hasil Seminar Proposal</h1>
  </header>

  <?php if (!empty($error)): ?>
    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800" role="alert"><?= $escape($error) ?></div>
  <?php endif; ?>

  <?php if (!$isEdit && $detail === null): ?>
    <section class="rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="border-b border-slate-100 px-6 py-4">
        <h2 class="text-base font-bold text-slate-800">Pilih Mahasiswa</h2>
        <p class="mt-0.5 text-sm text-slate-500">Pilih mahasiswa yang sudah memiliki penguji seminar proposal dan belum memiliki nilai hasil.</p>
      </div>
      <div class="space-y-3 p-6">
        <?php if (empty($options)): ?>
          <p class="rounded-xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center text-sm text-slate-500">Semua mahasiswa yang terjadwal sudah memiliki nilai hasil atau belum memiliki penguji sempro.</p>
        <?php else: ?>
          <?php foreach ($options as $opt): ?>
            <a href="<?= BASE_URL . $baseRoute ?>/create?tugas_akhir_id=<?= rawurlencode((string) $opt['tugas_akhir_id']) ?>" class="block rounded-xl border border-slate-200 p-4 transition hover:border-primary/40 hover:bg-violet-50/40">
              <p class="font-semibold text-slate-800"><?= $escape($opt['mahasiswa_nama']) ?> (NIM <?= $escape($opt['nim']) ?>)</p>
              <p class="mt-1 text-sm text-slate-600"><?= $escape($opt['judul']) ?></p>
            </a>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>
  <?php else: ?>
    <form method="post" action="<?= $action ?>" class="space-y-6">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="tugas_akhir_id" value="<?= $escape($selectedTaId) ?>">

      <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <h2 class="text-base font-bold text-slate-800"><?= $escape($detail['mahasiswa_nama']) ?> (NIM <?= $escape($detail['nim']) ?>)</h2>
        <p class="mt-1 text-sm text-slate-600"><?= $escape($detail['judul']) ?></p>
        <div class="mt-2 flex flex-wrap gap-x-6 gap-y-1 text-xs text-slate-500">
          <span>Nilai Minimum Kelulusan: <strong class="text-slate-800"><?= number_format((float) ($detail['min_sempro'] ?? 0), 2) ?></strong></span>
          <span>Skor Maksimal: <strong class="text-slate-800"><?= number_format((float) ($detail['max_score'] ?? 0), 2) ?></strong></span>
        </div>
      </section>

      <?php $ketuaAssessor = is_array($detail['ketua_assessor'] ?? null) ? $detail['ketua_assessor'] : null; ?>
      <?php if ($ketuaAssessor !== null): $pgId = (string) $ketuaAssessor['penguji_id']; ?>
        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
          <div class="border-b border-slate-100 px-6 py-4">
            <h3 class="text-sm font-bold text-slate-800"><?= $escape($ketuaAssessor['peran_label']) ?> — <?= $escape($ketuaAssessor['dosen_nama']) ?></h3>
          </div>
          <div class="space-y-4 p-6">
            <?php foreach (($detail['components'] ?? []) as $comp): ?>
              <?php
              $cid = (string) $comp['id'];
              $compBobot = (float) ($comp['effective_bobot'] ?? ($comp['bobot'] ?? 0));
              $maxWeighted = round(5.0 * $compBobot, 2);
              $selectedScale = isset($ketuaAssessor['scores'][$cid]) ? (int) round((float) $ketuaAssessor['scores'][$cid]) : 0;
              ?>
              <div class="grid grid-cols-1 items-center gap-3 sm:grid-cols-3">
                <label for="score-<?= $escape($pgId . '-' . $cid) ?>" class="sm:col-span-2 text-sm font-medium text-slate-700">
                  <?= $escape($comp['nama']) ?>
                  <span class="block text-xs font-normal text-slate-500">Bobot: <?= $escape(rtrim(rtrim(number_format($compBobot, 2, '.', ''), '0'), '.')) ?> · Skala 1–5 (Maks: <?= $escape(rtrim(rtrim(number_format($maxWeighted, 2, '.', ''), '0'), '.')) ?>)</span>
                </label>
                <select id="score-<?= $escape($pgId . '-' . $cid) ?>" name="scores[<?= $escape($pgId) ?>][<?= $escape($cid) ?>]" data-searchable="false" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                  <option value="">Pilih skor (1–5)</option>
                  <?php for ($scale = 1; $scale <= 5; $scale++): ?>
                    <?php $weightedOpt = round($scale * $compBobot, 2); ?>
                    <option value="<?= $scale ?>" <?= $selectedScale === $scale ? 'selected' : '' ?>>
                      <?= $scale ?> (Nilai: <?= $escape(rtrim(rtrim(number_format($weightedOpt, 2, '.', ''), '0'), '.')) ?>)
                    </option>
                  <?php endfor; ?>
                </select>
              </div>
            <?php endforeach; ?>
            <div class="pt-3 border-t border-slate-100">
              <label for="note-<?= $escape($pgId) ?>" class="mb-1.5 block text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan / Revisi</label>
              <textarea id="note-<?= $escape($pgId) ?>" name="notes[<?= $escape($pgId) ?>]" rows="2" class="block w-full rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><?= $escape($ketuaAssessor['catatan'] ?? '') ?></textarea>
            </div>
          </div>
        </section>
      <?php endif; ?>

      <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
        <label for="keputusan" class="mb-1.5 block text-sm font-semibold text-slate-700">Keputusan Kelulusan (Opsional)</label>
        <select id="keputusan" name="keputusan" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20 sm:w-80">
          <option value="">-- Pertahankan status tugas akhir saat ini --</option>
          <option value="revisi_proposal" <?= ($detail['status_ta'] ?? '') === 'revisi_proposal' ? 'selected' : '' ?>>Lulus (Revisi Proposal)</option>
          <option value="bimbingan_proposal" <?= ($detail['status_ta'] ?? '') === 'bimbingan_proposal' ? 'selected' : '' ?>>Tidak Lulus (Kembali ke Bimbingan)</option>
        </select>
      </section>

      <div class="flex justify-end gap-3">
        <a href="<?= BASE_URL . $baseRoute ?>" class="rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
        <button type="submit" class="rounded-lg bg-primary px-6 py-2.5 text-sm font-semibold text-white hover:bg-primaryhover">Simpan Hasil</button>
      </div>
    </form>
  <?php endif; ?>
</div>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
