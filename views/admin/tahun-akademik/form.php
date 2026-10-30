<?php
$isEdit = !empty($isEdit);
$pageTitle = $isEdit ? 'Edit Tahun Akademik' : 'Tambah Tahun Akademik';

$valTahun    = $old['tahun'] ?? ($isEdit ? ($tahunAkademik['tahun'] ?? '') : date('Y'));
$valSemester = $old['semester'] ?? ($isEdit ? ($tahunAkademik['semester'] ?? 'Ganjil') : 'Ganjil');

if (isset($old['is_active'])) {
    $valIsActive = ((string)$old['is_active'] === '1' || $old['is_active'] === 1);
} elseif ($isEdit) {
    $valIsActive = !empty($tahunAkademik['is_active']);
} else {
    $valIsActive = false;
}

$actionUrl = $isEdit
    ? BASE_URL . '/admin/tahun-akademik/update/' . urlencode($id)
    : BASE_URL . '/admin/tahun-akademik/store';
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
            <p><a href="<?= BASE_URL ?>/admin/tahun-akademik">&larr; Kembali ke Daftar Tahun Akademik</a></p>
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
                <legend>Informasi Tahun Akademik</legend>

                <p>
                    <label for="tahun">Tahun Mulai (Format 4 Digit): *</label><br>
                    <input type="number" name="tahun" id="tahun" min="2000" max="2100" required value="<?= htmlspecialchars((string)$valTahun) ?>">
                    <br>
                    <small>Contoh: jika diisi 2025, maka periode tahun akademik adalah 2025/2026.</small>
                </p>

                <p>
                    <label for="semester">Semester: *</label><br>
                    <select name="semester" id="semester" required>
                        <option value="Ganjil" <?= $valSemester === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                        <option value="Genap" <?= $valSemester === 'Genap' ? 'selected' : '' ?>>Genap</option>
                    </select>
                </p>

                <p>
                    <label for="is_active">Status Keaktifan: *</label><br>
                    <select name="is_active" id="is_active" required>
                        <option value="1" <?= $valIsActive ? 'selected' : '' ?>>Aktif (Periode Semester Berjalan)</option>
                        <option value="0" <?= !$valIsActive ? 'selected' : '' ?>>Tidak Aktif</option>
                    </select>
                    <br>
                    <small>Catatan: Menjadikan tahun akademik ini aktif akan otomatis menonaktifkan tahun akademik lain.</small>
                </p>

                <p>
                    <button type="submit"><?= $isEdit ? 'Simpan Perubahan' : 'Tambah Tahun Akademik' ?></button>
                    <a href="<?= BASE_URL ?>/admin/tahun-akademik">Batal</a>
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

