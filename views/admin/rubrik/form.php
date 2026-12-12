<?php
$page = 'rubrik';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Rubrik' : 'Tambah Rubrik') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$old = $old ?? [];
$rubrik = $rubrik ?? [];
$tahunAkademikList = $tahunAkademikList ?? [];
$components = $components ?? [];
$val = static fn(string $key, $default = ''): string => (string) ($old[$key] ?? $default);
$action = $isEdit ? BASE_URL . '/admin/rubrik/' . rawurlencode((string) $rubrik['id']) . '/update' : BASE_URL . '/admin/rubrik/store';
$selectedAcademicYearId = $val('tahun_akademik_id', $rubrik['tahun_akademik_id'] ?? '');
$componentIds = $old['komponen_id'] ?? array_column($components, 'id');
$componentNames = $old['komponen_nama'] ?? array_column($components, 'nama');
$componentParams = $old['komponen_parameter_uji'] ?? array_column($components, 'parameter_uji');
$componentWeights = $old['komponen_bobot'] ?? array_map(static function ($item) {
  $b = (float) ($item['bobot'] ?? 0);
  return (string) ($b > 1.000001 ? $b : $b * 100);
}, $components);
$componentMinScores = $old['komponen_min_nilai'] ?? array_map(static fn($item) => (string) ((float) ($item['min_nilai'] ?? 0)), $components);
$componentMaxScores = $old['komponen_max_nilai'] ?? array_map(static fn($item) => (string) ((float) ($item['max_nilai'] ?? 100)), $components);
if (!$componentNames) $componentNames = [''];
if (!$componentIds) $componentIds = array_fill(0, count($componentNames), '');
if (!$componentParams) $componentParams = array_fill(0, count($componentNames), '');
if (!$componentWeights) $componentWeights = array_fill(0, count($componentNames), '');
if (!$componentMinScores) $componentMinScores = array_fill(0, count($componentNames), '0');
if (!$componentMaxScores) $componentMaxScores = array_fill(0, count($componentNames), '100');
$parameterUjiOptions = [];
foreach ($components as $item) {
  $param = trim((string) ($item['parameter_uji'] ?? ''));
  if ($param !== '' && !in_array($param, $parameterUjiOptions, true)) {
    $parameterUjiOptions[] = $param;
  }
}
$selectedType = $val('tipe', $rubrik['tipe'] ?? 'sempro');
if (!in_array($selectedType, ['sempro', 'skripsi'], true)) {
  $selectedType = 'sempro';
}
$rowGridClass = $selectedType === 'sempro' ? 'md:grid-cols-rubrik-sempro' : 'md:grid-cols-rubrik-skripsi';
$inputClass = 'block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition';
$mobileLabelClass = 'block md:hidden text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1';
?>
<div class="font-sans max-w-5xl mx-auto space-y-6">
  <header class="flex items-center gap-3">
    <a href="<?= BASE_URL ?>/admin/rubrik" class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-500 hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-300" aria-label="Kembali ke daftar rubrik">
      <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round">
        <path d="M19 12H5M12 19l-7-7 7-7" />
      </svg>
    </a>
    <div>
      <h1 class="text-xl font-bold text-slate-800"><?= $isEdit ? 'Edit Rubrik Penilaian' : 'Tambah Rubrik Penilaian' ?></h1>
      <p class="text-sm text-slate-500 mt-0.5">Atur informasi rubrik dan komponen penilaian.</p>
    </div>
  </header>

  <?php if (!empty($errors)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm" role="alert">
      <ul class="list-disc list-inside space-y-1"><?php foreach ($errors as $message): ?><li><?= htmlspecialchars($message) ?></li><?php endforeach; ?></ul>
    </div>
  <?php endif; ?>

  <form id="rubrik-form" action="<?= $action ?>" method="POST" class="space-y-6" novalidate>
    <?= Auth::csrfField() ?>
    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
      <h2 class="text-base font-bold text-slate-800 mb-5">Informasi Rubrik</h2>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
        <div class="flex flex-col gap-1.5 md:col-span-2">
          <label for="tahun_akademik_id" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Tahun Akademik <span class="text-red-500">*</span></label>
          <select id="tahun_akademik_id" name="tahun_akademik_id" required class="<?= $inputClass ?>">
            <option value="">-- Pilih Tahun Akademik --</option>
            <?php foreach ($tahunAkademikList as $tahunItem): ?>
              <?php $tahunLabel = $tahunItem['tahun'] . ' / ' . ($tahunItem['tahun'] + 1) . ' - ' . ucfirst((string) $tahunItem['semester']) . (!empty($tahunItem['is_active']) ? ' (Aktif)' : ''); ?>
              <option value="<?= htmlspecialchars((string) $tahunItem['id']) ?>" <?= $selectedAcademicYearId === (string) $tahunItem['id'] ? 'selected' : '' ?>><?= htmlspecialchars($tahunLabel) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="nama" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Nama Rubrik <span class="text-red-500">*</span></label>
          <input id="nama" name="nama" type="text" maxlength="150" required value="<?= htmlspecialchars($val('nama', $rubrik['nama'] ?? '')) ?>" placeholder="Contoh: Rubrik Penilaian Proposal" class="<?= $inputClass ?>">
        </div>
        <div class="flex flex-col gap-1.5">
          <label for="tipe" class="text-xs font-semibold uppercase tracking-wider text-slate-700">Tipe <span class="text-red-500">*</span></label>
          <select id="tipe" name="tipe" required class="<?= $inputClass ?>">
            <option value="sempro" <?= $selectedType === 'sempro' ? 'selected' : '' ?>>Sempro</option>
            <option value="skripsi" <?= $selectedType === 'skripsi' ? 'selected' : '' ?>>Skripsi</option>
          </select>
        </div>
      </div>
    </section>

    <section class="bg-white border border-slate-200 rounded-2xl shadow-sm p-6">
      <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-3 mb-5">
        <div>
          <h2 class="text-base font-bold text-slate-800">Komponen Penilaian</h2>
          <p class="text-xs text-slate-500 mt-1">Tambahkan komponen yang digunakan dalam rubrik.</p>
        </div>
        <div id="total-bobot-wrap" class="text-sm font-semibold text-slate-600 sm:text-right space-y-1">
          <div class="flex flex-wrap items-center sm:justify-end gap-1">
            <span id="total-primary-label"><?= $selectedType === 'sempro' ? 'Total Bobot:' : 'Total Nilai Maks:' ?></span>
            <span id="total-bobot">0</span><span id="total-primary-suffix"><?= $selectedType === 'sempro' ? '%' : ' / 100' ?></span>
          </div>
          <div class="text-xs font-medium text-slate-600">
            Rentang Total Nilai: <span id="score-range" class="font-bold text-slate-800">0–0</span>
            <span id="score-range-hint" class="text-xs font-normal text-slate-500"></span>
          </div>
        </div>
      </div>

      <div id="component-header-sempro" class="hidden <?= $selectedType === 'sempro' ? 'md:grid ' : '' ?>md:grid-cols-rubrik-sempro gap-3 items-center px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
        <span class="text-center">#</span>
        <span>Nama Komponen <span class="text-red-500">*</span></span>
        <span>Bobot (%) <span class="text-red-500">*</span></span>
        <span class="sr-only">Aksi</span>
      </div>

      <div id="component-header-skripsi" class="hidden <?= $selectedType === 'skripsi' ? 'md:grid ' : '' ?>md:grid-cols-rubrik-skripsi gap-3 items-center px-3 pb-2 text-xs font-semibold uppercase tracking-wider text-slate-500">
        <span class="text-center">#</span>
        <span>Nama Komponen <span class="text-red-500">*</span></span>
        <span>Parameter Uji</span>
        <span>Nilai Min <span class="text-red-500">*</span></span>
        <span>Nilai Maks <span class="text-red-500">*</span></span>
        <span class="sr-only">Aksi</span>
      </div>

      <div id="component-list" class="space-y-3">
        <?php foreach ($componentNames as $i => $name): ?>
          <div class="component-row grid grid-cols-1 <?= $rowGridClass ?> gap-3 items-center rounded-xl border border-slate-200 bg-white p-3">
            <input type="hidden" name="komponen_id[]" value="<?= htmlspecialchars((string) ($componentIds[$i] ?? '')) ?>">
            <span class="component-number flex items-center justify-center w-10 h-10 rounded-lg bg-slate-100 text-sm font-bold text-slate-600"><?= $i + 1 ?></span>
            <div>
              <label class="<?= $mobileLabelClass ?>">Nama Komponen <span class="text-red-500">*</span></label>
              <input name="komponen_nama[]" type="text" maxlength="150" required value="<?= htmlspecialchars((string) $name) ?>" placeholder="Nama komponen" aria-label="Nama komponen <?= $i + 1 ?>" class="component-name <?= $inputClass ?>">
            </div>
            <div class="skripsi-only-field<?= $selectedType === 'sempro' ? ' hidden' : '' ?>">
              <label class="<?= $mobileLabelClass ?>">Parameter Uji</label>
              <input name="komponen_parameter_uji[]" type="text" maxlength="150" list="parameter-uji-list" value="<?= htmlspecialchars((string) ($componentParams[$i] ?? '')) ?>" placeholder="Parameter uji (opsional)" aria-label="Parameter uji komponen <?= $i + 1 ?>" class="<?= $inputClass ?>">
            </div>
            <div class="sempro-only-field weight-field<?= $selectedType === 'skripsi' ? ' hidden' : '' ?>">
              <label class="<?= $mobileLabelClass ?>">Bobot (%) <span class="text-red-500">*</span></label>
              <div class="relative">
                <input name="komponen_bobot[]" type="number" min="0" max="100" step="any" value="<?= htmlspecialchars((string) ($componentWeights[$i] ?? '')) ?>" placeholder="Bobot" aria-label="Bobot komponen <?= $i + 1 ?>" class="component-weight <?= $inputClass ?> appearance-none pr-20">
                <div class="absolute inset-y-0 right-2 flex items-center gap-1"><span class="text-sm text-slate-400 mr-1">%</span>
                  <div class="flex flex-col"><button type="button" data-weight-step="1" class="inline-flex h-4 w-6 items-center justify-center text-slate-400 hover:text-primary focus:outline-none focus:text-primary" aria-label="Naikkan bobot 1"><svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.22 12.78a.75.75 0 001.06 0L10 9.06l3.72 3.72a.75.75 0 101.06-1.06l-4.25-4.25a.75.75 0 00-1.06 0l-4.25 4.25a.75.75 0 000 1.06z" clip-rule="evenodd" />
                      </svg></button><button type="button" data-weight-step="-1" class="inline-flex h-4 w-6 items-center justify-center text-slate-400 hover:text-primary focus:outline-none focus:text-primary" aria-label="Turunkan bobot 1"><svg class="h-3 w-3 rotate-180" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M5.22 12.78a.75.75 0 001.06 0L10 9.06l3.72 3.72a.75.75 0 101.06-1.06l-4.25-4.25a.75.75 0 00-1.06 0l-4.25 4.25a.75.75 0 000 1.06z" clip-rule="evenodd" />
                      </svg></button></div>
                </div>
              </div>
            </div>
            <div class="skripsi-only-field<?= $selectedType === 'sempro' ? ' hidden' : '' ?>">
              <label class="<?= $mobileLabelClass ?>">Nilai Min <span class="text-red-500">*</span></label>
              <input name="komponen_min_nilai[]" type="number" min="0" step="0.01" value="<?= htmlspecialchars((string) ($componentMinScores[$i] ?? '0')) ?>" placeholder="Min" aria-label="Nilai minimal komponen <?= $i + 1 ?>" class="component-min <?= $inputClass ?>">
            </div>
            <div class="skripsi-only-field<?= $selectedType === 'sempro' ? ' hidden' : '' ?>">
              <label class="<?= $mobileLabelClass ?>">Nilai Maks <span class="text-red-500">*</span></label>
              <input name="komponen_max_nilai[]" type="number" min="0.01" step="0.01" value="<?= htmlspecialchars((string) ($componentMaxScores[$i] ?? '100')) ?>" placeholder="Maks" aria-label="Nilai maksimal komponen <?= $i + 1 ?>" class="component-max <?= $inputClass ?>">
            </div>
            <button type="button" class="remove-component inline-flex items-center justify-center w-10 h-10 rounded-lg text-red-500 hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-200 disabled:opacity-40 disabled:cursor-not-allowed" aria-label="Hapus komponen">
              <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <polyline points="3 6 5 6 21 6"></polyline>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                <line x1="10" y1="11" x2="10" y2="17"></line>
                <line x1="14" y1="11" x2="14" y2="17"></line>
              </svg>
            </button>
          </div>
        <?php endforeach; ?>
      </div>
      <?php if (!empty($parameterUjiOptions)): ?>
        <datalist id="parameter-uji-list">
          <?php foreach ($parameterUjiOptions as $paramOption): ?>
            <option value="<?= htmlspecialchars($paramOption) ?>"></option>
          <?php endforeach; ?>
        </datalist>
      <?php endif; ?>
      <template id="component-template">
        <div class="component-row grid grid-cols-1 md:grid-cols-rubrik-sempro gap-3 items-center rounded-xl border border-slate-200 bg-white p-3">
          <input type="hidden" name="komponen_id[]" value="">
          <span class="component-number flex items-center justify-center w-10 h-10 rounded-lg bg-slate-100 text-sm font-bold text-slate-600"></span>
          <div>
            <label class="<?= $mobileLabelClass ?>">Nama Komponen <span class="text-red-500">*</span></label>
            <input name="komponen_nama[]" type="text" maxlength="150" required placeholder="Nama komponen" class="component-name <?= $inputClass ?>">
          </div>
          <div class="skripsi-only-field hidden">
            <label class="<?= $mobileLabelClass ?>">Parameter Uji</label>
            <input name="komponen_parameter_uji[]" type="text" maxlength="150" list="parameter-uji-list" placeholder="Parameter uji (opsional)" class="<?= $inputClass ?>">
          </div>
          <div class="sempro-only-field weight-field">
            <label class="<?= $mobileLabelClass ?>">Bobot (%) <span class="text-red-500">*</span></label>
            <div class="relative">
              <input name="komponen_bobot[]" type="number" min="0" max="100" step="any" placeholder="Bobot" class="component-weight <?= $inputClass ?> appearance-none pr-20">
              <div class="absolute inset-y-0 right-2 flex items-center gap-1"><span class="text-sm text-slate-400 mr-1">%</span>
                <div class="flex flex-col"><button type="button" data-weight-step="1" class="inline-flex h-4 w-6 items-center justify-center text-slate-400 hover:text-primary focus:outline-none focus:text-primary" aria-label="Naikkan bobot 1"><svg class="h-3 w-3" viewBox="0 0 20 20" fill="currentColor">
                      <path fill-rule="evenodd" d="M5.22 12.78a.75.75 0 001.06 0L10 9.06l3.72 3.72a.75.75 0 101.06-1.06l-4.25-4.25a.75.75 0 00-1.06 0l-4.25 4.25a.75.75 0 000 1.06z" clip-rule="evenodd" />
                    </svg></button><button type="button" data-weight-step="-1" class="inline-flex h-4 w-6 items-center justify-center text-slate-400 hover:text-primary focus:outline-none focus:text-primary" aria-label="Turunkan bobot 1"><svg class="h-3 w-3 rotate-180" viewBox="0 0 20 20" fill="currentColor">
                      <path fill-rule="evenodd" d="M5.22 12.78a.75.75 0 001.06 0L10 9.06l3.72 3.72a.75.75 0 101.06-1.06l-4.25-4.25a.75.75 0 00-1.06 0l-4.25 4.25a.75.75 0 000 1.06z" clip-rule="evenodd" />
                    </svg></button></div>
              </div>
            </div>
          </div>
          <div class="skripsi-only-field hidden">
            <label class="<?= $mobileLabelClass ?>">Nilai Min <span class="text-red-500">*</span></label>
            <input name="komponen_min_nilai[]" type="number" min="0" step="0.01" value="0" placeholder="Min" class="component-min <?= $inputClass ?>">
          </div>
          <div class="skripsi-only-field hidden">
            <label class="<?= $mobileLabelClass ?>">Nilai Maks <span class="text-red-500">*</span></label>
            <input name="komponen_max_nilai[]" type="number" min="0.01" step="0.01" value="" placeholder="Maks" class="component-max <?= $inputClass ?>">
          </div>
          <button type="button" class="remove-component inline-flex items-center justify-center w-10 h-10 rounded-lg text-red-500 hover:bg-red-50 hover:text-red-700 focus:outline-none focus:ring-2 focus:ring-red-200 disabled:opacity-40 disabled:cursor-not-allowed" aria-label="Hapus komponen"><svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polyline points="3 6 5 6 21 6"></polyline>
              <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
              <line x1="10" y1="11" x2="10" y2="17"></line>
              <line x1="14" y1="11" x2="14" y2="17"></line>
            </svg></button>
        </div>
      </template>
      <button id="add-component" type="button" class="mt-4 w-full inline-flex items-center justify-center gap-2 px-4 py-3 rounded-xl border-2 border-dashed border-slate-300 text-sm font-semibold text-slate-600 hover:border-primary hover:text-primary hover:bg-primary/5 focus:outline-none focus:ring-2 focus:ring-primary/20 transition-colors"><span class="text-lg leading-none">+</span> Tambah Komponen</button>
      <p id="sempro-note" class="mt-3 text-xs text-slate-500">Atur bobot eksplisit komponen Sempro dengan total tepat 100% (skala skor 1–5 &times; bobot; rentang 100–500 per penilai).</p>
    </section>

    <div class="flex justify-end gap-3">
      <a href="<?= BASE_URL ?>/admin/rubrik" class="inline-flex items-center px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</a>
      <button type="submit" class="inline-flex items-center gap-2 px-6 py-2.5 rounded-lg bg-primary hover:bg-primaryhover text-sm font-semibold text-white shadow-sm focus:outline-none focus:ring-2 focus:ring-primary/40"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Rubrik' ?></button>
    </div>
  </form>
</div>

<script>
  (function() {
    var form = document.getElementById('rubrik-form');
    var list = document.getElementById('component-list');
    var template = document.getElementById('component-template');
    var type = document.getElementById('tipe');
    var headerSempro = document.getElementById('component-header-sempro');
    var headerSkripsi = document.getElementById('component-header-skripsi');
    var totalWrap = document.getElementById('total-bobot-wrap');
    var totalPrimaryLabel = document.getElementById('total-primary-label');
    var totalOutput = document.getElementById('total-bobot');
    var totalPrimarySuffix = document.getElementById('total-primary-suffix');
    var scoreRangeOutput = document.getElementById('score-range');
    var scoreRangeHint = document.getElementById('score-range-hint');
    var semproNote = document.getElementById('sempro-note');

    function formatNumber(value) {
      var rounded = Math.round(value * 100) / 100;
      return Number.isInteger(rounded) ? String(rounded) : rounded.toFixed(2).replace(/\.?0+$/, '');
    }

    function renumber() {
      var rows = list.querySelectorAll('.component-row');
      rows.forEach(function(row, index) {
        row.querySelector('.component-number').textContent = index + 1;
        var removeBtn = row.querySelector('.remove-component');
        removeBtn.disabled = rows.length <= 1;
      });
    }

    function updateTypeUI() {
      var isSempro = type.value === 'sempro';
      headerSempro.classList.toggle('md:grid', isSempro);
      headerSkripsi.classList.toggle('md:grid', !isSempro);

      list.querySelectorAll('.component-row').forEach(function(row) {
        row.classList.toggle('md:grid-cols-rubrik-sempro', isSempro);
        row.classList.toggle('md:grid-cols-rubrik-skripsi', !isSempro);
      });

      list.querySelectorAll('.sempro-only-field').forEach(function(field) {
        field.classList.toggle('hidden', !isSempro);
      });
      list.querySelectorAll('.skripsi-only-field').forEach(function(field) {
        field.classList.toggle('hidden', isSempro);
      });

      totalWrap.classList.remove('hidden');
      semproNote.classList.remove('hidden');
      semproNote.textContent = isSempro ?
        'Atur bobot eksplisit komponen Sempro dengan total tepat 100% (skala skor 1\u20135 \u00d7 bobot; rentang 100\u2013500 per penilai).' :
        'Atur Nilai Min dan Nilai Maks setiap komponen Skripsi dengan Total Nilai Maks tepat 100.';

      updateTotal();
    }

    function computeTotals() {
      var totalBobot = Array.from(list.querySelectorAll('.component-weight')).reduce(function(sum, input) {
        return sum + (parseFloat(input.value) || 0);
      }, 0);
      var totalMin = Array.from(list.querySelectorAll('.component-min')).reduce(function(sum, input) {
        return sum + (parseFloat(input.value) || 0);
      }, 0);
      var totalMax = Array.from(list.querySelectorAll('.component-max')).reduce(function(sum, input) {
        return sum + (parseFloat(input.value) || 0);
      }, 0);
      return {
        bobot: Math.round(totalBobot * 100) / 100,
        min: Math.round(totalMin * 100) / 100,
        max: Math.round(totalMax * 100) / 100
      };
    }

    function updateTotal() {
      var isSempro = type.value === 'sempro';
      var totals = computeTotals();
      var activeTotal = isSempro ? totals.bobot : totals.max;
      var isValid = Math.abs(activeTotal - 100) < 0.000001;

      totalPrimaryLabel.textContent = isSempro ? 'Total Bobot:' : 'Total Nilai Maks:';
      totalOutput.textContent = formatNumber(activeTotal);
      totalPrimarySuffix.textContent = isSempro ? '%' : ' / 100';

      totalOutput.classList.toggle('text-emerald-700', isValid);
      totalOutput.classList.toggle('text-red-600', !isValid);

      if (isSempro) {
        scoreRangeOutput.textContent = formatNumber(totals.bobot) + '\u2013' + formatNumber(totals.bobot * 5);
        scoreRangeHint.textContent = '(1\u20135 \u00d7 bobot per komponen)';
      } else {
        scoreRangeOutput.textContent = formatNumber(totals.min) + '\u2013' + formatNumber(totals.max);
        scoreRangeHint.textContent = '(Nilai Min \u2013 Nilai Maks)';
      }
    }

    document.getElementById('add-component').addEventListener('click', function() {
      list.appendChild(template.content.firstElementChild.cloneNode(true));
      renumber();
      updateTypeUI();
      list.lastElementChild.querySelector('.component-name').focus();
    });

    list.addEventListener('click', function(event) {
      var button = event.target.closest('.remove-component');
      if (!button || list.querySelectorAll('.component-row').length <= 1) return;
      button.closest('.component-row').remove();
      renumber();
      updateTotal();
    });

    list.addEventListener('input', function(event) {
      if (event.target.matches('.component-weight, .component-min, .component-max')) {
        updateTotal();
      }
    });

    list.addEventListener('click', function(event) {
      var button = event.target.closest('[data-weight-step]');
      if (!button) return;
      var input = button.closest('.weight-field').querySelector('.component-weight');
      var current = parseFloat(input.value);
      if (!Number.isFinite(current)) current = 0;
      var next = Math.max(0, Math.min(100, current + Number(button.dataset.weightStep)));
      input.value = formatNumber(next);
      input.dispatchEvent(new Event('input', {
        bubbles: true
      }));
    });

    type.addEventListener('change', updateTypeUI);

    form.addEventListener('submit', function(event) {
      var isSempro = type.value === 'sempro';
      var totals = computeTotals();
      if (isSempro && Math.abs(totals.bobot - 100) > 0.000001) {
        event.preventDefault();
        alert('Total bobot komponen Sempro harus tepat 100%!');
        return;
      }
      if (!isSempro && Math.abs(totals.max - 100) > 0.000001) {
        event.preventDefault();
        alert('Total nilai maksimal komponen Skripsi harus tepat 100!');
        return;
      }
    });

    renumber();
    updateTypeUI();
  })();
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>