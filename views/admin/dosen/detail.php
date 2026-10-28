<?php
/**
 * View Detail Akun Dosen (Detail)
 * PERINGATAN: Murni HTML dan PHP tanpa CSS / style sedikitpun sesuai instruksi.
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Akun Dosen - <?= htmlspecialchars(DosenModel::formatNamaGelar($dosen)) ?></title>
</head>
<body>

    <h1>Detail Akun Dosen</h1>

    <p>
        <a href="<?= BASE_URL ?>/admin/dosen">&laquo; Kembali ke Daftar Dosen</a> | 
        <a href="<?= BASE_URL ?>/admin/dosen/<?= $dosen['id'] ?>/edit">Edit Akun Ini</a> | 
        <a href="<?= BASE_URL ?>/dashboard">Ke Dashboard</a>
    </p>

    <hr>

    <table border="1" cellpadding="6" cellspacing="0">
        <tr>
            <th>ID Dosen</th>
            <td><?= htmlspecialchars($dosen['id']) ?></td>
        </tr>
        <tr>
            <th>NIP</th>
            <td><?= htmlspecialchars($dosen['nip']) ?></td>
        </tr>
        <tr>
            <th>NIDN</th>
            <td><?= htmlspecialchars($dosen['nidn']) ?></td>
        </tr>
        <tr>
            <th>Nama Lengkap &amp; Gelar</th>
            <td><?= htmlspecialchars(DosenModel::formatNamaGelar($dosen)) ?></td>
        </tr>
        <tr>
            <th>Nama Lengkap Asli</th>
            <td><?= htmlspecialchars($dosen['nama_lengkap']) ?></td>
        </tr>
        <tr>
            <th>Gelar Depan</th>
            <td><?= htmlspecialchars($dosen['gelar_depan'] ?? '-') ?></td>
        </tr>
        <tr>
            <th>Gelar Belakang</th>
            <td><?= htmlspecialchars($dosen['gelar_belakang'] ?? '-') ?></td>
        </tr>
        <tr>
            <th>Program Studi</th>
            <td><?= htmlspecialchars(($dosen['jenjang'] ? $dosen['jenjang'] . ' - ' : '') . ($dosen['nama_prodi'] ?? '-')) ?> (Kode: <?= htmlspecialchars($dosen['kode_prodi'] ?? '-') ?>)</td>
        </tr>
        <tr>
            <th>Email Akun</th>
            <td><?= htmlspecialchars($dosen['email']) ?></td>
        </tr>
        <tr>
            <th>Role</th>
            <td><?= htmlspecialchars(ucfirst($dosen['role'] ?? 'dosen')) ?></td>
        </tr>
        <tr>
            <th>Status Akun</th>
            <td><?= !empty($dosen['is_active']) ? 'Aktif' : 'Nonaktif' ?></td>
        </tr>
        <tr>
            <th>Waktu Dibuat</th>
            <td><?= htmlspecialchars($dosen['created_at']) ?></td>
        </tr>
        <tr>
            <th>Terakhir Diperbarui</th>
            <td><?= htmlspecialchars($dosen['updated_at'] ?? '-') ?></td>
        </tr>
    </table>

    <br>

    <p>
        <a href="<?= BASE_URL ?>/admin/dosen/<?= $dosen['id'] ?>/edit">Edit Akun</a>
        |
        <form action="<?= BASE_URL ?>/admin/dosen/<?= $dosen['id'] ?>/delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun dosen ini?');">
            <button type="submit">Hapus Akun</button>
        </form>
    </p>

    <hr>
    <p>
        <small>SPIRIT - Sistem Pengelolaan Skripsi &amp; Seminar Proposal</small>
    </p>

</body>
</html>

