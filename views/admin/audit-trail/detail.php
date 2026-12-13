<?php
function formatDetailWaktu(?string $datetime): string {
    if (empty($datetime)) return '-';
    $timestamp = strtotime($datetime);
    if ($timestamp === false) return $datetime;
    $bulanIndo = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $day   = date('d', $timestamp);
    $month = $bulanIndo[(int)date('n', $timestamp)] ?? date('F', $timestamp);
    $year  = date('Y', $timestamp);
    $time  = date('H:i:s', $timestamp);
    return "{$day} {$month} {$year}, pukul {$time} WIB";
}

$action = strtoupper($audit['action'] ?? 'UPDATE');

$actorName = !empty($audit['actor_name']) ? $audit['actor_name'] : ($audit['user_email'] ?? 'Sistem');
$actorRole = strtolower((string)($audit['user_role'] ?? 'user'));
$roleLabel = match ($actorRole) {
    'admin'     => 'Administrator',
    'dosen'     => 'Dosen',
    'mahasiswa' => 'Mahasiswa',
    default     => ucfirst($actorRole),
};

$newData = !empty($audit['new_data']) ? json_decode($audit['new_data'], true) : [];
$oldData = !empty($audit['old_data']) ? json_decode($audit['old_data'], true) : [];
if (!is_array($newData)) $newData = [];
if (!is_array($oldData)) $oldData = [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Detail Jejak Audit - SPIRIT Academic</title>
</head>
<body>

    <!-- Navigasi -->
    <nav>
        <p>
            <a href="<?= BASE_URL ?>/dashboard">Dashboard</a> | 
            <a href="<?= BASE_URL ?>/admin/jejak-audit">Jejak Audit</a> | 
            <strong>Detail Log</strong>
        </p>
    </nav>
    <hr>

    <div class="mb-4">
        <?php
        $backHref = BASE_URL . '/admin/jejak-audit';
        $backLabel = 'Kembali ke Daftar Jejak Audit';
        require __DIR__ . '/../../components/back-button.php';
        ?>
    </div>

    <h1>Detail Aktivitas Jejak Audit</h1>

    <!-- Tabel Informasi Metadata -->
    <h2>Informasi Log</h2>
    <table border="1" cellpadding="8" cellspacing="0">
        <tbody>
            <tr>
                <th align="left">ID Log Record</th>
                <td><code><?= htmlspecialchars($audit['id']) ?></code></td>
            </tr>
            <tr>
                <th align="left">Waktu Kejadian</th>
                <td><?= formatDetailWaktu($audit['created_at']) ?></td>
            </tr>
            <tr>
                <th align="left">Aksi</th>
                <td><strong><?= htmlspecialchars($audit['action']) ?></strong></td>
            </tr>
            <tr>
                <th align="left">Tabel Database</th>
                <td><code><?= htmlspecialchars($audit['table_name']) ?></code></td>
            </tr>
            <tr>
                <th align="left">Nama Pelaku</th>
                <td><strong><?= htmlspecialchars($actorName) ?></strong></td>
            </tr>
            <tr>
                <th align="left">Email Pelaku</th>
                <td><?= htmlspecialchars($audit['user_email'] ?? '-') ?></td>
            </tr>
            <tr>
                <th align="left">Role Pelaku</th>
                <td><?= htmlspecialchars($roleLabel) ?></td>
            </tr>
            <tr>
                <th align="left">User ID (Foreign Key)</th>
                <td><code><?= htmlspecialchars((string) ($audit['user_id'] ?? '-')) ?></code></td>
            </tr>
        </tbody>
    </table>

    <br>

    <!-- Rincian Perbandingan Data -->
    <h2>Perbandingan Data Record</h2>

    <?php if ($action === 'INSERT'): ?>
        <h3>Data Baru yang Ditambahkan (INSERT):</h3>
        <?php if (empty($newData)): ?>
            <p><em>Tidak ada payload data baru.</em></p>
        <?php else: ?>
            <table border="1" cellpadding="8" cellspacing="0">
                <thead>
                    <tr>
                        <th>Kolom / Atribut</th>
                        <th>Nilai Baru</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($newData as $key => $val): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string)$key) ?></strong></td>
                            <td><code><?= htmlspecialchars(is_array($val) ? json_encode($val) : (is_bool($val) ? ($val ? 'true' : 'false') : (string)$val)) ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>

    <?php elseif ($action === 'UPDATE'): ?>
        <h3>Data Sebelum & Sesudah Pembaruan (UPDATE):</h3>
        <?php
        $allKeys = array_unique(array_merge(array_keys($oldData), array_keys($newData)));
        ?>
        <table border="1" cellpadding="8" cellspacing="0">
            <thead>
                <tr>
                    <th>Kolom / Atribut</th>
                    <th>Data Sebelum (Lama)</th>
                    <th>Data Sesudah (Baru)</th>
                    <th>Status Perubahan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($allKeys as $key): ?>
                    <?php
                    $oldVal = $oldData[$key] ?? null;
                    $newVal = $newData[$key] ?? null;
                    $isChanged = $oldVal !== $newVal;
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars((string)$key) ?></strong></td>
                        <td><code><?= htmlspecialchars(is_array($oldVal) ? json_encode($oldVal) : (is_bool($oldVal) ? ($oldVal ? 'true' : 'false') : ($oldVal === null ? 'null' : (string)$oldVal))) ?></code></td>
                        <td><code><?= htmlspecialchars(is_array($newVal) ? json_encode($newVal) : (is_bool($newVal) ? ($newVal ? 'true' : 'false') : ($newVal === null ? 'null' : (string)$newVal))) ?></code></td>
                        <td align="center"><?= $isChanged ? '<strong>[DIUBAH]</strong>' : 'Sama' ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

    <?php elseif ($action === 'DELETE'): ?>
        <h3>Data yang Dihapus (DELETE):</h3>
        <?php if (empty($oldData)): ?>
            <p><em>Data lama tidak tercatat.</em></p>
        <?php else: ?>
            <table border="1" cellpadding="8" cellspacing="0">
                <thead>
                    <tr>
                        <th>Kolom / Atribut</th>
                        <th>Nilai Lama</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($oldData as $key => $val): ?>
                        <tr>
                            <td><strong><?= htmlspecialchars((string)$key) ?></strong></td>
                            <td><code><?= htmlspecialchars(is_array($val) ? json_encode($val) : (is_bool($val) ? ($val ? 'true' : 'false') : (string)$val)) ?></code></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    <?php endif; ?>

    <br>

    <!-- Raw Data JSON -->
    <h2>Raw Data (JSON Payload)</h2>

    <h3>Data Sebelum (OLD_DATA):</h3>
    <pre><?= htmlspecialchars(json_encode($oldData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>

    <h3>Data Sesudah (NEW_DATA):</h3>
    <pre><?= htmlspecialchars(json_encode($newData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)) ?></pre>

</body>
</html>
