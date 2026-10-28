<?php
/**
 * View Form Akun Dosen (Create & Edit)
 * PERINGATAN: Murni HTML dan PHP tanpa CSS / style sedikitpun sesuai instruksi.
 */

$isEdit = !empty($isEdit);
$valEmail = $old['email'] ?? ($isEdit ? ($dosen['email'] ?? '') : '');
$valNip = $old['nip'] ?? ($isEdit ? ($dosen['nip'] ?? '') : '');
$valNidn = $old['nidn'] ?? ($isEdit ? ($dosen['nidn'] ?? '') : '');
$valNama = $old['nama_lengkap'] ?? ($isEdit ? ($dosen['nama_lengkap'] ?? '') : '');
$valGelarDepan = $old['gelar_depan'] ?? ($isEdit ? ($dosen['gelar_depan'] ?? '') : '');
$valGelarBelakang = $old['gelar_belakang'] ?? ($isEdit ? ($dosen['gelar_belakang'] ?? '') : '');
$valProdiId = $old['prodi_id'] ?? ($isEdit ? ($dosen['prodi_id'] ?? '') : '');

if (isset($old['is_active'])) {
    $isActive = ((string)$old['is_active'] === '1' || $old['is_active'] === 1);
} elseif ($isEdit) {
    $isActive = !empty($dosen['is_active']);
} else {
    $isActive = true;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $isEdit ? 'Edit Akun Dosen' : 'Tambah Akun Dosen' ?></title>
</head>
<body>

    <h1><?= $isEdit ? 'Edit Akun Dosen' : 'Tambah Akun Dosen Baru' ?></h1>

    <p>
        <a href="<?= BASE_URL ?>/admin/dosen">&laquo; Kembali ke Daftar Dosen</a> | 
        <a href="<?= BASE_URL ?>/dashboard">Ke Dashboard</a>
    </p>

    <hr>

    <?php if (!empty($errors)): ?>
        <p><strong>Terjadi Kesalahan:</strong></p>
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
        <hr>
    <?php endif; ?>

    <form action="<?= $isEdit ? BASE_URL . '/admin/dosen/' . $dosen['id'] . '/update' : BASE_URL . '/admin/dosen/store' ?>" method="POST">

        <fieldset>
            <legend>Informasi Akun (Login)</legend>

            <p>
                <label for="email">Alamat Email:</label><br>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($valEmail) ?>" required>
            </p>

            <p>
                <?php if ($isEdit): ?>
                    <label for="password">Password Baru:</label><br>
                    <input type="password" id="password" name="password" minlength="6"><br>
                    <small>Kosongkan bila tidak ingin mengubah password akun dosen ini.</small>
                <?php else: ?>
                    <label for="password">Password:</label><br>
                    <input type="password" id="password" name="password" required minlength="6"><br>
                    <small>Minimal 6 karakter.</small>
                <?php endif; ?>
            </p>

            <p>
                <label for="is_active">Status Akun:</label><br>
                <select id="is_active" name="is_active">
                    <option value="1" <?= $isActive ? 'selected' : '' ?>>Aktif</option>
                    <option value="0" <?= !$isActive ? 'selected' : '' ?>>Nonaktif</option>
                </select>
            </p>

        </fieldset>

        <br>

        <fieldset>
            <legend>Biodata Dosen</legend>

            <p>
                <label for="nip">NIP (Nomor Induk Pegawai):</label><br>
                <input type="text" id="nip" name="nip" value="<?= htmlspecialchars($valNip) ?>" required maxlength="20">
            </p>

            <p>
                <label for="nidn">NIDN (Nomor Induk Dosen Nasional):</label><br>
                <input type="text" id="nidn" name="nidn" value="<?= htmlspecialchars($valNidn) ?>" required maxlength="20">
            </p>

            <p>
                <label for="nama_lengkap">Nama Lengkap (tanpa gelar):</label><br>
                <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= htmlspecialchars($valNama) ?>" required maxlength="150">
            </p>

            <p>
                <label for="gelar_depan">Gelar Depan (opsional):</label><br>
                <input type="text" id="gelar_depan" name="gelar_depan" value="<?= htmlspecialchars($valGelarDepan) ?>" placeholder="contoh: Dr., Prof." maxlength="50">
            </p>

            <p>
                <label for="gelar_belakang">Gelar Belakang (opsional):</label><br>
                <input type="text" id="gelar_belakang" name="gelar_belakang" value="<?= htmlspecialchars($valGelarBelakang) ?>" placeholder="contoh: M.Kom., Ph.D." maxlength="50">
            </p>

            <p>
                <label for="prodi_id">Program Studi:</label><br>
                <select id="prodi_id" name="prodi_id" required>
                    <option value="">-- Pilih Program Studi --</option>
                    <?php foreach ($prodiList as $p): ?>
                        <option value="<?= htmlspecialchars($p['id']) ?>" <?= $valProdiId === $p['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(($p['jenjang'] ? $p['jenjang'] . ' - ' : '') . $p['nama_prodi']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

        </fieldset>

        <br>

        <p>
            <button type="submit"><?= $isEdit ? 'Perbarui Akun Dosen' : 'Simpan Akun Dosen' ?></button>
            <a href="<?= BASE_URL ?>/admin/dosen">Batal</a>
        </p>

    </form>

    <hr>
    <p>
        <small>SPIRIT - Sistem Pengelolaan Skripsi &amp; Seminar Proposal</small>
    </p>

</body>
</html>

