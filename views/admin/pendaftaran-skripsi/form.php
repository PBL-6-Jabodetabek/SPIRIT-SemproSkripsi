<?php
$page = 'pendaftaran-skripsi';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit' : 'Tambah') . ' Pendaftaran Sidang Skripsi - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/skripsi/pendaftaran'), '/');
require_once __DIR__ . '/../../layout/header.php';

$values = is_array($values ?? null) ? $values : [];
$registration = is_array($registration ?? null) ? $registration : null;
$studentOptions = is_array($studentOptions ?? null) ? $studentOptions : [];
$dosenOptions = is_array($dosenOptions ?? null) ? $dosenOptions : [];

$selectedTaId = (string) ($values['tugas_akhir_id'] ?? ($registration['id'] ?? ''));
$selectedDosenId = (string) ($values['dosen_pembimbing_id'] ?? ($registration['dosen_pembimbing_id'] ?? ''));
$catatanValue = (string) ($values['catatan'] ?? '');

$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>

<div class="mx-auto max-w-3xl space-y-6 font-sans">
    <!-- Navigasi Kembali -->
    <header class="flex flex-col gap-4 pb-2 sm:flex-row sm:items-center sm:justify-between">
        <a href="<?= BASE_URL . $baseRoute . ($isEdit && !empty($registration['id']) ? '/' . urlencode((string) $registration['id']) : '') ?>" class="inline-flex items-center gap-2 rounded-lg px-1 py-1 text-sm font-semibold text-slate-500 transition-colors hover:text-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            <span>Kembali</span>
        </a>
    </header>

    <!-- Flash Notifications -->
    <?php if (!empty($error)): ?>
        <div class="flex items-center gap-2 rounded-xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800 shadow-sm" role="alert">
            <svg class="h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
            </svg>
            <span><?= $escape($error) ?></span>
        </div>
    <?php endif; ?>

    <!-- Form Section -->
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm sm:p-8">
        <div class="mb-6 border-b border-slate-100 pb-4">
            <h1 class="text-xl font-bold tracking-tight text-slate-800"><?= $isEdit ? 'Edit Pendaftaran Sidang Skripsi' : 'Tambah Pendaftaran Sidang Skripsi' ?></h1>
            <p class="mt-1 text-sm text-slate-500"><?= $isEdit ? 'Perbarui data pembimbing atau catatan pendaftaran skripsi.' : 'Daftarkan mahasiswa ke dalam antrean pendaftaran sidang skripsi.' ?></p>
        </div>

        <form action="<?= BASE_URL . $baseRoute . ($isEdit ? '/' . urlencode((string) $registration['id']) . '/update' : '/store') ?>" method="POST" class="space-y-6">
            <?= Auth::csrfField() ?>

            <?php if ($isEdit): ?>
                <!-- Informasi Mahasiswa (Read-only saat edit) -->
                <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 space-y-2">
                    <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</p>
                    <p class="text-base font-bold text-slate-800"><?= $escape($registration['nama'] ?? '-') ?> <span class="text-xs font-normal text-slate-500">(NIM: <?= $escape($registration['nim'] ?? '-') ?>)</span></p>
                    <p class="text-xs text-slate-600"><span class="font-semibold">Judul:</span> <?= $escape($registration['judul'] ?? '-') ?></p>
                </div>
            <?php else: ?>
                <!-- Dropdown Pilih Mahasiswa / Tugas Akhir -->
                <div>
                    <label for="tugas_akhir_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                        Pilih Mahasiswa & Tugas Akhir <span class="text-red-500">*</span>
                    </label>
                    <select id="tugas_akhir_id" name="tugas_akhir_id" required class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                        <option value="">-- Pilih Mahasiswa --</option>
                        <?php foreach ($studentOptions as $opt): ?>
                            <option value="<?= $escape($opt['tugas_akhir_id']) ?>" <?= $selectedTaId === (string) $opt['tugas_akhir_id'] ? 'selected' : '' ?>>
                                <?= $escape($opt['nama']) ?> (<?= $escape($opt['nim']) ?>) - <?= $escape($opt['judul']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            <?php endif; ?>

            <!-- Dropdown Dosen Pembimbing -->
            <div>
                <label for="dosen_pembimbing_id" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Dosen Pembimbing
                </label>
                <select id="dosen_pembimbing_id" name="dosen_pembimbing_id" data-advisor-select data-searchable="true" class="block w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">-- Tetapkan / Ubah Pembimbing (Opsional) --</option>
                    <?php foreach ($dosenOptions as $d): ?>
                        <?php
                        $dNama = trim((string) ($d['nama_lengkap'] ?? ''));
                        $dDepan = trim((string) ($d['gelar_depan'] ?? ''));
                        $dBelakang = trim((string) ($d['gelar_belakang'] ?? ''));
                        $dFull = ($dDepan !== '' ? $dDepan . ' ' : '') . $dNama . ($dBelakang !== '' ? ', ' . $dBelakang : '');
                        $quotaUsed = (int) ($d['bimbingan_terpakai'] ?? 0);
                        $quotaMax = (int) ($d['kuota_bimbingan'] ?? 0);
                        $dosenIdentity = 'NIDN ' . (!empty($d['nidn']) ? $d['nidn'] : '—');
                        $quotaSuffix = $quotaMax > 0 ? " ({$quotaUsed}/{$quotaMax})" : '';
                        ?>
                        <option value="<?= $escape($d['id']) ?>" data-advisor-name="<?= $escape($dFull) ?>" data-advisor-identity="<?= $escape($dosenIdentity) ?>" data-quota-used="<?= $quotaMax > 0 ? $quotaUsed : '' ?>" data-quota-max="<?= $quotaMax > 0 ? $quotaMax : '' ?>" <?= $selectedDosenId === (string) $d['id'] ? 'selected' : '' ?>>
                            <?= $escape($dFull . $quotaSuffix . ' — ' . $dosenIdentity) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Catatan Admin -->
            <div>
                <label for="catatan" class="block text-xs font-bold uppercase tracking-wider text-slate-700 mb-1.5">
                    Catatan Admin (Opsional)
                </label>
                <textarea id="catatan" name="catatan" rows="3" placeholder="Tambahkan catatan khusus pendaftaran jika diperlukan..." class="block w-full rounded-xl border border-slate-300 bg-white p-3 text-sm text-slate-800 shadow-sm focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><?= $escape($catatanValue) ?></textarea>
            </div>

            <!-- Tombol Aksi -->
            <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
                <a href="<?= BASE_URL . $baseRoute ?>" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">
                    Batal
                </a>
                <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-xl bg-primary px-5 py-2.5 text-sm font-bold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    <span><?= $isEdit ? 'Simpan Perubahan' : 'Daftarkan Sidang' ?></span>
                </button>
            </div>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
