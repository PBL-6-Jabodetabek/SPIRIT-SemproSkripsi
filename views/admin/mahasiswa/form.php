<?php
/**
 * View Form Akun Mahasiswa (Create & Edit)
 * PERINGATAN: Murni HTML dan PHP tanpa CSS / style sedikitpun sesuai instruksi.
 */

$isEdit = !empty($isEdit);
$valEmail      = $old['email'] ?? ($isEdit ? ($mahasiswa['email'] ?? '') : '');
$valNim        = $old['nim'] ?? ($isEdit ? ($mahasiswa['nim'] ?? '') : '');
$valNama       = $old['nama_lengkap'] ?? ($isEdit ? ($mahasiswa['nama_lengkap'] ?? '') : '');
$valProdiId    = $old['prodi_id'] ?? ($isEdit ? ($mahasiswa['prodi_id'] ?? '') : '');
$valKelas      = $old['kelas'] ?? ($isEdit ? ($mahasiswa['kelas'] ?? '') : '');
$valAngkatan   = $old['angkatan'] ?? ($isEdit ? ($mahasiswa['angkatan'] ?? '') : '');
$valNamaOrtu   = $old['nama_ortu'] ?? ($isEdit ? ($mahasiswa['nama_ortu'] ?? '') : '');
$valNoTelpOrtu = $old['no_telp_ortu'] ?? ($isEdit ? ($mahasiswa['no_telp_ortu'] ?? '') : '');

if (isset($old['is_active'])) {
    $isActive = ((string)$old['is_active'] === '1' || $old['is_active'] === 1);
} elseif ($isEdit) {
    $isActive = !empty($mahasiswa['is_active']);
} else {
    $isActive = true;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $isEdit ? 'Edit Akun Mahasiswa' : 'Tambah Akun Mahasiswa' ?></title>
</head>
<body>

    <h1><?= $isEdit ? 'Edit Akun Mahasiswa' : 'Tambah Akun Mahasiswa Baru' ?></h1>

    <p>
        <a href="<?= BASE_URL ?>/admin/mahasiswa">&laquo; Kembali ke Daftar Mahasiswa</a> | 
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

    <form action="<?= $isEdit ? BASE_URL . '/admin/mahasiswa/' . $mahasiswa['id'] . '/update' : BASE_URL . '/admin/mahasiswa/store' ?>" method="POST">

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
                    <small>Kosongkan bila tidak ingin mengubah password akun mahasiswa ini.</small>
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
            <legend>Biodata Pokok Mahasiswa</legend>

            <p>
                <label for="nim">NIM (Nomor Induk Mahasiswa):</label><br>
                <input type="text" id="nim" name="nim" value="<?= htmlspecialchars($valNim) ?>" required maxlength="20">
            </p>

            <p>
                <label for="nama_lengkap">Nama Lengkap Mahasiswa:</label><br>
                <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= htmlspecialchars($valNama) ?>" required maxlength="150">
            </p>

            <p>
                <label for="prodi_id">Program Studi:</label><br>
                <select id="prodi_id" name="prodi_id" required>
                    <option value="">-- Pilih Program Studi --</option>
                    <?php foreach ($prodiList as $prodi): ?>
                        <option value="<?= htmlspecialchars($prodi['id']) ?>" <?= $valProdiId === $prodi['id'] ? 'selected' : '' ?>>
                            <?= htmlspecialchars(($prodi['jenjang'] ? $prodi['jenjang'] . ' - ' : '') . $prodi['nama_prodi'] . ' (' . $prodi['kode_prodi'] . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </p>

            <p>
                <label for="kelas">Kelas:</label><br>
                <input type="text" id="kelas" name="kelas" value="<?= htmlspecialchars($valKelas) ?>" required maxlength="20" placeholder="Contoh: TI-4A">
            </p>

            <p>
                <label for="angkatan">Angkatan:</label><br>
                <input type="text" id="angkatan" name="angkatan" value="<?= htmlspecialchars($valAngkatan) ?>" required maxlength="20" placeholder="Contoh: 2022">
            </p>

        </fieldset>

        <br>

        <fieldset>
            <legend>Data Orang Tua / Kontak Darurat</legend>

            <p>
                <label for="nama_ortu">Nama Orang Tua / Wali:</label><br>
                <input type="text" id="nama_ortu" name="nama_ortu" value="<?= htmlspecialchars($valNamaOrtu) ?>" required maxlength="150">
            </p>

            <p>
                <label for="no_telp_ortu">Nomor Telepon Orang Tua / Wali:</label><br>
                <input type="text" id="no_telp_ortu" name="no_telp_ortu" value="<?= htmlspecialchars($valNoTelpOrtu) ?>" required maxlength="20" placeholder="Contoh: 081234567890">
            </p>

        </fieldset>

        <br>

        <p>
            <button type="submit"><?= $isEdit ? 'Perbarui Data Mahasiswa' : 'Simpan Mahasiswa Baru' ?></button>
            <a href="<?= BASE_URL ?>/admin/mahasiswa">Batal</a>
        </p>

    </form>

    <hr>
    <p>
        <small>SPIRIT - Sistem Pengelolaan Skripsi &amp; Seminar Proposal</small>
    </p>

</body>
</html>

