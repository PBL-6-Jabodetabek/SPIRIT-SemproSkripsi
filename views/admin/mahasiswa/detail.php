<?php
/**
 * View Detail Akun Mahasiswa (Detail)
 * PERINGATAN: Murni HTML dan PHP tanpa CSS / style sedikitpun sesuai instruksi.
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Akun Mahasiswa - <?= htmlspecialchars($mahasiswa['nama_lengkap']) ?></title>
</head>
<body>

    <h1>Detail Akun Mahasiswa</h1>

    <p>
        <a href="<?= BASE_URL ?>/admin/mahasiswa">&laquo; Kembali ke Daftar Mahasiswa</a> | 
        <a href="<?= BASE_URL ?>/admin/mahasiswa/<?= $mahasiswa['id'] ?>/edit">Edit Akun Ini</a> | 
        <a href="<?= BASE_URL ?>/dashboard">Ke Dashboard</a>
    </p>

    <hr>

    <?php if (!empty($success)): ?>
        <p><strong>Sukses:</strong> <?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <p><strong>Error:</strong> <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <table border="1" cellpadding="6" cellspacing="0">
        <tr>
            <th>ID Mahasiswa</th>
            <td><?= htmlspecialchars($mahasiswa['id']) ?></td>
        </tr>
        <tr>
            <th>NIM</th>
            <td><?= htmlspecialchars($mahasiswa['nim']) ?></td>
        </tr>
        <tr>
            <th>Nama Lengkap</th>
            <td><?= htmlspecialchars($mahasiswa['nama_lengkap']) ?></td>
        </tr>
        <tr>
            <th>Program Studi</th>
            <td><?= htmlspecialchars(($mahasiswa['jenjang'] ? $mahasiswa['jenjang'] . ' - ' : '') . ($mahasiswa['nama_prodi'] ?? '-')) ?> (Kode: <?= htmlspecialchars($mahasiswa['kode_prodi'] ?? '-') ?>)</td>
        </tr>
        <tr>
            <th>Kelas</th>
            <td><?= htmlspecialchars($mahasiswa['kelas']) ?></td>
        </tr>
        <tr>
            <th>Angkatan</th>
            <td><?= htmlspecialchars($mahasiswa['angkatan']) ?></td>
        </tr>
        <tr>
            <th>Nama Orang Tua / Wali</th>
            <td><?= htmlspecialchars($mahasiswa['nama_ortu']) ?></td>
        </tr>
        <tr>
            <th>No. Telepon Orang Tua / Wali</th>
            <td><?= htmlspecialchars($mahasiswa['no_telp_ortu']) ?></td>
        </tr>
        <tr>
            <th>Email Akun</th>
            <td><?= htmlspecialchars($mahasiswa['email']) ?></td>
        </tr>
        <tr>
            <th>Role</th>
            <td><?= htmlspecialchars(ucfirst($mahasiswa['role'] ?? 'mahasiswa')) ?></td>
        </tr>
        <tr>
            <th>Status Akun</th>
            <td><?= !empty($mahasiswa['is_active']) ? 'Aktif' : 'Nonaktif' ?></td>
        </tr>
        <tr>
            <th>Waktu Dibuat</th>
            <td><?= htmlspecialchars($mahasiswa['created_at']) ?></td>
        </tr>
        <tr>
            <th>Terakhir Diperbarui</th>
            <td><?= htmlspecialchars($mahasiswa['updated_at'] ?? '-') ?></td>
        </tr>
    </table>

    <br>

    <p>
        <a href="<?= BASE_URL ?>/admin/mahasiswa/<?= $mahasiswa['id'] ?>/edit">Edit Akun</a>
        |
        <form action="<?= BASE_URL ?>/admin/mahasiswa/<?= $mahasiswa['id'] ?>/delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun mahasiswa ini?');">
            <button type="submit">Hapus Akun</button>
        </form>
    </p>

    <hr>
    <p>
        <small>SPIRIT - Sistem Pengelolaan Skripsi &amp; Seminar Proposal</small>
    </p>

</body>
</html>

