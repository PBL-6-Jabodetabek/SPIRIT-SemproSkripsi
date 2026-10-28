<?php
/**
 * View Detail Program Studi
 * Murni HTML dan PHP tanpa CSS / style sedikitpun sesuai instruksi pengguna.
 */
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Program Studi - <?= htmlspecialchars($prodi['nama_prodi']) ?></title>
</head>
<body>

    <h1>Detail Program Studi</h1>

    <p>
        <a href="<?= BASE_URL ?>/admin/prodi">&laquo; Kembali ke Daftar Program Studi</a> | 
        <a href="<?= BASE_URL ?>/admin/prodi/<?= $prodi['id'] ?>/edit">Edit Program Studi Ini</a> | 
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
            <th>ID Program Studi</th>
            <td><?= htmlspecialchars($prodi['id']) ?></td>
        </tr>
        <tr>
            <th>Kode Program Studi</th>
            <td><strong><?= htmlspecialchars($prodi['kode_prodi']) ?></strong></td>
        </tr>
        <tr>
            <th>Nama Program Studi</th>
            <td><?= htmlspecialchars($prodi['nama_prodi']) ?></td>
        </tr>
        <tr>
            <th>Jenjang</th>
            <td><?= htmlspecialchars($prodi['jenjang']) ?></td>
        </tr>
        <tr>
            <th>Total Mahasiswa Terdaftar</th>
            <td><?= (int)($prodi['total_mahasiswa'] ?? 0) ?> orang</td>
        </tr>
        <tr>
            <th>Total Dosen Terdaftar</th>
            <td><?= (int)($prodi['total_dosen'] ?? 0) ?> orang</td>
        </tr>
        <tr>
            <th>Waktu Dibuat</th>
            <td><?= htmlspecialchars($prodi['created_at'] ? date('d F Y, H:i:s', strtotime($prodi['created_at'])) : '-') ?></td>
        </tr>
        <tr>
            <th>Terakhir Diperbarui</th>
            <td><?= htmlspecialchars($prodi['updated_at'] ? date('d F Y, H:i:s', strtotime($prodi['updated_at'])) : 'Belum pernah diperbarui') ?></td>
        </tr>
    </table>

    <br>

    <p>
        <a href="<?= BASE_URL ?>/admin/prodi/<?= $prodi['id'] ?>/edit">Edit Program Studi</a>
    </p>

    <form action="<?= BASE_URL ?>/admin/prodi/<?= $prodi['id'] ?>/delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus program studi ini?');">
        <button type="submit">Hapus Program Studi Ini</button>
    </form>

    <hr>
    <p>
        <small>SPIRIT - Sistem Pengelolaan Skripsi &amp; Seminar Proposal</small>
    </p>

</body>
</html>

