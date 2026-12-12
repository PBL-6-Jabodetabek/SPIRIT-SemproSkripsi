<?php
$isEdit = isset($mahasiswa) && !empty($mahasiswa['id']);
$values = $isEdit ? $mahasiswa : [];

// Prioritaskan input terakhir ($old) saat validasi gagal, lalu fallback ke data DB.
if (!empty($old)) {
    $values = array_merge($values, $old);

    // Checkbox yang tidak dicentang tidak ikut terkirim, jadi set eksplisit 0.
    if (!array_key_exists('is_active', $old)) {
        $values['is_active'] = 0;
    }
}

$title  = ($isEdit ? 'Edit Data Mahasiswa' : 'Tambah Data Mahasiswa') . ' - SPIRIT Academic';
$page   = 'mahasiswa';
require_once __DIR__ . '/../../layout/header.php';
?>

<div class="space-y-6 max-w-5xl mx-auto">

  <!-- Page Header -->
  <div class="flex items-center justify-between">
    <div class="flex items-center gap-3">
      <a href="<?= BASE_URL ?>/admin/mahasiswa"
         class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M19 12H5M12 5l-7 7 7 7"></path>
        </svg>
      </a>
      <div>
        <h2 class="text-xl font-bold text-slate-800 leading-tight">
          <?= $isEdit ? 'Edit Data Mahasiswa' : 'Tambah Mahasiswa Baru' ?>
        </h2>
        <p class="text-sm text-slate-400 mt-0.5">
          <?= $isEdit ? 'Perbarui informasi akun mahasiswa.' : 'Isi formulir untuk membuat akun mahasiswa baru.' ?>
        </p>
      </div>
    </div>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm shadow-sm">
      <p class="font-semibold mb-2">Data belum dapat disimpan:</p>
      <ul class="list-disc list-inside space-y-1">
        <?php foreach ($errors as $error): ?>
          <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form id="mahasiswa-form" action="<?= BASE_URL ?>/admin/mahasiswa/<?= $isEdit ? $mahasiswa['id'] . '/update' : 'store' ?>" method="POST" novalidate class="space-y-6">
    <?= Auth::csrfField() ?>

    <!-- ─────────────────────────────────────── -->
    <!-- 1. INFORMASI AKUN -->
    <!-- ─────────────────────────────────────── -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div>
          <h3 class="text-sm font-bold text-slate-800">1. Informasi Akun</h3>
          <p class="text-xs text-slate-400 mt-0.5">Kredensial login ke sistem SPIRIT Academic</p>
        </div>
      </div>
      <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Email -->
        <div class="flex flex-col gap-1.5">
          <label for="email" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            Email <span class="text-red-500">*</span>
          </label>
          <input type="email" id="email" name="email" required
                 value="<?= htmlspecialchars($values['email'] ?? '') ?>"
                 placeholder="mahasiswa@example.com"
                 class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition disabled:bg-slate-50 disabled:text-slate-500">
        </div>

        <!-- Password -->
        <div class="flex flex-col gap-1.5">
          <label for="password" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            Password <?= $isEdit ? '<span class="text-slate-400 font-normal normal-case">(kosongkan jika tidak diubah)</span>' : '<span class="text-red-500">*</span>' ?>
          </label>
          <input type="password" id="password" name="password" <?= $isEdit ? '' : 'required' ?>
                 minlength="8"
                 placeholder="<?= $isEdit ? 'Biarkan kosong jika tidak ingin mengubah password' : 'Minimal 8 karakter' ?>"
                 class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
        </div>
        <div class="flex flex-col gap-1.5 md:col-span-2">
          <label for="is_active" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Status Akun</label>
          <label class="inline-flex items-center gap-3 min-h-11 text-sm font-medium text-slate-700 cursor-pointer">
            <input type="checkbox" id="is_active" name="is_active" value="1"
                   <?= !array_key_exists('is_active', $values) || !empty($values['is_active']) ? 'checked' : '' ?>
                   class="w-4 h-4 text-primary rounded border-slate-300 focus:ring-primary focus:ring-2">
            Akun Aktif (Mahasiswa dapat masuk ke dalam sistem)
          </label>
        </div>
      </div>
    </div>

    <!-- ─────────────────────────────────────── -->
    <!-- 2. DATA UTAMA -->
    <!-- ─────────────────────────────────────── -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div>
          <h3 class="text-sm font-bold text-slate-800">2. Data Utama</h3>
          <p class="text-xs text-slate-400 mt-0.5">Informasi studi mahasiswa di kampus</p>
        </div>
      </div>
      <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- NIM -->
        <div class="flex flex-col gap-1.5">
          <label for="nim" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            NIM <span class="text-red-500">*</span>
          </label>
          <input type="text" id="nim" name="nim" required
                 value="<?= htmlspecialchars($values['nim'] ?? '') ?>"
                 maxlength="10"
                 placeholder="Contoh: 2207411032"
                 class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
        </div>

        <!-- Nama Lengkap -->
        <div class="flex flex-col gap-1.5">
          <label for="nama_lengkap" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            Nama Lengkap <span class="text-red-500">*</span>
          </label>
          <input type="text" id="nama_lengkap" name="nama_lengkap" required
                 value="<?= htmlspecialchars($values['nama_lengkap'] ?? '') ?>"
                 placeholder="Nama sesuai KTP"
                 class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
        </div>

        <!-- Program Studi -->
        <div class="flex flex-col gap-1.5">
          <label for="prodi_id" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            Program Studi <span class="text-red-500">*</span>
          </label>
          <select id="prodi_id" name="prodi_id" required
                  class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
            <option value="">-- Pilih Program Studi --</option>
            <?php foreach ($prodiList ?? [] as $prodi): ?>
              <option value="<?= $prodi['id'] ?>"
                      <?= ($values['prodi_id'] ?? '') == $prodi['id'] ? 'selected' : '' ?>>
                <?= htmlspecialchars($prodi['nama_prodi']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>

      </div>
    </div>

    <!-- ─────────────────────────────────────── -->
    <!-- 3. DATA TAMBAHAN -->
    <!-- ─────────────────────────────────────── -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
        <div>
          <h3 class="text-sm font-bold text-slate-800">3. Data Tambahan</h3>
          <p class="text-xs text-slate-400 mt-0.5">Informasi kontak darurat mahasiswa</p>
        </div>
      </div>
      <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Nama Orang Tua -->
        <div class="flex flex-col gap-1.5">
          <label for="nama_ortu" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            Nama Orang Tua / Wali <span class="text-red-500">*</span>
          </label>
          <input type="text" id="nama_ortu" name="nama_ortu" required
                 value="<?= htmlspecialchars($values['nama_ortu'] ?? '') ?>"
                 placeholder="Nama lengkap orang tua/wali"
                 class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
        </div>

        <!-- No. Telepon Orang Tua -->
        <div class="flex flex-col gap-1.5">
          <label for="no_telp_ortu" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
            No. Telepon Orang Tua / Wali <span class="text-red-500">*</span>
          </label>
          <input type="tel" id="no_telp_ortu" name="no_telp_ortu" required
                 value="<?= htmlspecialchars($values['no_telp_ortu'] ?? '') ?>"
                 placeholder="Contoh: 0812-3456-7890"
                 class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-primary/20 focus:border-primary transition">
        </div>
      </div>
    </div>

    <!-- Form Actions -->
    <div class="flex items-center justify-end gap-3 pb-2">
      <a href="<?= BASE_URL ?>/admin/mahasiswa"
         class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:border-slate-400 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300">
        Batal
      </a>
      <button type="submit"
              class="inline-flex items-center gap-2 bg-primary hover:bg-primaryhover text-white font-semibold text-sm px-6 py-2.5 rounded-lg shadow-sm transition-colors duration-150 focus:outline-none focus:ring-2 focus:ring-primary/50">
        <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
          <polyline points="17 21 17 13 7 13 7 21"></polyline>
          <polyline points="7 3 7 8 15 8"></polyline>
        </svg>
        <span>Simpan Data</span>
      </button>
    </div>

  </form>

  <?php if (!$isEdit): ?>
    <!-- Divider ATAU -->
    <div class="relative flex items-center py-2">
      <div class="flex-1 border-t border-slate-200"></div>
      <span class="mx-4 shrink-0 text-xs font-bold uppercase tracking-widest text-slate-400">ATAU</span>
      <div class="flex-1 border-t border-slate-200"></div>
    </div>

    <!-- Section Import CSV -->
    <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
      <div class="px-6 py-4 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
          <h3 class="text-sm font-bold text-slate-800">Import Massal via CSV</h3>
          <p class="text-xs text-slate-400 mt-0.5">Unggah file CSV untuk menambahkan banyak akun mahasiswa sekaligus (otomatis aktif).</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <a href="<?= BASE_URL ?>/assets/csv/TEMPLATE_MAHASISWA.csv"
             download="TEMPLATE_MAHASISWA.csv"
             class="inline-flex items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-xs font-semibold text-slate-700 shadow-sm transition-colors hover:bg-slate-50 hover:border-slate-400 focus:outline-none focus:ring-2 focus:ring-slate-300">
            <svg class="h-4 w-4 shrink-0 text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
              <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
              <polyline points="7 10 12 15 17 10"></polyline>
              <line x1="12" y1="15" x2="12" y2="3"></line>
            </svg>
            <span>Download Template</span>
          </a>
          <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">
            .CSV · Maks 5 MB
          </span>
        </div>
      </div>

      <div class="p-6 space-y-4">
        <form id="mahasiswa-csv-form" action="<?= BASE_URL ?>/admin/mahasiswa/import" method="POST" enctype="multipart/form-data">
          <?= Auth::csrfField() ?>
          <label id="mahasiswa-csv-dropzone"
                 for="csv_file_mahasiswa"
                 class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/50 px-6 py-8 text-center transition-colors hover:border-primary hover:bg-primary/5 cursor-pointer">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-500 shadow-sm">
              <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="17 8 12 3 7 8"></polyline>
                <line x1="12" y1="3" x2="12" y2="15"></line>
              </svg>
            </div>
            <div class="space-y-1">
              <p id="mahasiswa-csv-label" class="text-sm font-semibold text-slate-700">
                Klik untuk memilih file CSV atau seret ke sini
              </p>
              <p id="mahasiswa-csv-sublabel" class="text-xs text-slate-400">
                Import akan langsung diproses otomatis setelah file dipilih
              </p>
            </div>
          </label>
          <input type="file"
                 id="csv_file_mahasiswa"
                 name="csv_file"
                 accept=".csv,text/csv"
                 required
                 class="hidden">
        </form>

        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-1.5">
          <p class="text-xs font-semibold text-slate-700">Format Header CSV Wajib:</p>
          <p class="text-xs font-mono text-slate-600 break-all">
            NIM,NAMA_LENGKAP,KODE_PRODI,EMAIL,ALAMAT,NO_TELP,NAMA_WALI,NO_TELP_ORTU,PASSWORD
          </p>
        </div>
      </div>
    </div>
  <?php endif; ?>
</div>

<script>
  document.getElementById('mahasiswa-form').addEventListener('submit', function (event) {
    var form = event.currentTarget;
    var fields = form.querySelectorAll('input, select, textarea');
    var firstInvalid = null;
    var invalidCount = 0;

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
        invalidCount++;
        if (!firstInvalid) firstInvalid = field;
      }
    });

    if (invalidCount > 0) {
      event.preventDefault();
      if (firstInvalid) {
        firstInvalid.focus();
        firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
      }
    }
  });

  (function () {
    var csvForm = document.getElementById('mahasiswa-csv-form');
    var csvInput = document.getElementById('csv_file_mahasiswa');
    var dropzone = document.getElementById('mahasiswa-csv-dropzone');
    var label = document.getElementById('mahasiswa-csv-label');
    var sublabel = document.getElementById('mahasiswa-csv-sublabel');
    if (!csvForm || !csvInput || !dropzone) return;

    function triggerSubmit(fileName) {
      if (label) label.textContent = 'Memproses ' + (fileName || 'file CSV') + '...';
      if (sublabel) sublabel.textContent = 'Mohon tunggu, data sedang divalidasi dan diimpor.';
      dropzone.classList.add('pointer-events-none', 'opacity-50');
      csvForm.submit();
    }

    csvInput.addEventListener('change', function () {
      if (csvInput.files && csvInput.files.length > 0) {
        triggerSubmit(csvInput.files[0].name);
      }
    });

    ['dragenter', 'dragover'].forEach(function (evtName) {
      dropzone.addEventListener(evtName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.add('border-primary', 'bg-primary/5');
      });
    });

    ['dragleave', 'drop'].forEach(function (evtName) {
      dropzone.addEventListener(evtName, function (e) {
        e.preventDefault();
        e.stopPropagation();
        dropzone.classList.remove('border-primary', 'bg-primary/5');
      });
    });

    dropzone.addEventListener('drop', function (e) {
      var files = e.dataTransfer && e.dataTransfer.files;
      if (files && files.length > 0) {
        csvInput.files = files;
        triggerSubmit(files[0].name);
      }
    });
  })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
