<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Pengguna</title>
</head>
<body>

    <h1>Profil Pengguna</h1>

    <nav>
        <a href="<?= BASE_URL ?>/dashboard">Kembali ke Dashboard</a> |
        <a href="<?= BASE_URL ?>/profile/edit">Edit Profil</a> |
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

    <form>
        <fieldset>
            <legend>Informasi Akun</legend>
            <p>
                <label for="user_id">ID Pengguna:</label><br>
                <input type="text" id="user_id" value="<?= htmlspecialchars($profile['user_id'] ?? '-') ?>" disabled>
            </p>
            <p>
                <label for="email">Alamat Email:</label><br>
                <input type="email" id="email" value="<?= htmlspecialchars($profile['email'] ?? '-') ?>" disabled>
            </p>
            <p>
                <label for="role">Peran / Role:</label><br>
                <input type="text" id="role" value="<?= htmlspecialchars(strtoupper((string)($profile['role'] ?? '-'))) ?>" disabled>
            </p>
            <p>
                <label for="status">Status Akun:</label><br>
                <input type="text" id="status" value="<?= !empty($profile['is_active']) ? 'Aktif' : 'Nonaktif' ?>" disabled>
            </p>
            <p>
                <label for="created_at">Terdaftar Pada:</label><br>
                <input type="text" id="created_at" value="<?= htmlspecialchars($profile['created_at'] ?? '-') ?>" disabled>
            </p>
        </fieldset>

        <br>

        <fieldset>
            <legend>Data Identitas Diri (<?= htmlspecialchars(ucfirst((string)($profile['role'] ?? ''))) ?>)</legend>
            <p>
                <label for="nama_lengkap">Nama Lengkap:</label><br>
                <input type="text" id="nama_lengkap" value="<?= htmlspecialchars($profile['nama_lengkap'] ?? '-') ?>" disabled>
            </p>

            <?php if (($profile['role'] ?? '') === 'dosen'): ?>
                <p>
                    <label for="gelar_depan">Gelar Depan:</label><br>
                    <input type="text" id="gelar_depan" value="<?= htmlspecialchars($profile['gelar_depan'] ?? '-') ?>" disabled>
                </p>
                <p>
                    <label for="gelar_belakang">Gelar Belakang:</label><br>
                    <input type="text" id="gelar_belakang" value="<?= htmlspecialchars($profile['gelar_belakang'] ?? '-') ?>" disabled>
                </p>
                <p>
                    <label for="nip">NIP:</label><br>
                    <input type="text" id="nip" value="<?= htmlspecialchars($profile['nip'] ?? '-') ?>" disabled>
                </p>
                <p>
                    <label for="nidn">NIDN:</label><br>
                    <input type="text" id="nidn" value="<?= htmlspecialchars($profile['nidn'] ?? '-') ?>" disabled>
                </p>
                <p>
                    <label for="prodi">Program Studi:</label><br>
                    <input type="text" id="prodi" value="<?= htmlspecialchars($profile['nama_prodi'] ?? '-') ?>" disabled>
                </p>
            <?php elseif (($profile['role'] ?? '') === 'mahasiswa'): ?>
                <p>
                    <label for="nim">NIM:</label><br>
                    <input type="text" id="nim" value="<?= htmlspecialchars($profile['nim'] ?? '-') ?>" disabled>
                </p>
                <p>
                    <label for="kelas">Kelas:</label><br>
                    <input type="text" id="kelas" value="<?= htmlspecialchars($profile['kelas'] ?? '-') ?>" disabled>
                </p>
                <p>
                    <label for="angkatan">Angkatan:</label><br>
                    <input type="text" id="angkatan" value="<?= htmlspecialchars($profile['angkatan'] ?? '-') ?>" disabled>
                </p>
                <p>
                    <label for="nama_ortu">Nama Orang Tua:</label><br>
                    <input type="text" id="nama_ortu" value="<?= htmlspecialchars($profile['nama_ortu'] ?? '-') ?>" disabled>
                </p>
                <p>
                    <label for="no_telp_ortu">Nomor Telepon Orang Tua:</label><br>
                    <input type="text" id="no_telp_ortu" value="<?= htmlspecialchars($profile['no_telp_ortu'] ?? '-') ?>" disabled>
                </p>
                <p>
                    <label for="prodi">Program Studi:</label><br>
                    <input type="text" id="prodi" value="<?= htmlspecialchars($profile['nama_prodi'] ?? '-') ?>" disabled>
                </p>
            <?php endif; ?>
        </fieldset>

        <br>
        <p>
            <a href="<?= BASE_URL ?>/profile/edit">Edit Profil</a>
        </p>
    </form>

</body>
</html>
