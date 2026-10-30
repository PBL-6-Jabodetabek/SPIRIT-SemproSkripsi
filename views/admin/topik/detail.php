<?php
$namaDosen = trim(($topik['gelar_depan'] ? $topik['gelar_depan'] . ' ' : '') . $topik['nama_lengkap'] . ($topik['gelar_belakang'] ? ', ' . $topik['gelar_belakang'] : ''));
$taText    = $topik['tahun_akademik'] . '/' . ($topik['tahun_akademik'] + 1) . ' - ' . $topik['semester_akademik'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Topik Dosen - SPIRIT Academic</title>
</head>
<body>

    <header>
        <h1>Detail Topik Dosen</h1>
        <nav>
            <p><a href="<?= BASE_URL ?>/admin/dosen/topik">&larr; Kembali ke Daftar Topik Dosen</a></p>
        </nav>
    </header>

    <main>
        <?php if (!empty($success)): ?>
            <p><strong>Sukses:</strong> <?= htmlspecialchars($success) ?></p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p><strong>Error:</strong> <?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <article>
            <h2><?= htmlspecialchars($topik['judul']) ?></h2>

            <table border="1">
                <tr>
                    <th align="left">ID Topik</th>
                    <td><code><?= htmlspecialchars($topik['id']) ?></code></td>
                </tr>
                <tr>
                    <th align="left">Dosen Pembimbing</th>
                    <td>
                        <strong><?= htmlspecialchars($namaDosen) ?></strong><br>
                        NIP: <?= htmlspecialchars($topik['nip']) ?><br>
                        NIDN: <?= htmlspecialchars($topik['nidn']) ?><br>
                        Program Studi: <?= htmlspecialchars($topik['nama_prodi'] ?? '-') ?>
                    </td>
                </tr>
                <tr>
                    <th align="left">Tahun Akademik</th>
                    <td><?= htmlspecialchars($taText) ?></td>
                </tr>
                <tr>
                    <th align="left">Kuota Mahasiswa</th>
                    <td>Minimal <?= (int)$topik['kuota_min'] ?> orang / Maksimal <?= (int)$topik['kuota_max'] ?> orang</td>
                </tr>
                <tr>
                    <th align="left">Status</th>
                    <td><?= !empty($topik['status']) ? 'Aktif' : 'Tidak Aktif' ?></td>
                </tr>
                <tr>
                    <th align="left">Tanggal Dibuat</th>
                    <td><?= htmlspecialchars($topik['created_at']) ?></td>
                </tr>
                <tr>
                    <th align="left">Terakhir Diperbarui</th>
                    <td><?= htmlspecialchars($topik['updated_at'] ?? '-') ?></td>
                </tr>
            </table>

            <h3>Uraian / Deskripsi:</h3>
            <p><?= nl2br(htmlspecialchars($topik['uraian'])) ?></p>

            <hr>

            <p>
                <a href="<?= BASE_URL ?>/admin/dosen/topik/edit/<?= urlencode($topik['id']) ?>">Edit Topik Ini</a>
            </p>

            <form method="POST" action="<?= BASE_URL ?>/admin/dosen/topik/delete/<?= urlencode($topik['id']) ?>">
                <button type="submit">Hapus Topik Ini</button>
            </form>
        </article>
    </main>

    <footer>
        <hr>
        <p><small>&copy; SPIRIT Academic - Sistem Pengelolaan Informasi Tugas Akhir</small></p>
    </footer>

</body>
</html>

