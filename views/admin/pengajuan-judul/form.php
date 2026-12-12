<?php
$page = 'pengajuan-judul';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Pengajuan Judul' : 'Tambah Pengajuan Judul') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';

$old = $old ?? [];
$current = $pengajuan ?? [];
$mahasiswaOptions = $mahasiswaOptions ?? [];
$topikOptions = $topikOptions ?? [];
$dosenOptions = $dosenOptions ?? [];
$tahunOptions = $tahunOptions ?? [];
$val = static function (string $key, $default = '') use ($old): string {
    return (string) ($old[$key] ?? $default);
};
$action = $isEdit
    ? BASE_URL . '/admin/pengajuan-judul/' . rawurlencode((string) ($current['id'] ?? '')) . '/update'
    : BASE_URL . '/admin/pengajuan-judul/store';
$references = $val('sumber_referensi', $current['sumber_referensi_json'] ?? '[]');
$decodedReferences = json_decode($references, true);
$referenceItems = [];
if (is_array($decodedReferences)) {
    foreach ($decodedReferences as $reference) {
        // Pengajuan dari form mahasiswa tersimpan sebagai JSON string di dalam array JSON.
        if (is_string($reference)) {
            $nestedReference = json_decode($reference, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($nestedReference)) {
                $reference = $nestedReference;
            }
        }
        if (is_array($reference)) {
            $referenceItems[] = [
                'judul' => (string) ($reference['judul'] ?? ''),
                'penulis' => (string) ($reference['penulis'] ?? ''),
                'tahun' => (string) ($reference['tahun'] ?? ''),
                'doi' => (string) ($reference['doi'] ?? ''),
            ];
        } else {
            // Pertahankan data referensi lama yang sebelumnya disimpan sebagai string.
            $referenceItems[] = ['judul' => (string) $reference, 'penulis' => '', 'tahun' => '', 'doi' => ''];
        }
    }
}
if (!$referenceItems) $referenceItems = [['judul' => '', 'penulis' => '', 'tahun' => '', 'doi' => '']];
$selectedMahasiswa = $val('mahasiswa_id', $current['mahasiswa_id'] ?? '');
$selectedTopik = $val('topik_dosen_id', $current['topik_dosen_id'] ?? '');
$selectedDosen = $val('dosen_pembimbing_id', $current['dosen_pembimbing_id'] ?? '');
$selectedTahun = $val('tahun_akademik_id', $current['tahun_akademik_id'] ?? '');
$selectClass = 'block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition';
$inputClass = 'block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition';
$labelClass = 'text-xs font-semibold uppercase tracking-wider text-slate-700 mb-1.5';
?>

<div class="space-y-6 max-w-4xl mx-auto">
    <div class="flex items-center gap-3">
        <a href="<?= BASE_URL ?>/admin/pengajuan-judul" class="inline-flex items-center justify-center w-9 h-9 rounded-lg border border-slate-200 text-slate-500 hover:text-slate-800 hover:bg-slate-50 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300" aria-label="Kembali ke daftar">
            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 5l-7 7 7 7"></path></svg>
        </a>
        <div>
            <h1 class="text-xl font-bold text-slate-800 leading-tight"><?= $isEdit ? 'Edit Pengajuan Judul' : 'Tambah Pengajuan Judul' ?></h1>
            <p class="text-sm text-slate-400 mt-0.5"><?= $isEdit ? 'Perbarui informasi pengajuan judul.' : 'Isi formulir untuk menambahkan pengajuan judul baru.' ?></p>
        </div>
    </div>

    <?php if (!empty($success)): ?>
        <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium flex items-center justify-between shadow-sm" role="status">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-emerald-600 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        </div>
    <?php endif; ?>
    <?php if (!empty($error)): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-center justify-between shadow-sm" role="alert">
            <div class="flex items-center gap-2">
                <svg class="w-5 h-5 text-red-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        </div>
    <?php endif; ?>
    <?php if (!empty($errors)): ?>
        <div class="p-4 rounded-xl bg-red-50 border border-red-200 text-red-800 text-sm font-medium flex items-start gap-3 shadow-sm" role="alert">
            <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            <div class="flex-1">
                <p class="font-bold mb-1">Terjadi kesalahan pada pengisian form:</p>
                <ul class="list-disc list-inside space-y-1 text-xs">
                    <?php foreach ($errors as $message): ?><li><?= htmlspecialchars($message) ?></li><?php endforeach; ?>
                </ul>
            </div>
        </div>
    <?php endif; ?>

    <form id="pengajuan-form" action="<?= $action ?>" method="POST" autocomplete="off" class="flex flex-col gap-6">
        <?= Auth::csrfField() ?>

        <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-sm font-bold text-slate-800">Data Pengajuan</h2>
            </div>
            <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div class="flex flex-col gap-1.5">
                    <label for="mahasiswa_id" class="<?= $labelClass ?>">Mahasiswa <span class="text-red-500">*</span></label>
                    <select id="mahasiswa_id" name="mahasiswa_id" required class="<?= $selectClass ?>">
                        <option value="">Pilih mahasiswa</option>
                        <?php $studentFound = false; foreach ($mahasiswaOptions as $student): ?>
                            <?php $studentId = (string) ($student['id'] ?? ''); if ($studentId === $selectedMahasiswa) $studentFound = true; ?>
                            <option value="<?= htmlspecialchars($studentId) ?>" <?= $studentId === $selectedMahasiswa ? 'selected' : '' ?>><?= htmlspecialchars(($student['nama_lengkap'] ?? 'Mahasiswa') . ' (' . ($student['nim'] ?? '-') . ')') ?></option>
                        <?php endforeach; ?>
                        <?php if ($selectedMahasiswa !== '' && !$studentFound): ?><option value="<?= htmlspecialchars($selectedMahasiswa) ?>" selected><?= htmlspecialchars(($current['mahasiswa_nama'] ?? 'Mahasiswa tersimpan') . (!empty($current['nim']) ? ' (' . $current['nim'] . ')' : '')) ?></option><?php endif; ?>
                    </select>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="topik_dosen_id" class="<?= $labelClass ?>">Topik Dosen <span class="text-slate-400">(opsional)</span></label>
                    <select id="topik_dosen_id" name="topik_dosen_id" class="<?= $selectClass ?>">
                        <option value="">Tidak memilih topik dosen</option>
                        <?php $topicFound = false; foreach ($topikOptions as $topic): ?>
                            <?php $topicId = (string) ($topic['id'] ?? ''); if ($topicId === $selectedTopik) $topicFound = true; ?>
                            <option value="<?= htmlspecialchars($topicId) ?>" <?= $topicId === $selectedTopik ? 'selected' : '' ?>><?= htmlspecialchars(($topic['judul'] ?? 'Topik') . ' - ' . ($topic['dosen_nama'] ?? 'Dosen') . ' (' . ($topic['tahun'] ?? '-') . '/' . ($topic['semester'] ?? '-') . ')') ?></option>
                        <?php endforeach; ?>
                        <?php if ($selectedTopik !== '' && !$topicFound): ?><option value="<?= htmlspecialchars($selectedTopik) ?>" selected><?= htmlspecialchars($current['topik_dosen_judul'] ?? 'Topik tersimpan') ?></option><?php endif; ?>
                    </select>
                </div>
                <div class="md:col-span-2 flex flex-col gap-1.5">
                    <label for="judul" class="<?= $labelClass ?>">Judul <span class="text-red-500">*</span></label>
                    <input id="judul" name="judul" type="text" maxlength="255" required value="<?= htmlspecialchars($val('judul', $current['judul'] ?? '')) ?>" placeholder="Masukkan judul tugas akhir" class="<?= $inputClass ?>">
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="type" class="<?= $labelClass ?>">Jenis Pengajuan <span class="text-red-500">*</span></label>
                    <?php $selectedType = $val('type', $current['type'] ?? 'topik_sendiri'); ?>
                    <select id="type" name="type" required class="<?= $selectClass ?>">
                        <option value="topik_sendiri" <?= $selectedType === 'topik_sendiri' ? 'selected' : '' ?>>Judul sendiri</option>
                        <option value="topik_dosen" <?= $selectedType === 'topik_dosen' ? 'selected' : '' ?>>Judul dosen</option>
                    </select>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="tahun_akademik_id" class="<?= $labelClass ?>">Tahun Akademik <span class="text-red-500">*</span></label>
                    <select id="tahun_akademik_id" name="tahun_akademik_id" required class="<?= $selectClass ?>">
                        <option value="">Pilih tahun akademik</option>
                        <?php $yearFound = false; foreach ($tahunOptions as $year): ?>
                            <?php $yearId = (string) ($year['id'] ?? ''); if ($yearId === $selectedTahun) $yearFound = true; ?>
                            <option value="<?= htmlspecialchars($yearId) ?>" <?= $yearId === $selectedTahun ? 'selected' : '' ?>><?= htmlspecialchars(($year['tahun'] ?? '-') . ' / ' . ($year['semester'] ?? '-')) ?></option>
                        <?php endforeach; ?>
                        <?php if ($selectedTahun !== '' && !$yearFound): ?><option value="<?= htmlspecialchars($selectedTahun) ?>" selected><?= htmlspecialchars(isset($current['tahun']) ? $current['tahun'] . ' / ' . ($current['semester'] ?? '-') : 'Tahun akademik tersimpan') ?></option><?php endif; ?>
                    </select>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="dosen_pembimbing_id" class="<?= $labelClass ?>">Dosen Pembimbing <span class="font-normal normal-case tracking-normal text-slate-400">(opsional)</span></label>
                    <select id="dosen_pembimbing_id" name="dosen_pembimbing_id" class="<?= $selectClass ?>">
                        <option value="">Belum ditentukan</option>
                        <?php $advisorFound = false; foreach ($dosenOptions as $advisor): ?>
                            <?php
                            $advisorId = (string) ($advisor['id'] ?? '');
                            if ($advisorId === $selectedDosen) $advisorFound = true;
                            $terpakai = (int) ($advisor['bimbingan_terpakai'] ?? 0);
                            $kuota = (int) ($advisor['kuota_bimbingan'] ?? 0);
                            $quotaText = $kuota > 0 ? "Kuota: {$terpakai}/{$kuota}" : "Bimbingan: {$terpakai}";
                            $isFull = $kuota > 0 && $terpakai >= $kuota;
                            $sublabel = !empty($advisor['nidn']) ? 'NIDN: ' . $advisor['nidn'] : (!empty($advisor['nip']) ? 'NIP: ' . $advisor['nip'] : '');
                            ?>
                            <option value="<?= htmlspecialchars($advisorId) ?>" data-quota="<?= htmlspecialchars($quotaText) ?>" <?= $sublabel !== '' ? 'data-sublabel="' . htmlspecialchars($sublabel) . '"' : '' ?> <?= $isFull ? 'data-quota-full="1"' : '' ?> <?= $advisorId === $selectedDosen ? 'selected' : '' ?>><?= htmlspecialchars($advisor['nama_lengkap'] ?? 'Dosen') ?></option>
                        <?php endforeach; ?>
                        <?php if ($selectedDosen !== '' && !$advisorFound): ?><option value="<?= htmlspecialchars($selectedDosen) ?>" selected><?= htmlspecialchars($current['pembimbing_nama'] ?? 'Dosen tersimpan') ?></option><?php endif; ?>
                    </select>
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="status" class="<?= $labelClass ?>">Status <span class="text-red-500">*</span></label>
                    <?php
                    $selectedStatus = $val('status', $current['status'] ?? 'pengajuan_judul');
                    $statusOptions = [
                        'pengajuan_judul' => 'Pengajuan Judul', 'bimbingan_proposal' => 'Bimbingan Proposal',
                        'pengajuan_seminar' => 'Pengajuan Sempro', 'seminar_proposal' => 'Seminar Proposal', 'revisi_proposal' => 'Revisi Proposal',
                        'bimbingan_skripsi' => 'Bimbingan Skripsi', 'sidang_skripsi' => 'Sidang Skripsi',
                        'revisi_skripsi' => 'Revisi Skripsi', 'lulus' => 'Lulus', 'tidak_lulus' => 'Tidak Lulus',
                    ];
                    ?>
                    <select id="status" name="status" required class="<?= $selectClass ?>">
                        <?php foreach ($statusOptions as $value => $label): ?><option value="<?= htmlspecialchars($value) ?>" <?= $selectedStatus === $value ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option><?php endforeach; ?>
                    </select>
                </div>
            </div>
        </section>

        <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100"><h2 class="text-sm font-bold text-slate-800">Rincian Penelitian</h2></div>
            <div class="p-6 grid grid-cols-1 gap-6">
                <div class="flex flex-col gap-1.5">
                    <label for="sub_judul" class="<?= $labelClass ?>">Subjudul <span class="text-xs font-normal text-slate-400">(Opsional)</span></label>
                    <input id="sub_judul" name="sub_judul" type="text" maxlength="255" value="<?= htmlspecialchars($val('sub_judul', $current['sub_judul'] ?? '')) ?>" placeholder="Masukkan subjudul penelitian (opsional)" class="<?= $inputClass ?>">
                </div>
                <div class="flex flex-col gap-1.5">
                    <label for="abstrak" class="<?= $labelClass ?>">Abstrak <span class="text-red-500">*</span></label>
                    <textarea id="abstrak" name="abstrak" rows="7" required placeholder="Tuliskan ringkasan latar belakang, tujuan, metode, dan hasil yang diharapkan." class="<?= $inputClass ?> resize-y"><?= htmlspecialchars($val('abstrak', $current['abstrak'] ?? '')) ?></textarea>
                </div>
            </div>
        </section>

        <section class="bg-white border border-slate-200 rounded-2xl shadow-sm overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100"><h2 class="text-sm font-bold text-slate-800">Referensi</h2></div>
            <div class="p-6">
                <p class="text-xs text-slate-500 mb-4">Tambahkan detail sumber pustaka yang digunakan dalam penelitian.</p>
                <div id="reference-list">
                    <?php foreach ($referenceItems as $reference): ?>
                        <div class="reference-card bg-slate-50 border border-slate-200 rounded-xl p-4 relative mb-4">
                            <button type="button" onclick="hapusReferensi(this)" class="reference-delete hidden absolute top-3 right-3 inline-flex items-center justify-center w-8 h-8 rounded-lg text-red-500 hover:text-red-700 hover:bg-red-50 transition-colors" aria-label="Hapus referensi" title="Hapus referensi">
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                            </button>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pr-8">
                                <div class="md:col-span-2 flex flex-col gap-1.5">
                                    <label class="<?= $labelClass ?>">Judul</label>
                                    <input type="text" class="ref-judul <?= $inputClass ?>" value="<?= htmlspecialchars($reference['judul']) ?>" placeholder="Judul buku, artikel, atau publikasi">
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <label class="<?= $labelClass ?>">Penulis</label>
                                    <input type="text" class="ref-penulis <?= $inputClass ?>" value="<?= htmlspecialchars($reference['penulis']) ?>" placeholder="Nama penulis">
                                </div>
                                <div class="flex flex-col gap-1.5">
                                    <label class="<?= $labelClass ?>">Tahun</label>
                                    <input type="number" min="1000" max="9999" class="ref-tahun <?= $inputClass ?>" value="<?= htmlspecialchars($reference['tahun']) ?>" placeholder="Contoh: 2024">
                                </div>
                                <div class="md:col-span-2 flex flex-col gap-1.5">
                                    <label class="<?= $labelClass ?>">DOI / Link</label>
                                    <input type="text" class="ref-doi <?= $inputClass ?>" value="<?= htmlspecialchars($reference['doi']) ?>" placeholder="https://doi.org/... atau tautan sumber">
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <template id="reference-template">
                    <div class="reference-card bg-slate-50 border border-slate-200 rounded-xl p-4 relative mb-4">
                        <button type="button" onclick="hapusReferensi(this)" class="reference-delete absolute top-3 right-3 inline-flex items-center justify-center w-8 h-8 rounded-lg text-red-500 hover:text-red-700 hover:bg-red-50 transition-colors" aria-label="Hapus referensi" title="Hapus referensi">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                        </button>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pr-8">
                            <div class="md:col-span-2 flex flex-col gap-1.5"><label class="<?= $labelClass ?>">Judul</label><input type="text" class="ref-judul <?= $inputClass ?>" placeholder="Judul buku, artikel, atau publikasi"></div>
                            <div class="flex flex-col gap-1.5"><label class="<?= $labelClass ?>">Penulis</label><input type="text" class="ref-penulis <?= $inputClass ?>" placeholder="Nama penulis"></div>
                            <div class="flex flex-col gap-1.5"><label class="<?= $labelClass ?>">Tahun</label><input type="number" min="1000" max="9999" class="ref-tahun <?= $inputClass ?>" placeholder="Contoh: 2024"></div>
                            <div class="md:col-span-2 flex flex-col gap-1.5"><label class="<?= $labelClass ?>">DOI / Link</label><input type="text" class="ref-doi <?= $inputClass ?>" placeholder="https://doi.org/... atau tautan sumber"></div>
                        </div>
                    </div>
                </template>
                <input type="hidden" name="sumber_referensi" id="sumber_referensi_input" value="">
                <button type="button" onclick="tambahReferensi()" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-primary text-sm font-semibold text-primary hover:bg-primary/5 transition-colors focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <span class="text-lg leading-none">+</span><span>Tambah Referensi</span>
                </button>
            </div>
        </section>

        <div class="flex items-center justify-end gap-3 pb-2">
            <a href="<?= BASE_URL ?>/admin/pengajuan-judul" class="inline-flex items-center px-5 py-2.5 rounded-lg border border-slate-300 text-sm font-semibold text-slate-600 hover:bg-slate-50 hover:border-slate-400 transition-colors focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</a>
            <button type="submit" class="inline-flex items-center gap-2 bg-primary hover:bg-primaryhover text-white font-semibold text-sm px-6 py-2.5 rounded-lg shadow-sm transition-colors focus:outline-none focus:ring-2 focus:ring-primary/50">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                <span><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pengajuan' ?></span>
            </button>
        </div>
    </form>
</div>

<script>
  (function () {
    var referenceList = document.getElementById('reference-list');
    var referenceTemplate = document.getElementById('reference-template');
    var form = document.getElementById('pengajuan-form');
    var hiddenInput = document.getElementById('sumber_referensi_input');

    function syncDeleteButtons() {
      var cards = referenceList.querySelectorAll('.reference-card');
      cards.forEach(function (card) {
        card.querySelector('.reference-delete').classList.toggle('hidden', cards.length <= 1);
      });
    }

    window.tambahReferensi = function () {
      var card = referenceTemplate.content.firstElementChild.cloneNode(true);
      referenceList.appendChild(card);
      syncDeleteButtons();
      card.querySelector('.ref-judul').focus();
    }

    window.hapusReferensi = function (button) {
      var cards = referenceList.querySelectorAll('.reference-card');
      if (cards.length <= 1) return;
      button.closest('.reference-card').remove();
      syncDeleteButtons();
    }

    form.addEventListener('submit', function () {
      var referensiArray = Array.from(referenceList.querySelectorAll('.reference-card')).map(function (card) {
        return {
          judul: card.querySelector('.ref-judul').value.trim(),
          penulis: card.querySelector('.ref-penulis').value.trim(),
          tahun: card.querySelector('.ref-tahun').value.trim(),
          doi: card.querySelector('.ref-doi').value.trim()
        };
      });
      hiddenInput.value = JSON.stringify(referensiArray);
    });

    syncDeleteButtons();
  })();
</script>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
