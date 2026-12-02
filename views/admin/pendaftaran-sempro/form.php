<?php
$page = 'pendaftaran-sempro';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Pendaftaran Sempro' : 'Tambah Pendaftaran Sempro') . ' - SPIRIT Academic';
$baseRoute = rtrim((string) ($baseRoute ?? '/admin/sempro/pendaftaran'), '/');
require_once __DIR__ . '/../../layout/header.php';

$registration = is_array($registration ?? null) ? $registration : [];
$taOptions = is_array($taOptions ?? null) ? $taOptions : [];
$dosenOptions = is_array($dosenOptions ?? null) ? $dosenOptions : [];
$old = is_array($old ?? null) ? $old : [];
$errors = is_array($errors ?? null) ? $errors : [];

$valTaId = (string) ($old['tugas_akhir_id'] ?? ($isEdit ? ($registration['id'] ?? '') : ''));
$valDosenId = (string) ($old['dosen_pembimbing_id'] ?? ($isEdit ? ($registration['dosen_pembimbing_id'] ?? '') : ''));
$valStage = (string) ($old['stage'] ?? ($isEdit ? ($registration['form_stage'] ?? 'menunggu_verifikasi') : 'menunggu_pembimbing'));
$valCatatan = (string) ($old['catatan'] ?? '');
$valApplyToGroup = array_key_exists('apply_to_group', $old) ? !empty($old['apply_to_group']) : false;

$actionUrl = $isEdit
    ? BASE_URL . $baseRoute . '/' . urlencode((string) ($registration['id'] ?? '')) . '/update'
    : BASE_URL . $baseRoute . '/store';

$inputClass = 'block w-full bg-white border border-slate-300 rounded-lg px-4 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-primary focus:ring-2 focus:ring-primary/20 transition';
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? '-'), ENT_QUOTES, 'UTF-8');
?>

<div class="mx-auto max-w-4xl space-y-6 font-sans">
    <!-- Header halaman -->
    <div class="flex items-center gap-3">
        <a href="<?= BASE_URL . $baseRoute ?>" class="inline-flex h-9 w-9 items-center justify-center rounded-lg border border-slate-200 text-slate-500 transition-colors hover:bg-slate-50 hover:text-slate-800 focus:outline-none focus:ring-2 focus:ring-slate-300" aria-label="Kembali ke daftar pendaftaran sempro">
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M19 12H5M12 5l-7 7 7 7"></path></svg>
        </a>
        <div>
            <h1 class="text-xl font-bold leading-tight text-slate-800"><?= $isEdit ? 'Edit Pendaftaran Seminar Proposal' : 'Tambah Pendaftaran Seminar Proposal' ?></h1>
            <p class="mt-0.5 text-sm text-slate-500"><?= $isEdit ? 'Perbarui tahapan pendaftaran, pembimbing, atau draft proposal mahasiswa.' : 'Daftarkan tugas akhir mahasiswa ke proses pendaftaran seminar proposal.' ?></p>
        </div>
    </div>

    <!-- Error Alerts -->
    <?php if (!empty($errors)): ?>
        <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 shadow-sm" role="alert">
            <div class="flex items-start gap-2.5">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
                </svg>
                <div class="flex-1">
                    <p class="mb-1 font-bold">Terjadi kesalahan pada pengisian form:</p>
                    <ul class="list-inside list-disc space-y-1 text-xs">
                        <?php foreach ($errors as $err): ?>
                            <li><?= $escape($err) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Form -->
    <form action="<?= $actionUrl ?>" method="POST" enctype="multipart/form-data" class="space-y-6">
        <?= Auth::csrfField() ?>

        <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
            <div class="border-b border-slate-100 px-6 py-4">
                <h2 class="text-sm font-bold text-slate-800">Data Mahasiswa & Tugas Akhir</h2>
                <p class="mt-1 text-xs text-slate-500">Pilih tugas akhir dan atur pembimbing serta tahapan pendaftaran sempro.</p>
            </div>

            <div class="grid grid-cols-1 gap-6 p-6">
                <?php if (!$isEdit): ?>
                    <div class="flex flex-col gap-1.5">
                        <label for="tugas_akhir_id" class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-700">Mahasiswa / Tugas Akhir <span class="text-red-500">*</span></label>
                        <select id="tugas_akhir_id" name="tugas_akhir_id" required class="<?= $inputClass ?>">
                            <option value="">Pilih mahasiswa & judul tugas akhir</option>
                            <?php foreach ($taOptions as $opt): ?>
                                <?php $optId = (string) ($opt['id'] ?? ''); ?>
                                <option value="<?= $escape($optId) ?>" <?= $valTaId === $optId ? 'selected' : '' ?>>
                                    <?= $escape(($opt['mahasiswa_nama'] ?? '-') . ' (' . ($opt['nim'] ?? '-') . ') — ' . ($opt['judul'] ?? '-') . ' [' . ($opt['tahun_akademik_label'] ?? '-') . ']') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                <?php else: ?>
                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4">
                        <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Mahasiswa</p>
                        <p class="mt-1 text-sm font-bold text-slate-800"><?= $escape($registration['nama'] ?? '-') ?> (NIM <?= $escape($registration['nim'] ?? '-') ?>)</p>
                        <p class="mt-1 text-xs text-slate-600"><?= $escape($registration['judul'] ?? '-') ?></p>
                        <p class="mt-1 text-xs text-slate-500">
                            Tahun Akademik <?= $escape($registration['tahun_akademik'] ?? '-') ?> · Bimbingan <?= $escape($registration['bimbingan'] ?? '-') ?>
                        </p>
                    </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 gap-6 md:grid-cols-2">
                    <div class="flex flex-col gap-1.5">
                        <label for="dosen_pembimbing_id" class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-700">Dosen Pembimbing</label>
                        <select id="dosen_pembimbing_id" name="dosen_pembimbing_id" data-advisor-select data-searchable="true" class="<?= $inputClass ?>">
                            <option value="">Gunakan pembimbing saat ini / belum ditetapkan</option>
                            <?php foreach ($dosenOptions as $dosen): ?>
                                <?php
                                $dId = (string) ($dosen['id'] ?? '');
                                $dosenName = (string) ($dosen['label'] ?? '-');
                                $quotaUsed = (int) ($dosen['bimbingan_terpakai'] ?? 0);
                                $quotaMax = (int) ($dosen['kuota_bimbingan'] ?? 0);
                                $dosenIdentity = 'NIDN ' . (!empty($dosen['nidn']) ? $dosen['nidn'] : '—');
                                $quotaSuffix = $quotaMax > 0 ? " ({$quotaUsed}/{$quotaMax})" : '';
                                ?>
                                <option value="<?= $escape($dId) ?>" data-advisor-name="<?= $escape($dosenName) ?>" data-advisor-identity="<?= $escape($dosenIdentity) ?>" data-quota-used="<?= $quotaMax > 0 ? $quotaUsed : '' ?>" data-quota-max="<?= $quotaMax > 0 ? $quotaMax : '' ?>" <?= $valDosenId === $dId ? 'selected' : '' ?>>
                                    <?= $escape($dosenName . $quotaSuffix . ' — ' . $dosenIdentity) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="flex flex-col gap-1.5">
                        <label for="stage" class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-700">Tahapan Status Pendaftaran <span class="text-red-500">*</span></label>
                        <select id="stage" name="stage" required class="<?= $inputClass ?>">
                            <option value="menunggu_verifikasi" <?= $valStage === 'menunggu_verifikasi' ? 'selected' : '' ?>>Menunggu Verifikasi (Tahap Bimbingan Proposal)</option>
                            <option value="menunggu_pembimbing" <?= $valStage === 'menunggu_pembimbing' ? 'selected' : '' ?>>Menunggu Persetujuan Pembimbing (Pengajuan Seminar)</option>
                            <option value="disetujui_pembimbing" <?= $valStage === 'disetujui_pembimbing' ? 'selected' : '' ?>>Disetujui Pembimbing (Siap Daftar Mahasiswa)</option>
                            <option value="siap_dijadwalkan" <?= $valStage === 'siap_dijadwalkan' ? 'selected' : '' ?>>Terdaftar / Siap Dijadwalkan (Seminar Proposal)</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-col gap-2">
                    <label for="draft_proposal" class="text-xs font-semibold uppercase tracking-wider text-slate-700">
                        Draft Proposal (PDF) <span class="font-medium normal-case text-slate-400">(opsional, maksimal 10 MB, disimpan di S3)</span>
                    </label>
                    <input id="draft_proposal" name="draft_proposal" type="file" accept=".pdf,application/pdf" class="block w-full text-sm text-slate-600 file:mr-4 file:cursor-pointer file:rounded-lg file:border file:border-slate-300 file:bg-white file:px-4 file:py-2 file:text-sm file:font-semibold file:text-slate-700 hover:file:bg-slate-50">
                    <?php if ($isEdit && !empty($registration['draft_proposal_url'])): ?>
                        <div class="mt-1 flex flex-wrap items-center gap-4">
                            <a href="<?= htmlspecialchars((string) $registration['draft_proposal_url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer" class="text-xs font-semibold text-primary underline underline-offset-2 hover:text-primaryhover">
                                Lihat Draft Proposal Saat Ini
                            </a>
                            <label class="inline-flex items-center gap-2 text-xs text-red-700">
                                <input type="checkbox" name="hapus_draft" value="1" class="h-4 w-4 rounded border-slate-300 text-red-600 focus:ring-red-200">
                                <span>Hapus draft proposal saat ini</span>
                            </label>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="flex flex-col gap-1.5">
                    <label for="catatan" class="mb-1 text-xs font-semibold uppercase tracking-wider text-slate-700">Catatan Admin</label>
                    <textarea id="catatan" name="catatan" rows="3" placeholder="Catatan perubahan status atau verifikasi pendaftaran (opsional)..." class="<?= $inputClass ?>"><?= $escape($valCatatan) ?></textarea>
                </div>

                <label class="inline-flex items-start gap-2.5 text-sm text-slate-700">
                    <input type="checkbox" name="apply_to_group" value="1" <?= $valApplyToGroup ? 'checked' : '' ?> class="mt-0.5 h-4 w-4 rounded border-slate-300 text-primary focus:ring-primary/30">
                    <span>
                        <span class="font-semibold">Terapkan ke seluruh anggota kelompok</span>
                        <span class="mt-0.5 block text-xs text-slate-500">Jika mahasiswa tergabung dalam kelompok, pembaruan pembimbing, draft proposal, dan status akan ikut diterapkan ke anggota kelompok lain yang belum melewati tahap sempro.</span>
                    </span>
                </label>
            </div>
        </section>

        <!-- Aksi form -->
        <div class="flex flex-col-reverse items-stretch justify-end gap-3 pb-2 sm:flex-row sm:items-center">
            <a href="<?= $isEdit ? (BASE_URL . $baseRoute . '/' . urlencode((string) ($registration['id'] ?? ''))) : (BASE_URL . $baseRoute) ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-300 px-5 py-2.5 text-sm font-semibold text-slate-600 transition-colors hover:border-slate-400 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</a>
            <button type="submit" class="inline-flex items-center justify-center gap-2 rounded-lg bg-primary px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition-colors duration-150 hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/50">
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline></svg>
                <span><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pendaftaran' ?></span>
            </button>
        </div>
    </form>
</div>

<?php require_once __DIR__ . '/../../layout/footer.php'; ?>

