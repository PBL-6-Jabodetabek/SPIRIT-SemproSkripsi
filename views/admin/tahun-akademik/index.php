<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Tahun Akademik - SPIRIT Academic</title>
</head>
<body>

    <header>
        <h1>Manajemen Tahun Akademik</h1>
        <nav>
            <ul>
                <li><a href="<?= BASE_URL ?>/dashboard">Dashboard</a></li>
                <li><a href="<?= BASE_URL ?>/admin/dosen">Manajemen Akun Dosen</a></li>
                <li><a href="<?= BASE_URL ?>/admin/dosen/topik">Manajemen Topik Dosen</a></li>
                <li><a href="<?= BASE_URL ?>/admin/tahun-akademik">Manajemen Tahun Akademik</a></li>
                <li><a href="<?= BASE_URL ?>/admin/mahasiswa">Manajemen Mahasiswa</a></li>
                <li><a href="<?= BASE_URL ?>/admin/prodi">Program Studi</a></li>
            </ul>
        </nav>
    </header>

    <main>
        <?php if (!empty($success)): ?>
            <p><strong>Sukses:</strong> <?= htmlspecialchars($success) ?></p>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <p><strong>Error:</strong> <?= htmlspecialchars($error) ?></p>
        <?php endif; ?>

        <section>
            <h2>Daftar Tahun Akademik</h2>
            <p>
                <a href="<?= BASE_URL ?>/admin/tahun-akademik/create">+ Tambah Tahun Akademik Baru</a>
            </p>

            <fieldset>
                <legend>Pencarian</legend>
                <form method="GET" action="<?= BASE_URL ?>/admin/tahun-akademik">
                    <p>
                        <label for="q">Kata Kunci:</label>
                        <input type="text" name="q" id="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Cari tahun atau semester...">
                        <button type="submit">Cari</button>
                        <a href="<?= BASE_URL ?>/admin/tahun-akademik">Reset</a>
                    </p>
                </form>
            </fieldset>

            <br>

            <table border="1">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Tahun Akademik</th>
                        <th>Semester</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($tahunAkademikList)): ?>
                        <tr>
                            <td colspan="5">Tidak ada data tahun akademik yang ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php
                            $startNo = (($page - 1) * $perPage) + 1;
                            foreach ($tahunAkademikList as $index => $ta):
                                $nextTahun = (int)$ta['tahun'] + 1;
                                $labelTahun = $ta['tahun'] . '/' . $nextTahun;
                        ?>
                            <tr>
                                <td><?= $startNo + $index ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($labelTahun) ?></strong>
                                    (Tahun Mulai: <?= htmlspecialchars((string)$ta['tahun']) ?>)
                                </td>
                                <td><?= htmlspecialchars($ta['semester']) ?></td>
                                <td>
                                    <?= !empty($ta['is_active']) ? '<strong>AKTIF</strong>' : 'Tidak Aktif' ?>
                                </td>
                                <td>
                                    <a href="<?= BASE_URL ?>/admin/tahun-akademik/detail/<?= urlencode($ta['id']) ?>">Detail</a> |
                                    <a href="<?= BASE_URL ?>/admin/tahun-akademik/edit/<?= urlencode($ta['id']) ?>">Edit</a> |
                                    <form method="POST" action="<?= BASE_URL ?>/admin/tahun-akademik/delete/<?= urlencode($ta['id']) ?>">
                                        <button type="submit">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>

            <?php if ($totalPages > 1): ?>
                <nav>
                    <p>
                        Halaman <?= $page ?> dari <?= $totalPages ?> (Total: <?= $totalData ?> data)
                    </p>
                    <p>
                        <?php
                            $queryParams = [];
                            if (!empty($search)) $queryParams['q'] = $search;
                        ?>

                        <?php if ($page > 1): ?>
                            <?php $prevParams = array_merge($queryParams, ['page' => $page - 1]); ?>
                            <a href="<?= BASE_URL ?>/admin/tahun-akademik?<?= http_build_query($prevParams) ?>">&laquo; Sebelumnya</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i === $page): ?>
                                <strong>[<?= $i ?>]</strong>
                            <?php else: ?>
                                <?php $pageParams = array_merge($queryParams, ['page' => $i]); ?>
                                <a href="<?= BASE_URL ?>/admin/tahun-akademik?<?= http_build_query($pageParams) ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <?php $nextParams = array_merge($queryParams, ['page' => $page + 1]); ?>
                            <a href="<?= BASE_URL ?>/admin/tahun-akademik?<?= http_build_query($nextParams) ?>">Berikutnya &raquo;</a>
                        <?php endif; ?>
                    </p>
                </nav>
            <?php endif; ?>
        </section>
    </main>

    <footer>
        <hr>
        <p><small>&copy; SPIRIT Academic - Sistem Pengelolaan Informasi Tugas Akhir</small></p>
    </footer>

</body>
</html>

