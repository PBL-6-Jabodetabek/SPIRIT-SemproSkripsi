<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Daftar Topik Dosen - SPIRIT Academic</title>
</head>
<body>

    <header>
        <h1>Manajemen Topik Dosen</h1>
        <nav>
            <ul>
                <li><a href="<?= BASE_URL ?>/dashboard">Dashboard</a></li>
                <li><a href="<?= BASE_URL ?>/admin/dosen">Manajemen Akun Dosen</a></li>
                <li><a href="<?= BASE_URL ?>/admin/dosen/topik">Manajemen Topik Dosen</a></li>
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
            <h2>Daftar Topik Dosen</h2>
            <p>
                <a href="<?= BASE_URL ?>/admin/dosen/topik/create">+ Tambah Topik Dosen Baru</a>
            </p>

            <fieldset>
                <legend>Pencarian &amp; Filter</legend>
                <form method="GET" action="<?= BASE_URL ?>/admin/dosen/topik">
                    <p>
                        <label for="q">Kata Kunci:</label>
                        <input type="text" name="q" id="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Cari judul, uraian, nama dosen, NIP...">
                    </p>
                    <p>
                        <label for="dosen_id">Dosen Pembimbing:</label>
                        <select name="dosen_id" id="dosen_id">
                            <option value="">-- Semua Dosen --</option>
                            <?php foreach ($dosenList as $d): ?>
                                <?php
                                    $namaDosenGelar = trim(($d['gelar_depan'] ? $d['gelar_depan'] . ' ' : '') . $d['nama_lengkap'] . ($d['gelar_belakang'] ? ', ' . $d['gelar_belakang'] : ''));
                                    $selectedDosen = ($dosenId ?? '') === $d['id'] ? 'selected' : '';
                                ?>
                                <option value="<?= htmlspecialchars($d['id']) ?>" <?= $selectedDosen ?>>
                                    <?= htmlspecialchars($namaDosenGelar) ?> (NIP: <?= htmlspecialchars($d['nip']) ?>)
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </p>
                    <p>
                        <label for="tahun_akademik_id">Tahun Akademik:</label>
                        <select name="tahun_akademik_id" id="tahun_akademik_id">
                            <option value="">-- Semua Tahun Akademik --</option>
                            <?php foreach ($tahunAkademikList as $ta): ?>
                                <?php
                                    $selectedTa = ($tahunAkademikId ?? '') === $ta['id'] ? 'selected' : '';
                                    $taLabel = $ta['tahun'] . '/' . ($ta['tahun'] + 1) . ' - ' . $ta['semester'] . (!empty($ta['is_active']) ? ' (Aktif)' : '');
                                ?>
                                <option value="<?= htmlspecialchars($ta['id']) ?>" <?= $selectedTa ?>>
                                    <?= htmlspecialchars($taLabel) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </p>
                    <p>
                        <button type="submit">Terapkan Filter</button>
                        <a href="<?= BASE_URL ?>/admin/dosen/topik">Reset Filter</a>
                    </p>
                </form>
            </fieldset>

            <br>

            <table border="1">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Judul Topik</th>
                        <th>Dosen Pembimbing</th>
                        <th>Tahun Akademik</th>
                        <th>Kuota (Min/Max)</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($topikList)): ?>
                        <tr>
                            <td colspan="7">Tidak ada data topik dosen yang ditemukan.</td>
                        </tr>
                    <?php else: ?>
                        <?php
                            $startNo = (($page - 1) * $perPage) + 1;
                            foreach ($topikList as $index => $t):
                                $namaDosen = trim(($t['gelar_depan'] ? $t['gelar_depan'] . ' ' : '') . $t['nama_lengkap'] . ($t['gelar_belakang'] ? ', ' . $t['gelar_belakang'] : ''));
                                $taText = $t['tahun_akademik'] . '/' . ($t['tahun_akademik'] + 1) . ' - ' . $t['semester_akademik'];
                        ?>
                            <tr>
                                <td><?= $startNo + $index ?></td>
                                <td>
                                    <strong><?= htmlspecialchars($t['judul']) ?></strong>
                                </td>
                                <td>
                                    <?= htmlspecialchars($namaDosen) ?><br>
                                    <small>NIP: <?= htmlspecialchars($t['nip']) ?></small>
                                </td>
                                <td><?= htmlspecialchars($taText) ?></td>
                                <td><?= (int)$t['kuota_min'] ?> / <?= (int)$t['kuota_max'] ?></td>
                                <td>
                                    <?= !empty($t['status']) ? 'Aktif' : 'Tidak Aktif' ?>
                                </td>
                                <td>
                                    <a href="<?= BASE_URL ?>/admin/dosen/topik/detail/<?= urlencode($t['id']) ?>">Detail</a> |
                                    <a href="<?= BASE_URL ?>/admin/dosen/topik/edit/<?= urlencode($t['id']) ?>">Edit</a> |
                                    <form method="POST" action="<?= BASE_URL ?>/admin/dosen/topik/delete/<?= urlencode($t['id']) ?>">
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
                            if (!empty($dosenId)) $queryParams['dosen_id'] = $dosenId;
                            if (!empty($tahunAkademikId)) $queryParams['tahun_akademik_id'] = $tahunAkademikId;
                        ?>

                        <?php if ($page > 1): ?>
                            <?php $prevParams = array_merge($queryParams, ['page' => $page - 1]); ?>
                            <a href="<?= BASE_URL ?>/admin/dosen/topik?<?= http_build_query($prevParams) ?>">&laquo; Sebelumnya</a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                            <?php if ($i === $page): ?>
                                <strong>[<?= $i ?>]</strong>
                            <?php else: ?>
                                <?php $pageParams = array_merge($queryParams, ['page' => $i]); ?>
                                <a href="<?= BASE_URL ?>/admin/dosen/topik?<?= http_build_query($pageParams) ?>"><?= $i ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <?php $nextParams = array_merge($queryParams, ['page' => $page + 1]); ?>
                            <a href="<?= BASE_URL ?>/admin/dosen/topik?<?= http_build_query($nextParams) ?>">Berikutnya &raquo;</a>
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
