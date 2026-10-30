<?php
$nextTahun  = (int)$ta['tahun'] + 1;
$labelTahun = $ta['tahun'] . '/' . $nextTahun;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Tahun Akademik - SPIRIT Academic</title>
</head>
<body>

    <header>
        <h1>Detail Tahun Akademik</h1>
        <nav>
            <p><a href="<?= BASE_URL ?>/admin/tahun-akademik">&larr; Kembali ke Daftar Tahun Akademik</a></p>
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
            <h2>Periode: <?= htmlspecialchars($labelTahun) ?> - Semester <?= htmlspecialchars($ta['semester']) ?></h2>

            <table border="1">
                <tr>
                    <th align="left">ID</th>
                    <td><code><?= htmlspecialchars($ta['id']) ?></code></td>
                </tr>
                <tr>
                    <th align="left">Periode Akademik</th>
                    <td><strong><?= htmlspecialchars($labelTahun) ?></strong></td>
                </tr>
                <tr>
                    <th align="left">Tahun Mulai</th>
                    <td><?= htmlspecialchars((string)$ta['tahun']) ?></td>
                </tr>
                <tr>
                    <th align="left">Semester</th>
                    <td><?= htmlspecialchars($ta['semester']) ?></td>
                </tr>
                <tr>
                    <th align="left">Status</th>
                    <td>
                        <?= !empty($ta['is_active']) ? '<strong>AKTIF</strong> (Semester Berjalan)' : 'Tidak Aktif' ?>
                    </td>
                </tr>
                <tr>
                    <th align="left">Keterkaitan Data</th>
                    <td>
                        <?= !empty($isReferenced) ? 'Sedang digunakan oleh data sistem (topik dosen/tugas akhir/jadwal/bimbingan)' : 'Belum digunakan data lain' ?>
                    </td>
                </tr>
                <tr>
                    <th align="left">Tanggal Dibuat</th>
                    <td><?= htmlspecialchars($ta['created_at']) ?></td>
                </tr>
                <tr>
                    <th align="left">Terakhir Diperbarui</th>
                    <td><?= htmlspecialchars($ta['updated_at'] ?? '-') ?></td>
                </tr>
            </table>

            <hr>

            <p>
                <a href="<?= BASE_URL ?>/admin/tahun-akademik/edit/<?= urlencode($ta['id']) ?>">Edit Tahun Akademik Ini</a>
            </p>

            <form method="POST" action="<?= BASE_URL ?>/admin/tahun-akademik/delete/<?= urlencode($ta['id']) ?>">
                <button type="submit">Hapus Tahun Akademik Ini</button>
            </form>
        </article>
    </main>

    <footer>
        <hr>
        <p><small>&copy; SPIRIT Academic - Sistem Pengelolaan Informasi Tugas Akhir</small></p>
    </footer>

</body>
</html>

