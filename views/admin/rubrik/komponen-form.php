<?php
$page = 'rubrik';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Komponen Penilaian' : 'Tambah Komponen Penilaian') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$old = $old ?? [];
$rubrik = $rubrik ?? [];
$component = $component ?? [];
$parameterUjiOptions = is_array($parameterUjiOptions ?? null) ? $parameterUjiOptions : [];
$val = static fn(string $key, $default = ''): string => (string) ($old[$key] ?? $default);
$isSempro = ($rubrik['tipe'] ?? '') === 'sempro';

$rawComponentWeight = (float) ($component['bobot'] ?? 0);
$componentWeightPct = $rawComponentWeight > 1.000001 ? $rawComponentWeight : $rawComponentWeight * 100;
$weightUsed = (float) ($bobotTotal ?? 0) - ($isEdit ? $componentWeightPct : 0);
$remainingWeight = max(0, round(100 - $weightUsed, 2));

$componentMaxScore = (float) ($component['max_nilai'] ?? 0);
$maxScoreUsed = (float) ($maxNilaiTotal ?? 0) - ($isEdit ? $componentMaxScore : 0);
$remainingMaxScore = max(0, round(100 - $maxScoreUsed, 2));

$action = $isEdit
    ? BASE_URL . '/admin/rubrik/' . rawurlencode((string) ($rubrik['id'] ?? '')) . '/komponen/' . rawurlencode((string) ($component['id'] ?? '')) . '/update'
    : BASE_URL . '/admin/rubrik/' . rawurlencode((string) ($rubrik['id'] ?? '')) . '/komponen/store';
$inputClass = 'block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition';
$labelClass = 'text-xs font-semibold uppercase tracking-wider text-slate-700';
?>

<div class="font-sans max-w-3xl mx-auto space-y-6">
    <header class="flex items-center gap-3">
        <a href="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode((string) ($rubrik['id'] ?? '')) ?>" class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300 transition-colors" aria-label="Kembali ke rubrik">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5M12 5l-7 7 7 7"></path></svg>
        </a>
        <div>
            <h1 class="text-xl font-bold text-slate-800 tracking-tight"><?= $isEdit ? 'Edit Komponen Penilaian' : 'Tambah Komponen Penilaian' ?></h1>
            <p class="text-sm text-slate-500 mt-1">Untuk Rubrik: <span class="font-semibold text-slate-700"><?= htmlspecialchars($rubrik['nama'] ?? '-') ?></span></p>
        </div>
    </header>

    <?php if (!empty($errors)): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm" role="alert">
            <p class="font-bold mb-1">Periksa kembali data komponen:</p>
            <ul class="list-disc list-inside space-y-1 text-xs"><?php foreach ($errors as $message): ?><li><?= htmlspecialchars($message) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form action="<?= $action ?>" method="POST" class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
        <?= Auth::csrfField() ?>
        <div class="space-y-5">
            <div class="flex flex-col gap-1.5">
                <label for="nama" class="<?= $labelClass ?>">Nama Komponen <span class="text-red-500">*</span></label>
                <input id="nama" name="nama" type="text" maxlength="150" required value="<?= htmlspecialchars($val('nama', $component['nama'] ?? '')) ?>" placeholder="Contoh: Penguasaan Materi" class="<?= $inputClass ?>">
            </div>

            <?php if ($isSempro): ?>
                <div class="flex flex-col gap-1.5">
                    <label for="bobot" class="<?= $labelClass ?>">Bobot (%) <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input id="bobot" name="bobot" type="number" min="0.01" max="<?= htmlspecialchars((string) $remainingWeight) ?>" step="any" required value="<?= htmlspecialchars($val('bobot', $isEdit ? (string) $componentWeightPct : '')) ?>" placeholder="Masukkan bobot komponen" class="<?= $inputClass ?> appearance-none pr-20">
                        <div class="absolute inset-y-0 right-2 flex items-center gap-1">
                            <span class="text-sm font-semibold text-slate-400 mr-1" aria-hidden="true">%</span>
                            <div class="flex flex-col">
                                <button type="button" data-weight-step="1" class="inline-flex h-4 w-6 items-center justify-center text-slate-400 hover:text-primary focus:outline-none focus:text-primary" aria-label="Naikkan bobot 1"><svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 12.78a.75.75 0 001.06 0L10 9.06l3.72 3.72a.75.75 0 101.06-1.06l-4.25-4.25a.75.75 0 00-1.06 0l-4.25 4.25a.75.75 0 000 1.06z" clip-rule="evenodd"/></svg></button>
                                <button type="button" data-weight-step="-1" class="inline-flex h-4 w-6 items-center justify-center text-slate-400 hover:text-primary focus:outline-none focus:text-primary" aria-label="Turunkan bobot 1"><svg class="h-3 w-3 rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M5.22 12.78a.75.75 0 001.06 0L10 9.06l3.72 3.72a.75.75 0 101.06-1.06l-4.25-4.25a.75.75 0 00-1.06 0l-4.25 4.25a.75.75 0 000 1.06z" clip-rule="evenodd"/></svg></button>
                            </div>
                        </div>
                    </div>
                    <p class="text-xs text-slate-500">Total bobot saat ini <?= number_format((float) ($bobotTotal ?? 0), 2) ?>%; sisa bobot <?= number_format($remainingWeight, 2) ?>%. Nilai Min otomatis = Bobot dan Nilai Maks otomatis = Bobot &times; 5.</p>
                </div>
            <?php else: ?>
                <div class="flex flex-col gap-1.5">
                    <label for="parameter_uji" class="<?= $labelClass ?>">Parameter Uji</label>
                    <input id="parameter_uji" name="parameter_uji" type="text" maxlength="150" list="parameter-uji-list" value="<?= htmlspecialchars($val('parameter_uji', $component['parameter_uji'] ?? '')) ?>" placeholder="Contoh: Presentasi, Produk / Sistem, Laporan" class="<?= $inputClass ?>">
                    <?php if (!empty($parameterUjiOptions)): ?>
                        <datalist id="parameter-uji-list">
                            <?php foreach ($parameterUjiOptions as $paramOption): ?>
                                <option value="<?= htmlspecialchars((string) $paramOption) ?>"></option>
                            <?php endforeach; ?>
                        </datalist>
                    <?php endif; ?>
                    <p class="text-xs text-slate-400">Opsional. Digunakan sebagai kategori komponen pada rubrik skripsi.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="flex flex-col gap-1.5">
                        <label for="min_nilai" class="<?= $labelClass ?>">Nilai Min <span class="text-red-500">*</span></label>
                        <input id="min_nilai" name="min_nilai" type="number" min="0" step="0.01" required value="<?= htmlspecialchars($val('min_nilai', $isEdit ? (string) ($component['min_nilai'] ?? '0') : '0')) ?>" placeholder="0" class="<?= $inputClass ?>">
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <label for="max_nilai" class="<?= $labelClass ?>">Nilai Maks <span class="text-red-500">*</span></label>
                        <input id="max_nilai" name="max_nilai" type="number" min="0.01" max="<?= htmlspecialchars((string) $remainingMaxScore) ?>" step="0.01" required value="<?= htmlspecialchars($val('max_nilai', $isEdit ? (string) ($component['max_nilai'] ?? '') : '')) ?>" placeholder="Masukkan nilai maksimal" class="<?= $inputClass ?>">
                    </div>
                </div>
                <p class="text-xs text-slate-500">Total nilai maksimal saat ini <?= number_format((float) ($maxNilaiTotal ?? 0), 2) ?> / 100; sisa kuota nilai maksimal <?= number_format($remainingMaxScore, 2) ?>.</p>
            <?php endif; ?>
        </div>

        <div class="mt-8 pt-5 border-t border-slate-100 flex items-center justify-end gap-3">
            <a href="<?= BASE_URL ?>/admin/rubrik/<?= rawurlencode((string) ($rubrik['id'] ?? '')) ?>" class="inline-flex items-center justify-center px-5 py-2.5 rounded-lg border border-slate-300 bg-white text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-300 transition-colors">Batal</a>
            <button type="submit" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-lg bg-primary hover:bg-primaryhover text-sm font-semibold text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/40 transition-colors">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11z"></path><path d="M17 21v-8H7v8M7 3v5h8"></path></svg>
                <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Komponen' ?>
            </button>
        </div>
    </form>
</div>

<script>
  document.querySelectorAll('[data-weight-step]').forEach(function (button) {
    button.addEventListener('click', function () {
      var input = document.getElementById('bobot');
      if (!input) return;
      var current = parseFloat(input.value);
      if (!Number.isFinite(current)) current = 0;
      var next = Math.max(parseFloat(input.min) || 0, Math.min(parseFloat(input.max) || 100, current + Number(button.dataset.weightStep)));
      input.value = Number.isInteger(next) ? String(next) : String(Number(next.toFixed(2)));
      input.dispatchEvent(new Event('input', { bubbles: true }));
      input.dispatchEvent(new Event('change', { bubbles: true }));
    });
  });
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
