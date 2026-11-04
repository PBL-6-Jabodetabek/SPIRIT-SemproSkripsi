<?php
$page = 'pengajuan-judul';
$isEdit = !empty($isEdit);
$title = ($isEdit ? 'Edit Pengajuan Judul' : 'Tambah Pengajuan Judul') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$old = $old ?? [];
$current = $pengajuan ?? [];
$val = static function (string $key, $default = '') use ($old): string {
    return (string) ($old[$key] ?? $default);
};
$action = $isEdit
    ? BASE_URL . '/admin/pengajuan-judul/' . rawurlencode($current['id']) . '/update'
    : BASE_URL . '/admin/pengajuan-judul/store';
$references = $val('sumber_referensi', $current['sumber_referensi_json'] ?? '[]');
$decodedReferences = json_decode($references, true);
if (json_last_error() === JSON_ERROR_NONE) {
    $references = json_encode($decodedReferences, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
}
$selectedMahasiswa = $val('mahasiswa_id', $current['mahasiswa_id'] ?? '');
$selectedTopik = $val('topik_dosen_id', $current['topik_dosen_id'] ?? '');
$selectedDosen = $val('dosen_pembimbing_id', $current['dosen_pembimbing_id'] ?? '');
$selectedTahun = $val('tahun_akademik_id', $current['tahun_akademik_id'] ?? '');
?>
<main>
    <h1><?= $isEdit ? 'Edit Pengajuan Judul' : 'Tambah Pengajuan Judul' ?></h1>
    <p><a href="<?= BASE_URL ?>/admin/pengajuan-judul">Kembali ke daftar pengajuan</a></p>
    <?php if (!empty($errors)): ?><ul><?php foreach ($errors as $message): ?><li><?= htmlspecialchars($message) ?></li><?php endforeach; ?></ul><?php endif; ?>
    <form action="<?= $action ?>" method="post">
        <?= Auth::csrfField() ?>
        <p>
            <label for="mahasiswa_id">Mahasiswa</label>
            <select id="mahasiswa_id" name="mahasiswa_id" required>
                <option value="">Pilih mahasiswa</option>
                <?php $studentFound = false; foreach ($mahasiswaOptions as $student): ?>
                    <?php if ($student['id'] === $selectedMahasiswa) $studentFound = true; ?>
                    <option value="<?= htmlspecialchars($student['id']) ?>" <?= $student['id'] === $selectedMahasiswa ? 'selected' : '' ?>><?= htmlspecialchars($student['nama_lengkap'] . ' (' . $student['nim'] . ')') ?></option>
                <?php endforeach; ?>
                <?php if ($selectedMahasiswa !== '' && !$studentFound): ?><option value="<?= htmlspecialchars($selectedMahasiswa) ?>" selected><?= htmlspecialchars(($current['mahasiswa_nama'] ?? 'Mahasiswa tersimpan') . (!empty($current['nim']) ? ' (' . $current['nim'] . ')' : '')) ?></option><?php endif; ?>
            </select>
        </p>
        <p>
            <label for="topik_dosen_id">Topik dosen</label>
            <select id="topik_dosen_id" name="topik_dosen_id" required>
                <option value="">Pilih topik dosen</option>
                <?php $topicFound = false; foreach ($topikOptions as $topic): ?>
                    <?php if ($topic['id'] === $selectedTopik) $topicFound = true; ?>
                    <option value="<?= htmlspecialchars($topic['id']) ?>" <?= $topic['id'] === $selectedTopik ? 'selected' : '' ?>><?= htmlspecialchars($topic['judul'] . ' — ' . $topic['dosen_nama'] . ' (' . $topic['tahun'] . '/' . $topic['semester'] . ')') ?></option>
                <?php endforeach; ?>
                <?php if ($selectedTopik !== '' && !$topicFound): ?><option value="<?= htmlspecialchars($selectedTopik) ?>" selected><?= htmlspecialchars($current['topik_dosen_judul'] ?? 'Topik tersimpan') ?></option><?php endif; ?>
            </select>
        </p>
        <p>
            <label for="judul">Judul</label>
            <input id="judul" name="judul" type="text" maxlength="255" required value="<?= htmlspecialchars($val('judul', $current['judul'] ?? '')) ?>">
        </p>
        <p>
            <label for="type">Jenis pengajuan</label>
            <?php $selectedType = $val('type', $current['type'] ?? 'judul_sendiri'); ?>
            <select id="type" name="type" required>
                <option value="judul_sendiri" <?= $selectedType === 'judul_sendiri' ? 'selected' : '' ?>>Judul sendiri</option>
                <option value="judul_dosen" <?= $selectedType === 'judul_dosen' ? 'selected' : '' ?>>Judul dosen</option>
            </select>
        </p>
        <p>
            <label for="dosen_pembimbing_id">Dosen pembimbing (opsional)</label>
            <select id="dosen_pembimbing_id" name="dosen_pembimbing_id">
                <option value="">Belum ditentukan</option>
                <?php $advisorFound = false; foreach ($dosenOptions as $advisor): ?>
                    <?php if ($advisor['id'] === $selectedDosen) $advisorFound = true; ?>
                    <option value="<?= htmlspecialchars($advisor['id']) ?>" <?= $advisor['id'] === $selectedDosen ? 'selected' : '' ?>><?= htmlspecialchars($advisor['nama_lengkap'] . (!empty($advisor['nip']) ? ' (' . $advisor['nip'] . ')' : '')) ?></option>
                <?php endforeach; ?>
                <?php if ($selectedDosen !== '' && !$advisorFound): ?><option value="<?= htmlspecialchars($selectedDosen) ?>" selected><?= htmlspecialchars($current['pembimbing_nama'] ?? 'Dosen tersimpan') ?></option><?php endif; ?>
            </select>
        </p>
        <p>
            <label for="tahun_akademik_id">Tahun akademik</label>
            <select id="tahun_akademik_id" name="tahun_akademik_id" required>
                <option value="">Pilih tahun akademik</option>
                <?php $yearFound = false; foreach ($tahunOptions as $year): ?>
                    <?php if ($year['id'] === $selectedTahun) $yearFound = true; ?>
                    <option value="<?= htmlspecialchars($year['id']) ?>" <?= $year['id'] === $selectedTahun ? 'selected' : '' ?>><?= htmlspecialchars($year['tahun'] . ' / ' . $year['semester']) ?></option>
                <?php endforeach; ?>
                <?php if ($selectedTahun !== '' && !$yearFound): ?><option value="<?= htmlspecialchars($selectedTahun) ?>" selected><?= htmlspecialchars(isset($current['tahun']) ? $current['tahun'] . ' / ' . $current['semester'] : 'Tahun akademik tersimpan') ?></option><?php endif; ?>
            </select>
        </p>
        <p>
            <label for="status">Status</label>
            <?php
            $selectedStatus = $val('status', $current['status'] ?? 'pengajuan_judul');
            $statusOptions = [
                'pengajuan_judul' => 'Pengajuan Judul',
                'bimbingan_proposal' => 'Bimbingan Proposal',
                'seminar_proposal' => 'Seminar Proposal',
                'revisi_proposal' => 'Revisi Proposal',
                'bimbingan_skripsi' => 'Bimbingan Skripsi',
                'sidang_skripsi' => 'Sidang Skripsi',
                'revisi_skripsi' => 'Revisi Skripsi',
                'lulus' => 'Lulus',
                'tidak_lulus' => 'Tidak Lulus',
            ];
            ?>
            <select id="status" name="status" required>
                <?php foreach ($statusOptions as $value => $label): ?>
                    <option value="<?= htmlspecialchars($value) ?>" <?= $selectedStatus === $value ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
            </select>
        </p>
        <p>
            <label for="sub_judul">Subjudul</label>
            <input id="sub_judul" name="sub_judul" type="text" maxlength="255" required value="<?= htmlspecialchars($val('sub_judul', $current['sub_judul'] ?? '')) ?>">
        </p>
        <p>
            <label for="abstrak">Abstrak</label>
            <textarea id="abstrak" name="abstrak" rows="6" required><?= htmlspecialchars($val('abstrak', $current['abstrak'] ?? '')) ?></textarea>
        </p>
        <p>
            <label for="studi_kasus">Studi kasus</label>
            <textarea id="studi_kasus" name="studi_kasus" rows="4" required><?= htmlspecialchars($val('studi_kasus', $current['studi_kasus'] ?? '')) ?></textarea>
        </p>
        <p>
            <label for="sumber_referensi">Sumber referensi (JSON array)</label>
            <textarea id="sumber_referensi" name="sumber_referensi" rows="6" required><?= htmlspecialchars($references ?: '[]') ?></textarea>
        </p>
        <button type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pengajuan' ?></button>
    </form>
</main>
