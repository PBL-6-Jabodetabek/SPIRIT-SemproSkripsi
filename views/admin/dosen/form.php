<?php
$page   = 'dosen';
$isEdit = !empty($isEdit);
$title  = ($isEdit ? 'Edit Data Dosen' : 'Tambah Data Dosen') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

// Nilai form lama (old value) atau data yang sedang diedit
$valEmail         = $old['email'] ?? ($isEdit ? ($dosen['email'] ?? '') : '');
$valNip           = $old['nip'] ?? ($isEdit ? ($dosen['nip'] ?? '') : '');
$valNidn          = $old['nidn'] ?? ($isEdit ? ($dosen['nidn'] ?? '') : '');
$valNama          = $old['nama_lengkap'] ?? ($isEdit ? ($dosen['nama_lengkap'] ?? '') : '');
$valGelarDepan    = $old['gelar_depan'] ?? ($isEdit ? ($dosen['gelar_depan'] ?? '') : '');
$valGelarBelakang = $old['gelar_belakang'] ?? ($isEdit ? ($dosen['gelar_belakang'] ?? '') : '');
$valProdiId       = $old['prodi_id'] ?? ($isEdit ? ($dosen['prodi_id'] ?? '') : '');
$valPeminatan     = $old['peminatan'] ?? ($isEdit ? ($dosen['peminatan'] ?? '') : '');

if (isset($old['is_active'])) {
    $isActive = ((string)$old['is_active'] === '1' || $old['is_active'] === 1);
} elseif ($isEdit) {
    $isActive = !empty($dosen['is_active']);
} else {
    $isActive = true;
}

$actionUrl = $isEdit ? BASE_URL . '/admin/dosen/' . $dosen['id'] . '/update' : BASE_URL . '/admin/dosen/store';
?>

<div class="space-y-6 max-w-5xl mx-auto">

  <!-- Page Header -->
  <div class="flex items-center justify-between">
    <div class="flex items-center gap-3">
      <a href="<?= BASE_URL ?>/admin/dosen"
         class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300">
        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
          <path d="M19 12H5M12 5l-7 7 7 7"></path>
        </svg>
      </a>
      <div>
        <h2 class="text-xl font-bold text-slate-800 leading-tight">
          <?= $isEdit ? 'Edit Akun Dosen' : 'Tambah Dosen Baru' ?>
        </h2>
        <p class="text-sm text-slate-400 mt-0.5">
          <?= $isEdit ? 'Perbarui informasi akun dosen.' : 'Isi formulir untuk membuat akun dosen baru.' ?>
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

  <form id="dosen-form" action="<?= $actionUrl ?>" method="POST" autocomplete="off" novalidate class="flex flex-col gap-6">
    <?= Auth::csrfField() ?>

      <!-- Section: Data Pribadi & Akademik Dosen -->
      <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden order-2">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
          <div>
            <h3 class="text-sm font-bold text-slate-800">2. Data Utama</h3>
            <p class="text-xs text-slate-400 mt-0.5">Informasi utama dosen</p>
          </div>
        </div>

        <!-- 2. Layout Form: Grid 2 Kolom -->
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">

          <!-- Nama Lengkap (Full width / md:col-span-2) -->
          <div class="md:col-span-2 flex flex-col gap-1.5">
            <label for="nama_lengkap" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
              Nama Lengkap <span class="text-red-500">*</span>
            </label>
            <input 
              type="text" 
              id="nama_lengkap" 
              name="nama_lengkap" 
              value="<?= htmlspecialchars($valNama) ?>" 
              placeholder="Masukkan nama lengkap tanpa gelar (contoh: Bambang Warsuta)" 
              required
              class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition placeholder:text-slate-400"
            >
          </div>

          <!-- Gelar Depan -->
          <div class="flex flex-col gap-1.5">
            <label for="gelar_depan" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
              Gelar Depan
            </label>
            <input 
              type="text" 
              id="gelar_depan" 
              name="gelar_depan" 
              value="<?= htmlspecialchars($valGelarDepan) ?>" 
              maxlength="50" 
              placeholder="Contoh: Dr. / Prof." 
              class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition placeholder:text-slate-400"
            >
          </div>

          <!-- Gelar Belakang -->
          <div class="flex flex-col gap-1.5">
            <label for="gelar_belakang" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
              Gelar Belakang
            </label>
            <input 
              type="text" 
              id="gelar_belakang" 
              name="gelar_belakang" 
              value="<?= htmlspecialchars($valGelarBelakang) ?>" 
              maxlength="50" 
              placeholder="Contoh: M.T. / M.Kom. / Ph.D." 
              class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition placeholder:text-slate-400"
            >
          </div>

          <!-- NIP -->
          <div class="flex flex-col gap-1.5">
            <label for="nip" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
              Nomor Induk Pegawai (NIP) <span class="text-red-500">*</span>
            </label>
            <input 
              type="text" 
              id="nip" 
              name="nip" 
              value="<?= htmlspecialchars($valNip) ?>" 
              placeholder="Contoh: 198703152019031008" 
              required
              class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition placeholder:text-slate-400"
            >
          </div>

          <!-- NIDN -->
          <div class="flex flex-col gap-1.5">
            <label for="nidn" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
              Nomor Induk Dosen Nasional (NIDN) <span class="text-red-500">*</span>
            </label>
            <input 
              type="text" 
              id="nidn" 
              name="nidn" 
              value="<?= htmlspecialchars($valNidn) ?>" 
              placeholder="Contoh: 0015038702" 
              required
              class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition placeholder:text-slate-400"
            >
          </div>

        </div>
      </div>

      <!-- Section: Data Akademik -->
      <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden order-3">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
          <div>
            <h3 class="text-sm font-bold text-slate-800">3. Data Akademik</h3>
            <p class="text-xs text-slate-400 mt-0.5">Penempatan akademik dan bidang keahlian dosen</p>
          </div>
        </div>
        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Program Studi -->
          <div class="flex flex-col gap-1.5">
            <label for="prodi_id" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
              Program Studi <span class="text-red-500">*</span>
            </label>
            <select
              id="prodi_id"
              name="prodi_id"
              required
              class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition"
            >
              <option value="">-- Pilih Program Studi --</option>
              <?php foreach ($prodiList as $p): ?>
                <option value="<?= htmlspecialchars($p['id']) ?>" <?= ((string)$valProdiId === (string)$p['id']) ? 'selected' : '' ?>>
                  <?= htmlspecialchars($p['nama_prodi']) ?> (<?= htmlspecialchars($p['jenjang']) ?>)
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Peminatan -->
          <div class="flex flex-col gap-1.5">
            <label for="peminatan" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
              Peminatan
            </label>
            <input type="text" id="peminatan" name="peminatan"
              value="<?= htmlspecialchars($valPeminatan) ?>"
              placeholder="Contoh: Software Engineering, Data Science"
              class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition placeholder:text-slate-400">
          </div>
        </div>
      </div>

      <!-- Section: Kredensial Login Akun -->
      <div class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden order-1">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center gap-3">
          <div>
            <h3 class="text-sm font-bold text-slate-800">1. Informasi Akun</h3>
            <p class="text-xs text-slate-400 mt-0.5">Kredensial login ke sistem SPIRIT Academic</p>
          </div>
        </div>

        <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Alamat Email -->
          <div class="flex flex-col gap-1.5">
            <label for="email" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
              Alamat Email <span class="text-red-500">*</span>
            </label>
            <input 
              type="email" 
              id="email" 
              name="email" 
              value="<?= htmlspecialchars($valEmail) ?>" 
              placeholder="dosen@spirit.ac.id" 
              required
              class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition placeholder:text-slate-400"
            >
          </div>

          <!-- Password Akun -->
          <div class="flex flex-col gap-1.5">
            <label for="password" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">
              Password <?= $isEdit ? '<span class="text-slate-400 font-normal lowercase">(kosongkan jika tidak diganti)</span>' : '<span class="text-red-500">*</span>' ?>
            </label>
            <input 
              type="password" 
              id="password" 
              name="password" 
              <?= $isEdit ? '' : 'required' ?>
              minlength="8"
              placeholder="<?= $isEdit ? 'Biarkan kosong jika tidak ingin mengubah password' : 'Minimal 8 karakter' ?>"
              class="block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition placeholder:text-slate-400"
            >
          </div>

          <!-- Status Akun -->
          <div class="flex flex-col gap-1.5 md:col-span-2">
            <label for="is_active" class="text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5">Status Akun</label>
            <label class="inline-flex items-center gap-3 min-h-11 text-sm font-medium text-slate-700 cursor-pointer">
              <input type="checkbox" id="is_active" name="is_active" value="1"
                     <?= $isActive ? 'checked' : '' ?>
                     class="w-4 h-4 text-primary rounded border-slate-300 focus:ring-primary focus:ring-2">
              Akun Aktif (Dosen dapat masuk ke dalam sistem)
            </label>
          </div>
        </div>
      </div>

      <!-- 5. Tombol Action di Bawah -->
      <div class="flex items-center justify-end gap-3 pb-2 order-4">
        <!-- Tombol Batal -->
        <a 
          href="<?= BASE_URL ?>/admin/dosen" 
          class="inline-flex items-center gap-2 px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:border-slate-400 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300"
        >
          Batal
        </a>

        <!-- Tombol Simpan Data -->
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
          <p class="text-xs text-slate-400 mt-0.5">Unggah file CSV untuk menambahkan banyak akun dosen sekaligus (otomatis aktif).</p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <a href="<?= BASE_URL ?>/assets/csv/TEMPLATE_DOSEN.csv"
             download="TEMPLATE_DOSEN.csv"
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
        <form id="dosen-csv-form" action="<?= BASE_URL ?>/admin/dosen/import" method="POST" enctype="multipart/form-data">
          <?= Auth::csrfField() ?>
          <label id="dosen-csv-dropzone"
                 for="csv_file_dosen"
                 class="flex flex-col items-center justify-center gap-2 rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/50 px-6 py-8 text-center transition-colors hover:border-primary hover:bg-primary/5 cursor-pointer">
            <div class="flex h-11 w-11 items-center justify-center rounded-xl bg-white border border-slate-200 text-slate-500 shadow-sm">
              <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                <polyline points="17 8 12 3 7 8"></polyline>
                <line x1="12" y1="3" x2="12" y2="15"></line>
              </svg>
            </div>
            <div class="space-y-1">
              <p id="dosen-csv-label" class="text-sm font-semibold text-slate-700">
                Klik untuk memilih file CSV atau seret ke sini
              </p>
              <p id="dosen-csv-sublabel" class="text-xs text-slate-400">
                Import akan langsung diproses otomatis setelah file dipilih
              </p>
            </div>
          </label>
          <input type="file"
                 id="csv_file_dosen"
                 name="csv_file"
                 accept=".csv,text/csv"
                 required
                 class="hidden">
        </form>

        <div class="rounded-xl bg-slate-50 border border-slate-200 p-4 space-y-1.5">
          <p class="text-xs font-semibold text-slate-700">Format Header CSV Wajib:</p>
          <p class="text-xs font-mono text-slate-600 break-all">
            NIP,NIDN,GELAR_DEPAN,NAMA_LENGKAP,GELAR_BELAKANG,KODE_PRODI,EMAIL,PEMINATAN,PASSWORD
          </p>
        </div>
      </div>
    </div>
  <?php endif; ?>

</div>

<script>
  document.getElementById('dosen-form').addEventListener('submit', function (event) {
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

  (function () {
    var csvForm = document.getElementById('dosen-csv-form');
    var csvInput = document.getElementById('csv_file_dosen');
    var dropzone = document.getElementById('dosen-csv-dropzone');
    var label = document.getElementById('dosen-csv-label');
    var sublabel = document.getElementById('dosen-csv-sublabel');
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
