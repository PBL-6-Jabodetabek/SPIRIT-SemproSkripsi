<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Profil Pengguna</title>
</head>
<body>

    <h1>Edit Profil Pengguna</h1>

    <nav>
        <a href="<?= BASE_URL ?>/profile">Kembali ke Profil</a> |
        <a href="<?= BASE_URL ?>/dashboard">Kembali ke Dashboard</a> |
        <a href="<?= BASE_URL ?>/logout">Keluar (Logout)</a>
    </nav>

    <hr>

    <?php if (!empty($success)): ?>
        <p><strong>Sukses:</strong> <?= htmlspecialchars($success) ?></p>
        <hr>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <p><strong>Error:</strong> <?= htmlspecialchars($error) ?></p>
        <hr>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div>
            <strong>Terjadi kesalahan:</strong>
            <ul>
                <?php foreach ($errors as $err): ?>
                    <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <hr>
    <?php endif; ?>

    <form action="<?= BASE_URL ?>/profile/update" method="POST">
        <input type="hidden" name="from_page" value="edit">

        <fieldset>
            <legend>Pengaturan Akun</legend>
            <p>
                <label for="email">Alamat Email:</label><br>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($old['email'] ?? $profile['email'] ?? '') ?>" required>
            </p>
            <p>
                <label for="password">Password Baru (opsional):</label><br>
                <input type="password" id="password" name="password" minlength="6"><br>
                <small>*Kosongkan jika tidak ingin mengganti password</small>
            </p>
            <p>
                <label for="password_confirmation">Konfirmasi Password Baru:</label><br>
                <input type="password" id="password_confirmation" name="password_confirmation" minlength="6">
            </p>
        </fieldset>

        <br>

        <fieldset>
            <legend>Data Identitas Diri (<?= htmlspecialchars(ucfirst((string)($profile['role'] ?? ''))) ?>)</legend>
            <p>
                <label for="nama_lengkap">Nama Lengkap:</label><br>
                <input type="text" id="nama_lengkap" name="nama_lengkap" value="<?= htmlspecialchars($old['nama_lengkap'] ?? $profile['nama_lengkap'] ?? '') ?>" required maxlength="150">
            </p>

            <?php if (($profile['role'] ?? '') === 'dosen'): ?>
                <p>
                    <label for="gelar_depan">Gelar Depan:</label><br>
                    <input type="text" id="gelar_depan" name="gelar_depan" value="<?= htmlspecialchars($old['gelar_depan'] ?? $profile['gelar_depan'] ?? '') ?>" maxlength="50">
                </p>
                <p>
                    <label for="gelar_belakang">Gelar Belakang:</label><br>
                    <input type="text" id="gelar_belakang" name="gelar_belakang" value="<?= htmlspecialchars($old['gelar_belakang'] ?? $profile['gelar_belakang'] ?? '') ?>" maxlength="50">
                </p>
                <p>
                    <label for="nip">NIP:</label><br>
                    <input type="text" id="nip" name="nip" value="<?= htmlspecialchars($old['nip'] ?? $profile['nip'] ?? '') ?>" required maxlength="20">
                </p>
                <p>
                    <label for="nidn">NIDN:</label><br>
                    <input type="text" id="nidn" name="nidn" value="<?= htmlspecialchars($old['nidn'] ?? $profile['nidn'] ?? '') ?>" required maxlength="20">
                </p>
                <p>
                    <label>Program Studi:</label><br>
                    <input type="text" value="<?= htmlspecialchars($profile['nama_prodi'] ?? '-') ?>" disabled><br>
                    <small>*Program studi hanya dapat diubah oleh administrator sistem</small>
                </p>
            <?php elseif (($profile['role'] ?? '') === 'mahasiswa'): ?>
                <p>
                    <label for="nim">NIM:</label><br>
                    <input type="text" id="nim" name="nim" value="<?= htmlspecialchars($old['nim'] ?? $profile['nim'] ?? '') ?>" required maxlength="20">
                </p>
                <p>
                    <label for="kelas">Kelas:</label><br>
                    <input type="text" id="kelas" name="kelas" value="<?= htmlspecialchars($old['kelas'] ?? $profile['kelas'] ?? '') ?>" required maxlength="20">
                </p>
                <p>
                    <label for="angkatan">Angkatan:</label><br>
                    <input type="text" id="angkatan" name="angkatan" value="<?= htmlspecialchars($old['angkatan'] ?? $profile['angkatan'] ?? '') ?>" required maxlength="20">
                </p>
                <p>
                    <label for="nama_ortu">Nama Orang Tua:</label><br>
                    <input type="text" id="nama_ortu" name="nama_ortu" value="<?= htmlspecialchars($old['nama_ortu'] ?? $profile['nama_ortu'] ?? '') ?>" required maxlength="150">
                </p>
                <p>
                    <label for="no_telp_ortu">Nomor Telepon Orang Tua:</label><br>
                    <input type="text" id="no_telp_ortu" name="no_telp_ortu" value="<?= htmlspecialchars($old['no_telp_ortu'] ?? $profile['no_telp_ortu'] ?? '') ?>" required maxlength="20">
                </p>
                <p>
                    <label>Program Studi:</label><br>
                    <input type="text" value="<?= htmlspecialchars($profile['nama_prodi'] ?? '-') ?>" disabled><br>
                    <small>*Program studi hanya dapat diubah oleh administrator sistem</small>
                </p>
            <?php endif; ?>
        </fieldset>

        <br>
        <p>
            <button type="submit">Simpan Perubahan Profil</button>
            <a href="<?= BASE_URL ?>/profile">Batal</a>
        </p>
    </form>

</body>
</html>

