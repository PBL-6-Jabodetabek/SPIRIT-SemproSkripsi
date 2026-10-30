<?php
$page   = 'prodi';
$isEdit = !empty($isEdit);
$title  = ($isEdit ? 'Edit Data Prodi' : 'Tambah Data Prodi') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

// Nilai form lama (old value) atau data yang sedang diedit
$valKodeProdi = $old['kode_prodi'] ?? ($isEdit ? ($prodi['kode_prodi'] ?? '') : '');
$valNamaProdi = $old['nama_prodi'] ?? ($isEdit ? ($prodi['nama_prodi'] ?? '') : '');
$valJenjang   = $old['jenjang'] ?? ($isEdit ? ($prodi['jenjang'] ?? 'D4') : 'D4');

$jenjangOptions = [
    'D3' => 'D3 - Diploma 3',
    'D4' => 'D4 - Sarjana Terapan',
    'S1' => 'S1 - Sarjana',
];

$actionUrl = $isEdit
    ? BASE_URL . '/admin/prodi/' . $prodi['id'] . '/update'
    : BASE_URL . '/admin/prodi/store';
?>

<div class="space-y-6 max-w-4xl mx-auto">

  <!-- Page Header -->
  <div class="flex items-center justify-between">
    <div class="flex items-center gap-3">
      <a href="<?= BASE_URL ?>/admin/prodi"
         class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M19 12H5M12 5l-7 7 7 7"></path>
        </svg>
      </a>
      <div>
        <h2 class="text-xl font-bold text-slate-800 leading-tight">
          <?= $isEdit ? 'Edit Data Prodi' : 'Tambah Data Prodi' ?>
        </h2>
        <p class="text-sm text-slate-400 mt-0.5">
          <?= $isEdit ? 'Perbarui informasi program studi.' : 'Isi formulir untuk menambahkan program studi baru.' ?>
        </p>
      </div>
    </div>
  </div>

  <!-- Error Alerts -->
  <?php if (!empty($errors)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm">
      <div class="flex items-start gap-2.5">
        <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" viewBox="0 0 20 20" fill="currentColor">
          <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
        </svg>
        <div class="flex-1">
          <p class="font-bold mb-1">Terjadi kesalahan pada pengisian form:</p>
          <ul class="list-disc list-inside space-y-1 text-xs">
            <?php foreach ($errors as $err): ?>
              <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      </div>
    </div>
  <?php endif; ?>

  <form id="prodi-form" action="<?= $actionUrl ?>" method="POST" autocomplete="off" novalidate class="flex flex-col gap-6">

    <!-- Section: Data Utama Program Studi -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div class="w-8 h-8 rounded-lg bg-primary/10 text-primary flex items-center justify-center shrink-0">
          <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
            <polyline points="9 22 9 12 15 12 15 22"></polyline>
          </svg>
        </div>
        <div>
          <h3 class="text-sm font-bold text-slate-800">Data Utama</h3>
          <p class="text-xs text-slate-400 mt-0.5">Informasi utama program studi</p>
        </div>
      </div>

      <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

        <!-- Nama Prodi (Full width) -->
        <div class="md:col-span-2 flex flex-col gap-1.5">
          <label for="nama_prodi" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            Nama Prodi <span class="text-red-500">*</span>
          </label>
          <input
            type="text"
            id="nama_prodi"
            name="nama_prodi"
            value="<?= htmlspecialchars($valNamaProdi) ?>"
            placeholder="Contoh: Teknik Informatika"
            required
            maxlength="100"
            class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition placeholder:text-slate-400"
          >
        </div>

        <!-- Kode Prodi -->
        <div class="flex flex-col gap-1.5">
          <label for="kode_prodi" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            Kode Prodi <span class="text-red-500">*</span>
          </label>
          <input
            type="text"
            id="kode_prodi"
            name="kode_prodi"
            value="<?= htmlspecialchars($valKodeProdi) ?>"
            placeholder="Contoh: TI, TMD, RKS"
            required
            maxlength="10"
            class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition placeholder:text-slate-400"
          >
        </div>

        <!-- Jenjang -->
        <div class="flex flex-col gap-1.5">
          <label for="jenjang" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            Jenjang <span class="text-red-500">*</span>
          </label>
          <select
            id="jenjang"
            name="jenjang"
            required
            class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition"
          >
            <option value="">-- Pilih Jenjang --</option>
            <?php foreach ($jenjangOptions as $key => $label): ?>
              <option value="<?= $key ?>" <?= strtoupper((string) $valJenjang) === $key ? 'selected' : '' ?>>
                <?= htmlspecialchars($label) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

      </div>
    </div>

    <!-- Tombol Action di Bawah -->
    <div class="flex items-center justify-end gap-3 pb-2">
      <a
        href="<?= BASE_URL ?>/admin/prodi"
        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:border-slate-400 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300"
      >
        Batal
      </a>

      <button
        type="submit"
        class="inline-flex items-center gap-2 bg-primary hover:bg-primaryhover text-white font-semibold text-sm px-6 py-2.5 rounded-lg shadow-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-primary/50"
      >
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
          <polyline points="17 21 17 13 7 13 7 21"></polyline>
          <polyline points="7 3 7 8 15 8"></polyline>
        </svg>
        <span>Simpan Data</span>
      </button>
    </div>

  </form>

</div>

<script>
  document.getElementById('prodi-form').addEventListener('submit', function (event) {
    var form = event.currentTarget;
    var fields = form.querySelectorAll('input, select, textarea');
    var errors = [];
    var firstInvalid = null;

    fields.forEach(function (field) {
      field.classList.remove('border-red-500', 'focus:border-red-500', 'focus:ring-red-500/20');
      var previousError = field.parentElement.querySelector('[data-client-error]');
      if (previousError) previousError.remove();

      var value = field.value.trim();
      var message = '';

      if (field.required && value === '') {
        message = 'Field ini wajib diisi.';
      } else if (field.type === 'email' && value !== '' && !field.validity.valid) {
        message = 'Masukkan alamat email yang valid.';
      } else if (field.minLength > 0 && value !== '' && value.length < field.minLength) {
        message = 'Minimal ' + field.minLength + ' karakter.';
      } else if (field.maxLength > 0 && value.length > field.maxLength) {
        message = 'Maksimal ' + field.maxLength + ' karakter.';
      }

      if (message !== '') {
        field.classList.add('border-red-500', 'focus:border-red-500', 'focus:ring-red-500/20');
        var error = document.createElement('p');
        error.dataset.clientError = 'true';
        error.className = 'mt-1 text-xs font-medium text-red-600';
        error.textContent = message;
        field.parentElement.appendChild(error);
        errors.push(message);
        if (!firstInvalid) firstInvalid = field;
      }
    });

    if (errors.length > 0) {
      event.preventDefault();
      if (firstInvalid) {
        firstInvalid.focus();
        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }
  });
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>