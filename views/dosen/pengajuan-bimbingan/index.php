<?php
$page = 'pengajuan-bimbingan';
$title = 'Pengajuan Dosen Pembimbing - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
?>
<main>
    <h1>Pengajuan Dosen Pembimbing</h1>
    <p>Pengajuan ditampilkan saat giliran Anda menjadi prioritas pembimbing.</p>
    <?php if (!empty($success)): ?><p><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <table>
        <thead><tr><th>Id</th><th>Nama Mahasiswa</th><th>NIM</th><th>Email</th><th>Prodi</th><th>Kelas</th><th>Status</th><th>Tipe</th><th>Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($requests as $item): ?>
            <tr>
                <td><?= htmlspecialchars($item['id']) ?></td>
                <td><?= htmlspecialchars($item['mahasiswa_nama']) ?></td>
                <td><?= htmlspecialchars($item['nim']) ?></td>
                <td><?= htmlspecialchars($item['email']) ?></td>
                <td><?= htmlspecialchars($item['nama_prodi'] ?? '-') ?></td>
                <td><?= htmlspecialchars($item['kelas'] ?? '-') ?></td>
                <td>Menunggu keputusan</td>
                <td><?= $item['type'] === 'topik_dosen' ? 'Topik dosen' : 'Topik sendiri' ?></td>
                <td>
                    <a href="<?= BASE_URL ?>/dosen/pengajuan-bimbingan/<?= rawurlencode($item['id']) ?>">Lihat detail</a>
                    <form action="<?= BASE_URL ?>/dosen/pengajuan-bimbingan/<?= rawurlencode($item['id']) ?>/terima" method="post" style="display:inline">
                        <?= Auth::csrfField() ?><button type="submit" onclick="return confirm('Terima pengajuan ini sebagai dosen pembimbing?')">Terima</button>
                    </form>
                    <form action="<?= BASE_URL ?>/dosen/pengajuan-bimbingan/<?= rawurlencode($item['id']) ?>/tolak" method="post" style="display:inline">
                        <?= Auth::csrfField() ?><button type="submit" onclick="return confirm('Tolak pengajuan ini? Pengajuan akan diteruskan ke dosen prioritas berikutnya.')">Tolak</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        <?php if (!$requests): ?><tr><td colspan="9">Tidak ada pengajuan yang menunggu keputusan Anda.</td></tr><?php endif; ?>
        </tbody>
    </table>
</main>
