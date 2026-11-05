<?php
$page = 'pengajuan-judul';
$title = 'Pengajuan Judul - SPIRIT Academic';
require_once __DIR__ . '/../layout/header.php';
$old = $old ?? [];
$oldValue = static fn(string $key, string $default = ''): string => (string) ($old[$key] ?? $default);
$oldReferences = $old['sumber_referensi'] ?? [''];
if (!is_array($oldReferences) || $oldReferences === []) $oldReferences = [''];
$oldReferences = array_values(array_filter($oldReferences, 'is_scalar'));
if ($oldReferences === []) $oldReferences = [''];
$oldAdvisors = $old['pembimbing_ids'] ?? [];
if (!is_array($oldAdvisors)) $oldAdvisors = [];
$submittedReferences = json_decode((string) ($submission['sumber_referensi_json'] ?? '[]'), true);
if (!is_array($submittedReferences)) $submittedReferences = [];
$submittedReferences = array_values(array_filter($submittedReferences, 'is_scalar'));
?>
<main>
    <h1>Pengajuan Judul</h1>
    <p>Ajukan judul tugas akhir untuk tahun akademik aktif.</p>

    <?php if (!empty($success)): ?><p><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <?php if (!empty($errors)): ?><ul><?php foreach ($errors as $message): ?><li><?= htmlspecialchars($message) ?></li><?php endforeach; ?></ul><?php endif; ?>

    <?php if (!empty($hasSubmitted)): ?>
        <p>Berikut pengajuan judul yang sudah Anda kirim. Data ini hanya dapat dilihat dan tidak dapat diubah.</p>
        <fieldset disabled>
            <legend>Informasi Pengajuan</legend>
            <p>Tahun akademik <?= htmlspecialchars(($submission['tahun'] ?? '-') . ' / ' . ($submission['semester'] ?? '-')) ?></p>
            <p><label for="submitted_judul">Judul</label><br><input id="submitted_judul" type="text" value="<?= htmlspecialchars($submission['judul'] ?? '') ?>"></p>
            <p><label for="submitted_subjudul">Subjudul</label><br><input id="submitted_subjudul" type="text" value="<?= htmlspecialchars($submission['sub_judul'] ?? '') ?>"></p>
            <p><label for="submitted_topik">Topik Dosen</label><br><input id="submitted_topik" type="text" value="<?= htmlspecialchars($submission['topik_dosen_judul'] ?? 'Judul sendiri') ?>"></p>
            <p><label for="submitted_abstrak">Abstrak</label><br><textarea id="submitted_abstrak" rows="6"><?= htmlspecialchars($submission['abstrak'] ?? '') ?></textarea></p>
            <p>Sumber Referensi</p>
            <?php if ($submittedReferences): foreach ($submittedReferences as $reference): ?>
                <p><input type="text" value="<?= htmlspecialchars((string) $reference) ?>"></p>
            <?php endforeach; else: ?>
                <p><input type="text" value="Tidak ada sumber referensi"></p>
            <?php endif; ?>
            <p>Pilihan Dosen Pembimbing (berdasarkan prioritas)</p>
            <?php if (!empty($submission['pembimbing'])): foreach ($submission['pembimbing'] as $index => $advisor): ?>
                <p><input type="text" value="Prioritas <?= $index + 1 ?> — <?= htmlspecialchars($advisor) ?>"></p>
            <?php endforeach; else: ?>
                <p><input type="text" value="Belum memilih dosen pembimbing"></p>
            <?php endif; ?>
            <p><label for="submitted_status">Status</label><br><input id="submitted_status" type="text" value="<?= htmlspecialchars(ucwords(str_replace('_', ' ', $submission['status'] ?? ''))) ?>"></p>
        </fieldset>
    <?php elseif ($academicYear === null): ?>
        <p>Tahun akademik aktif belum tersedia. Pengajuan belum dapat dikirim.</p>
    <?php else: ?>
    <form action="<?= BASE_URL ?>/mahasiswa/pengajuan-judul" method="post">
        <?= Auth::csrfField() ?>
        <fieldset>
            <legend>Informasi Judul</legend>
            <p>Tahun akademik <?= htmlspecialchars($academicYear['tahun'] . ' / ' . $academicYear['semester']) ?></p>
            <p><label for="judul">Judul *</label><br><input id="judul" name="judul" type="text" maxlength="255" required value="<?= htmlspecialchars($oldValue('judul')) ?>"></p>
            <p><label for="sub_judul">Subjudul (opsional)</label><br><input id="sub_judul" name="sub_judul" type="text" maxlength="255" value="<?= htmlspecialchars($oldValue('sub_judul')) ?>"></p>
            <p>
                <label for="topik_dosen_id">Topik Dosen (opsional)</label><br>
                <select id="topik_dosen_id" name="topik_dosen_id">
                    <option value="">Ajukan judul sendiri</option>
                    <?php foreach ($topics as $topic): ?>
                        <option value="<?= htmlspecialchars($topic['id']) ?>" data-advisor="<?= htmlspecialchars($topic['dosen_id']) ?>" <?= $oldValue('topik_dosen_id') === $topic['id'] ? 'selected' : '' ?>><?= htmlspecialchars($topic['judul'] . ' — ' . $topic['dosen_nama']) ?></option>
                    <?php endforeach; ?>
                </select>
                <br><small>Memilih topik akan mengutamakan dosen pemilik topik sebagai pembimbing pertama.</small>
            </p>
            <p><label for="abstrak">Abstrak *</label><br><textarea id="abstrak" name="abstrak" rows="6" required><?= htmlspecialchars($oldValue('abstrak')) ?></textarea></p>
            <p>Sumber Referensi</p>
            <div id="references">
                <?php foreach ($oldReferences as $reference): ?>
                    <p><input name="sumber_referensi[]" type="text" value="<?= htmlspecialchars((string) $reference) ?>" placeholder="Judul, penulis, tahun, atau tautan"> <button type="button" data-remove-reference>Hapus</button></p>
                <?php endforeach; ?>
            </div>
            <button id="add-reference" type="button">Tambah referensi</button>
        </fieldset>

        <fieldset>
            <legend>Pilihan Dosen Pembimbing</legend>
            <p>Wajib memilih tepat tiga dosen sesuai urutan prioritas. Dosen tidak dapat dipilih lebih dari satu kali.</p>
            <?php for ($i = 0; $i < 3; $i++): ?>
                <p>
                    <label for="pembimbing_<?= $i + 1 ?>">Prioritas <?= $i + 1 ?><?= $i === 0 ? ' (utama)' : '' ?></label><br>
                    <select id="pembimbing_<?= $i + 1 ?>" name="pembimbing_ids[]" data-advisor-select required>
                        <option value="">Tidak dipilih</option>
                        <?php foreach ($dosenOptions as $dosen): ?>
                            <?php $label = trim(($dosen['nama_lengkap'] ?? '') . (!empty($dosen['nidn']) ? ' — NIDN ' . $dosen['nidn'] : (!empty($dosen['nip']) ? ' — NIP ' . $dosen['nip'] : ''))); ?>
                            <option value="<?= htmlspecialchars($dosen['id']) ?>" <?= ($oldAdvisors[$i] ?? '') === $dosen['id'] ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
            <?php endfor; ?>
        </fieldset>
        <p><button type="submit">Kirim Pengajuan</button></p>
    </form>
    <?php endif; ?>
</main>

<script>
(() => {
    const references = document.getElementById('references');
    const addReference = document.getElementById('add-reference');
    const topik = document.getElementById('topik_dosen_id');
    const advisorSelects = [...document.querySelectorAll('[data-advisor-select]')];
    if (addReference && references) {
        addReference.addEventListener('click', () => {
            const row = document.createElement('p');
            row.innerHTML = '<input name="sumber_referensi[]" type="text" placeholder="Judul, penulis, tahun, atau tautan"> <button type="button" data-remove-reference>Hapus</button>';
            references.appendChild(row);
        });
        references.addEventListener('click', (event) => {
            if (event.target.closest('[data-remove-reference]')) {
                const rows = references.querySelectorAll('p');
                if (rows.length > 1) event.target.closest('p').remove();
                else rows[0].querySelector('input').value = '';
            }
        });
    }
    const updateUniqueChoices = () => {
        const chosen = advisorSelects.map((select) => select.value).filter(Boolean);
        advisorSelects.forEach((select) => [...select.options].forEach((option) => {
            option.disabled = option.value !== '' && chosen.includes(option.value) && option.value !== select.value;
        }));
    };
    const updateTopicAdvisor = () => {
        const advisorId = topik?.selectedOptions[0]?.dataset.advisor || '';
        if (advisorId) advisorSelects[0].value = advisorId;
        advisorSelects.forEach((select, index) => {
            if (index > 0 && advisorId && select.value === advisorId) select.value = '';
        });
        updateUniqueChoices();
    };
    advisorSelects.forEach((select) => select.addEventListener('change', updateUniqueChoices));
    topik?.addEventListener('change', updateTopicAdvisor);
    updateTopicAdvisor();
})();
</script>
