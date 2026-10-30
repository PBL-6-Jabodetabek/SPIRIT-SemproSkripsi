<?php
$isEdit = !empty($isEdit);
$pageTitle = $isEdit ? 'Edit Topik Dosen' : 'Tambah Topik Dosen';

$valDosenId         = $old['dosen_id'] ?? ($isEdit ? ($topik['dosen_id'] ?? '') : '');
$valTahunAkademikId = $old['tahun_akademik_id'] ?? ($isEdit ? ($topik['tahun_akademik_id'] ?? '') : '');
$valJudul           = $old['judul'] ?? ($isEdit ? ($topik['judul'] ?? '') : '');
$valUraian          = $old['uraian'] ?? ($isEdit ? ($topik['uraian'] ?? '') : '');
$valKuotaMin        = $old['kuota_min'] ?? ($isEdit ? ($topik['kuota_min'] ?? '1') : '1');
$valKuotaMax        = $old['kuota_max'] ?? ($isEdit ? ($topik['kuota_max'] ?? '3') : '3');

if (isset($old['status'])) {
    $valStatus = ((string)$old['status'] === '1' || $old['status'] === 1);
} elseif ($isEdit) {
    $valStatus = !empty($topik['status']);
} else {
    $valStatus = true;
}

$actionUrl = $isEdit
    ? BASE_URL . '/admin/dosen/topik/update/' . urlencode($id)
    : BASE_URL . '/admin/dosen/topik/store';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= htmlspecialchars($pageTitle) ?> - SPIRIT Academic</title>
</head>
<body>

    <header>
        <h1><?= htmlspecialchars($pageTitle) ?></h1>
        <nav>
            <p><a href="<?= BASE_URL ?>/admin/dosen/topik">&larr; Kembali ke Daftar Topik Dosen</a></p>
        </nav>
    </header>

    <main>
        <?php if (!empty($errors)): ?>
            <div>
                <h3>Terjadi Kesalahan:</h3>
                <ul>
                    <?php foreach ($errors as $err): ?>
                        <li><?= htmlspecialchars($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= $actionUrl ?>">
            <fieldset>
                <legend>Informasi Topik Dosen</legend>

                <p>
                    <label for="dosen_id">Dosen Pembimbing: *</label><br>
                    <select name="dosen_id" id="dosen_id" required>
                        <option value="">-- Pilih Dosen Pembimbing --</option>
                        <?php foreach ($dosenList as $d): ?>
                            <?php
                                $namaDosenGelar = trim(($d['gelar_depan'] ? $d['gelar_depan'] . ' ' : '') . $d['nama_lengkap'] . ($d['gelar_belakang'] ? ', ' . $d['gelar_belakang'] : ''));
                                $selectedDosen = ($valDosenId === $d['id']) ? 'selected' : '';
                            ?>
                            <option value="<?= htmlspecialchars($d['id']) ?>" <?= $selectedDosen ?>>
                                <?= htmlspecialchars($namaDosenGelar) ?> (NIP: <?= htmlspecialchars($d['nip']) ?> - <?= htmlspecialchars($d['nama_prodi'] ?? '-') ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label for="tahun_akademik_id">Tahun Akademik: *</label><br>
                    <select name="tahun_akademik_id" id="tahun_akademik_id" required>
                        <option value="">-- Pilih Tahun Akademik --</option>
                        <?php foreach ($tahunAkademikList as $ta): ?>
                            <?php
                                $selectedTa = ($valTahunAkademikId === $ta['id']) ? 'selected' : '';
                                $taLabel = $ta['tahun'] . '/' . ($ta['tahun'] + 1) . ' - ' . $ta['semester'] . (!empty($ta['is_active']) ? ' (Aktif)' : '');
                            ?>
                            <option value="<?= htmlspecialchars($ta['id']) ?>" <?= $selectedTa ?>>
                                <?= htmlspecialchars($taLabel) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </p>

                <p>
                    <label for="judul">Judul Topik: *</label><br>
                    <input type="text" name="judul" id="judul" maxlength="255" size="80" required value="<?= htmlspecialchars($valJudul) ?>">
                </p>

                <p>
                    <label for="uraian">Uraian / Deskripsi Topik: *</label><br>
                    <textarea name="uraian" id="uraian" rows="7" cols="80" required><?= htmlspecialchars($valUraian) ?></textarea>
                </p>

                <p>
                    <label for="kuota_min">Kuota Minimal Mahasiswa: *</label><br>
                    <input type="number" name="kuota_min" id="kuota_min" min="1" required value="<?= htmlspecialchars((string)$valKuotaMin) ?>">
                </p>

                <p>
                    <label for="kuota_max">Kuota Maksimal Mahasiswa: *</label><br>
                    <input type="number" name="kuota_max" id="kuota_max" min="1" required value="<?= htmlspecialchars((string)$valKuotaMax) ?>">
                </p>

                <p>
                    <label for="status">Status Topik: *</label><br>
                    <select name="status" id="status" required>
                        <option value="1" <?= $valStatus ? 'selected' : '' ?>>Aktif (Dapat dipilih mahasiswa)</option>
                        <option value="0" <?= !$valStatus ? 'selected' : '' ?>>Tidak Aktif (Ditutup/Diarsipkan)</option>
                    </select>
                </p>

                <p>
                    <button type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Topik Dosen' ?></button>
                    <a href="<?= BASE_URL ?>/admin/dosen/topik">Batal</a>
                </p>
            </fieldset>
        </form>
    </main>

    <footer>
        <hr>
        <p><small>&copy; SPIRIT Academic - Sistem Pengelolaan Informasi Tugas Akhir</small></p>
    </footer>

</body>
</html>

