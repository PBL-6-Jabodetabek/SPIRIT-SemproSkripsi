<?php
$currentPage     = max(1, (int) ($currentPage ?? $page ?? 1));
$perPageValue    = max(5, (int) ($perPage ?? 15));
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$totalDataValue  = max(0, (int) ($totalData ?? 0));
$startIndex      = ($currentPage - 1) * $perPageValue;

// Helper function untuk generate URL pagination & filter
$buildPageUrl = function (int $targetPage) use ($search, $action, $table, $startDate, $endDate, $perPageValue): string {
    $params = ['page' => $targetPage];
    if (!empty($search)) {
        $params['q'] = $search;
    }
    if (!empty($action)) {
        $params['action'] = $action;
    }
    if (!empty($table)) {
        $params['table'] = $table;
    }
    if (!empty($startDate)) {
        $params['start_date'] = $startDate;
    }
    if (!empty($endDate)) {
        $params['end_date'] = $endDate;
    }
    if ($perPageValue !== 15) {
        $params['per_page'] = $perPageValue;
    }
    return BASE_URL . '/admin/jejak-audit?' . http_build_query($params);
};

// Helper format waktu
function formatWaktuIndo(?string $datetime): string {
    if (empty($datetime)) {
        return '-';
    }
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }
    $bulanIndo = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr', 5 => 'Mei', 6 => 'Jun',
        7 => 'Jul', 8 => 'Agu', 9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des'
    ];
    $day   = date('d', $timestamp);
    $month = $bulanIndo[(int)date('n', $timestamp)] ?? date('M', $timestamp);
    $year  = date('Y', $timestamp);
    $time  = date('H:i:s', $timestamp);
    return "{$day} {$month} {$year}, {$time}";
}

// Helper ringkasan audit
function buatRingkasanAudit(string $action, string $tableName, ?string $newJson, ?string $oldJson): string {
    $new = !empty($newJson) ? json_decode($newJson, true) : [];
    $old = !empty($oldJson) ? json_decode($oldJson, true) : [];

    if ($action === 'INSERT') {
        if (!empty($new['nama_prodi'])) {
            return 'Menambahkan prodi: ' . htmlspecialchars($new['nama_prodi']);
        }
        if (!empty($new['nama_lengkap'])) {
            return 'Menambahkan data: ' . htmlspecialchars($new['nama_lengkap']);
        }
        if (!empty($new['judul'])) {
            return 'Menambahkan topik: ' . htmlspecialchars($new['judul']);
        }
        if (!empty($new['tahun']) && !empty($new['semester'])) {
            return 'Menambahkan tahun: ' . htmlspecialchars($new['tahun'] . ' ' . ucfirst($new['semester']));
        }
        if (!empty($new['email'])) {
            return 'Menambahkan user: ' . htmlspecialchars($new['email']);
        }
        $count = count(is_array($new) ? $new : []);
        return "Menambahkan data ({$count} kolom)";
    }

    if ($action === 'UPDATE') {
        $diffKeys = [];
        if (is_array($new) && is_array($old)) {
            foreach ($new as $k => $v) {
                if (array_key_exists($k, $old) && $old[$k] !== $v) {
                    $diffKeys[] = $k;
                }
            }
        }
        if (!empty($diffKeys)) {
            $preview = implode(', ', array_slice($diffKeys, 0, 3));
            if (count($diffKeys) > 3) {
                $preview .= ' +' . (count($diffKeys) - 3) . ' lainnya';
            }
            return 'Memperbarui: ' . htmlspecialchars($preview);
        }
        if (!empty($new['nama_lengkap'])) {
            return 'Memperbarui profil: ' . htmlspecialchars($new['nama_lengkap']);
        }
        return 'Memperbarui data record';
    }

    if ($action === 'DELETE') {
        if (!empty($old['nama_lengkap'])) {
            return 'Menghapus: ' . htmlspecialchars($old['nama_lengkap']);
        }
        if (!empty($old['nama_prodi'])) {
            return 'Menghapus prodi: ' . htmlspecialchars($old['nama_prodi']);
        }
        if (!empty($old['judul'])) {
            return 'Menghapus topik: ' . htmlspecialchars($old['judul']);
        }
        return 'Menghapus record dari sistem';
    }

    return '-';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Jejak Audit - SPIRIT Academic</title>
</head>
<body>

    <!-- Navigasi Utama -->
    <nav>
        <p>
            <a href="<?= BASE_URL ?>/dashboard">Dashboard</a> | 
            <a href="<?= BASE_URL ?>/admin/dosen">Dosen</a> | 
            <a href="<?= BASE_URL ?>/admin/mahasiswa">Mahasiswa</a> | 
            <a href="<?= BASE_URL ?>/admin/prodi">Prodi</a> | 
            <a href="<?= BASE_URL ?>/admin/tahun-akademik">Tahun Akademik</a> | 
            <strong>Jejak Audit</strong> | 
            <a href="<?= BASE_URL ?>/logout">Logout</a>
        </p>
    </nav>
    <hr>

    <!-- Judul Halaman -->
    <h1>Jejak Audit Sistem</h1>
    <p>Seluruh penambahan, pembaruan, dan penghapusan setiap data tercatat dalam Jejak Audit ini (terurut dari yang terbaru).</p>

    <!-- Notifikasi Flash -->
    <?php if (!empty($success)): ?>
        <p><strong>[SUKSES]</strong> <?= htmlspecialchars($success) ?></p>
    <?php endif; ?>

    <?php if (!empty($error)): ?>
        <p><strong>[ERROR]</strong> <?= htmlspecialchars($error) ?></p>
    <?php endif; ?>

    <!-- Statistik Aktivitas -->
    <h2>Statistik Aktivitas</h2>
    <table border="1" cellpadding="6" cellspacing="0">
        <thead>
            <tr>
                <th>Total Log</th>
                <th>Tambah (INSERT)</th>
                <th>Ubah (UPDATE)</th>
                <th>Hapus (DELETE)</th>
                <th>Aktivitas Hari Ini</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td align="center"><strong><?= number_format($stats['total'] ?? 0) ?></strong></td>
                <td align="center"><?= number_format($stats['total_insert'] ?? 0) ?></td>
                <td align="center"><?= number_format($stats['total_update'] ?? 0) ?></td>
                <td align="center"><?= number_format($stats['total_delete'] ?? 0) ?></td>
                <td align="center"><?= number_format($stats['total_today'] ?? 0) ?></td>
            </tr>
        </tbody>
    </table>

    <!-- Form Pencarian dan Filter -->
    <section class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm">
        <h2 class="mb-4 text-base font-semibold text-slate-800">Pencarian &amp; Filter</h2>
        <form method="GET" action="<?= BASE_URL ?>/admin/jejak-audit" class="grid grid-cols-1 items-end gap-3 sm:grid-cols-2 lg:grid-cols-6">
            <label for="q" class="block text-sm font-medium text-slate-700 lg:col-span-2">
                Kata Kunci
                <input type="text" id="q" name="q" value="<?= htmlspecialchars($search ?? '') ?>" placeholder="Cari user, tabel, data..." class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 placeholder:text-slate-400 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>

            <label for="action" class="block text-sm font-medium text-slate-700">
                Aksi
                <select id="action" name="action" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">Semua Aksi</option>
                    <option value="INSERT" <?= $action === 'INSERT' ? 'selected' : '' ?>>INSERT (Tambah)</option>
                    <option value="UPDATE" <?= $action === 'UPDATE' ? 'selected' : '' ?>>UPDATE (Ubah)</option>
                    <option value="DELETE" <?= $action === 'DELETE' ? 'selected' : '' ?>>DELETE (Hapus)</option>
                </select>
            </label>

            <label for="table" class="block text-sm font-medium text-slate-700">
                Tabel
                <select id="table" name="table" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                    <option value="">Semua Tabel</option>
                    <?php foreach ($tables as $t): ?>
                        <option value="<?= htmlspecialchars($t) ?>" <?= $table === $t ? 'selected' : '' ?>>
                            <?= htmlspecialchars($t) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label for="start_date" class="block text-sm font-medium text-slate-700">
                Dari
                <input type="date" id="start_date" name="start_date" value="<?= htmlspecialchars($startDate ?? '') ?>" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>

            <label for="end_date" class="block text-sm font-medium text-slate-700">
                Sampai
                <input type="date" id="end_date" name="end_date" value="<?= htmlspecialchars($endDate ?? '') ?>" class="mt-1 block w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-800 transition focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            </label>

            <div class="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-6">
                <button type="submit" class="inline-flex h-10 shrink-0 items-center justify-center gap-2 rounded-lg bg-primary px-4 text-sm font-semibold text-white shadow-sm transition-colors hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40"><svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16l-6.5 7.6v5.2l-3 1.8v-7L4 4z"></path></svg><span>Cari</span></button>
                <a href="<?= BASE_URL ?>/admin/jejak-audit" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 transition-colors hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Reset Filter</a>
            </div>
        </form>
    </section>

    <!-- Tabel Jejak Audit -->
    <h2>Daftar Jejak Audit (Data Terbaru)</h2>
    <table border="1" cellpadding="8" cellspacing="0" width="100%">
        <thead>
            <tr>
                <th>No</th>
                <th>Waktu Kejadian</th>
                <th>Pengguna / Pelaku</th>
                <th>Role</th>
                <th>Aksi</th>
                <th>Tabel Target</th>
                <th>Ringkasan Aktivitas</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($auditList)): ?>
                <tr>
                    <td colspan="8" align="center">
                        <p>Tidak ada data jejak audit.</p>
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($auditList as $i => $row): ?>
                    <?php
                    $actorName = !empty($row['actor_name']) ? $row['actor_name'] : ($row['user_email'] ?? 'Sistem');
                    $actorRole = strtolower((string)($row['user_role'] ?? 'user'));
                    $roleLabel = match ($actorRole) {
                        'admin'     => 'Admin',
                        'dosen'     => 'Dosen',
                        'mahasiswa' => 'Mahasiswa',
                        default     => ucfirst($actorRole),
                    };
                    $summary = buatRingkasanAudit($row['action'], $row['table_name'], $row['new_data'], $row['old_data']);
                    ?>
                    <tr>
                        <td align="center"><?= $startIndex + $i + 1 ?></td>
                        <td><?= formatWaktuIndo($row['created_at']) ?></td>
                        <td>
                            <strong><?= htmlspecialchars($actorName) ?></strong><br>
                            <small><?= htmlspecialchars($row['user_email'] ?? '') ?></small>
                        </td>
                        <td align="center"><?= htmlspecialchars($roleLabel) ?></td>
                        <td align="center"><strong><?= htmlspecialchars($row['action']) ?></strong></td>
                        <td><code><?= htmlspecialchars($row['table_name']) ?></code></td>
                        <td><?= htmlspecialchars($summary) ?></td>
                        <td align="center">
                            <a href="<?= BASE_URL ?>/admin/jejak-audit/<?= urlencode($row['id']) ?>/detail">Detail</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Pagination -->
    <p>
        Menampilkan <?= !empty($auditList) ? $startIndex + 1 : 0 ?> - <?= min($startIndex + $perPageValue, $totalDataValue) ?> dari <?= number_format($totalDataValue) ?> jejak audit.
    </p>

    <?php if ($totalPagesValue > 1): ?>
        <p>
            Halaman: 
            <?php if ($currentPage > 1): ?>
                <a href="<?= $buildPageUrl($currentPage - 1) ?>">&laquo; Sebelumnya</a> &nbsp;
            <?php endif; ?>

            <?php for ($i = 1; $i <= $totalPagesValue; $i++): ?>
                <?php if ($i === $currentPage): ?>
                    <strong>[<?= $i ?>]</strong> &nbsp;
                <?php else: ?>
                    <a href="<?= $buildPageUrl($i) ?>"><?= $i ?></a> &nbsp;
                <?php endif; ?>
            <?php endfor; ?>

            <?php if ($currentPage < $totalPagesValue): ?>
                <a href="<?= $buildPageUrl($currentPage + 1) ?>">Selanjutnya &raquo;</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>

</body>
</html>
