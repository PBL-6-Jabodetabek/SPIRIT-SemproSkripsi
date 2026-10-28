<?php
/**
 * View Daftar Akun Dosen (Index) dengan Pagination
 * PERINGATAN: Murni HTML dan PHP tanpa CSS / style sedikitpun sesuai instruksi.
 */

$buildPageUrl = function(int $targetPage) use ($search, $perPage): string {
    $params = ['page' => $targetPage];
    if (!empty($search)) {
        $params['q'] = $search;
    }
    if ($perPage !== 10) {
        $params['per_page'] = $perPage;
    }
    return BASE_URL . '/admin/dosen?' . http_build_query($params);
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Manajemen Akun Dosen</title>
</head>
<body>

    <h1>Manajemen Akun Dosen</h1>

    <p>
        Login sebagai: <strong><?= htmlspecialchars($currentUser['email'] ?? 'Admin') ?></strong> (Admin) | 
        <a href="<?= BASE_URL ?>/dashboard">Ke Dashboard</a> | 
        <a href="<?= BASE_URL ?>/logout">Logout</a>
    </p>

    <hr>

    <p>
        <a href="<?= BASE_URL ?>/admin/dosen/create">[+] Tambah Akun Dosen Baru</a>
    </p>

    <?php if (!empty($success)): ?>
        <p><strong>Sukses:</strong> <?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <p><strong>Error:</strong> <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <form action="<?= BASE_URL ?>/admin/dosen" method="GET">
        <?php if ($perPage !== 10): ?>
            <input type="hidden" name="per_page" value="<?= (int)$perPage ?>">
        <?php endif; ?>
        <label for="q">Pencarian:</label>
        <input type="text" id="q" name="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Cari nama, NIP, NIDN, email...">
        <button type="submit">Cari</button>
        <?php if (!empty($search)): ?>
            <a href="<?= BASE_URL ?>/admin/dosen">Reset</a>
        <?php endif; ?>
    </form>

    <br>

    <?php if (empty($dosenList)): ?>
        <p>Tidak ada data akun dosen yang ditemukan.</p>
    <?php else: ?>
        <table border="1" cellpadding="6" cellspacing="0">
            <thead>
                <tr>
                    <th>No</th>
                    <th>NIP</th>
                    <th>NIDN</th>
                    <th>Nama Lengkap</th>
                    <th>Program Studi</th>
                    <th>Email</th>
                    <th>Status Akun</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = ($page - 1) * $perPage + 1; foreach ($dosenList as $dosen): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($dosen['nip']) ?></td>
                        <td><?= htmlspecialchars($dosen['nidn']) ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/admin/dosen/<?= $dosen['id'] ?>">
                                <?= htmlspecialchars(DosenModel::formatNamaGelar($dosen)) ?>
                            </a>
                        </td>
                        <td><?= htmlspecialchars(($dosen['jenjang'] ? $dosen['jenjang'] . ' ' : '') . ($dosen['nama_prodi'] ?? '-')) ?></td>
                        <td><?= htmlspecialchars($dosen['email']) ?></td>
                        <td><?= !empty($dosen['is_active']) ? 'Aktif' : 'Nonaktif' ?></td>
                        <td>
                            <a href="<?= BASE_URL ?>/admin/dosen/<?= $dosen['id'] ?>/edit">Edit</a>
                            |
                            <form action="<?= BASE_URL ?>/admin/dosen/<?= $dosen['id'] ?>/delete" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin menghapus akun dosen ini?');">
                                <button type="submit">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <p>
            Menampilkan <?= count($dosenList) ?> dari total <?= $totalData ?> data dosen (Halaman <?= $page ?> dari <?= $totalPages ?>).
        </p>

        <?php if ($totalPages > 1): ?>
            <p>
                Navigasi Halaman:
                <?php if ($page > 1): ?>
                    <a href="<?= $buildPageUrl(1) ?>">&laquo; Pertama</a> | 
                    <a href="<?= $buildPageUrl($page - 1) ?>">&lsaquo; Sebelumnya</a> | 
                <?php endif; ?>

                <?php
                $startPage = max(1, $page - 2);
                $endPage = min($totalPages, $page + 2);

                if ($startPage > 1) {
                    echo '<a href="' . $buildPageUrl(1) . '">1</a> ';
                    if ($startPage > 2) {
                        echo '... ';
                    }
                }

                for ($p = $startPage; $p <= $endPage; $p++) {
                    if ($p === $page) {
                        echo '<strong>[' . $p . ']</strong> ';
                    } else {
                        echo '<a href="' . $buildPageUrl($p) . '">' . $p . '</a> ';
                    }
                }

                if ($endPage < $totalPages) {
                    if ($endPage < $totalPages - 1) {
                        echo '... ';
                    }
                    echo '<a href="' . $buildPageUrl($totalPages) . '">' . $totalPages . '</a> ';
                }
                ?>

                <?php if ($page < $totalPages): ?>
                    | <a href="<?= $buildPageUrl($page + 1) ?>">Berikutnya &rsaquo;</a>
                    | <a href="<?= $buildPageUrl($totalPages) ?>">Terakhir &raquo;</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>

        <form action="<?= BASE_URL ?>/admin/dosen" method="GET">
            <?php if (!empty($search)): ?>
                <input type="hidden" name="q" value="<?= htmlspecialchars($search) ?>">
            <?php endif; ?>
            <label for="per_page">Tampilkan per halaman:</label>
            <select id="per_page" name="per_page" onchange="this.form.submit()">
                <option value="5" <?= $perPage === 5 ? 'selected' : '' ?>>5</option>
                <option value="10" <?= $perPage === 10 ? 'selected' : '' ?>>10</option>
                <option value="25" <?= $perPage === 25 ? 'selected' : '' ?>>25</option>
                <option value="50" <?= $perPage === 50 ? 'selected' : '' ?>>50</option>
            </select>
            <noscript><button type="submit">Terapkan</button></noscript>
        </form>

    <?php endif; ?>

    <hr>
    <p>
        <small>SPIRIT - Sistem Pengelolaan Skripsi &amp; Seminar Proposal</small>
    </p>

</body>
</html>
