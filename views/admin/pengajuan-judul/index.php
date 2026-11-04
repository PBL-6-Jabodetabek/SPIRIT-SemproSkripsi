<?php
$page = 'pengajuan-judul';
$title = 'Pengajuan Judul - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$currentPage = max(1, (int) ($currentPage ?? 1));
$perPageValue = max(1, (int) ($perPage ?? 10));
$totalPagesValue = max(1, (int) ($totalPages ?? 1));
$buildPageUrl = static function (int $targetPage) use ($search, $perPageValue): string {
    $params = ['page' => $targetPage];
    if ($search !== '') $params['q'] = $search;
    if ($perPageValue !== 10) $params['per_page'] = $perPageValue;
    return BASE_URL . '/admin/pengajuan-judul?' . http_build_query($params);
};
?>
<main>
    <h1>Pengajuan Judul</h1>
    <?php if (!empty($success)): ?><p><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <p><a href="<?= BASE_URL ?>/admin/pengajuan-judul/create">Tambah Pengajuan Judul</a></p>
    <form action="<?= BASE_URL ?>/admin/pengajuan-judul" method="get">
        <label for="q">Cari judul, mahasiswa, NIM, atau topik</label>
        <input id="q" name="q" type="search" value="<?= htmlspecialchars($search ?? '') ?>">
        <button type="submit">Cari</button>
    </form>
    <p>Total pengajuan: <?= (int) ($totalData ?? 0) ?></p>
    <table>
        <thead>
            <tr><th>Judul</th><th>Mahasiswa</th><th>Topik Dosen</th><th>Jenis</th><th>Status</th><th>Tahun Akademik</th><th>Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($pengajuanList as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['judul']) ?></td>
                <td><?= htmlspecialchars(($item['mahasiswa_nama'] ?? 'Mahasiswa tidak tersedia') . (!empty($item['nim']) ? ' (' . $item['nim'] . ')' : '')) ?></td>
                <td><?= htmlspecialchars($item['topik_dosen_judul'] ?? 'Topik tidak tersedia') ?></td>
                <td><?= htmlspecialchars(ucwords(str_replace('_', ' ', $item['type']))) ?></td>
                <td><?= htmlspecialchars($item['status']) ?></td>
                <td><?= htmlspecialchars(isset($item['tahun']) ? $item['tahun'] . ' / ' . $item['semester'] : '-') ?></td>
                <td><a href="<?= BASE_URL ?>/admin/pengajuan-judul/<?= rawurlencode($item['id']) ?>">Detail</a></td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$pengajuanList): ?><tr><td colspan="7">Belum ada pengajuan judul.</td></tr><?php endif; ?>
        </tbody>
    </table>
    <?php if ($totalPagesValue > 1): ?>
        <nav aria-label="Navigasi halaman">
            <?php if ($currentPage > 1): ?><a href="<?= htmlspecialchars($buildPageUrl($currentPage - 1)) ?>">Sebelumnya</a><?php endif; ?>
            <span>Halaman <?= $currentPage ?> dari <?= $totalPagesValue ?></span>
            <?php if ($currentPage < $totalPagesValue): ?><a href="<?= htmlspecialchars($buildPageUrl($currentPage + 1)) ?>">Berikutnya</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</main>
