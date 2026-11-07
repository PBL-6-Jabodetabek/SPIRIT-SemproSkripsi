<?php
$page = 'pengajuan-bimbingan';
$title = 'Daftar Pengajuan Pembimbing - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
?>
<main class="space-y-6">
    <h1 class="text-xl font-bold">Daftar Pengajuan Mahasiswa Menunggu Keputusan</h1>
    <p>Pengajuan ditampilkan saat giliran Anda menjadi prioritas pembimbing.</p>
    <?php if (!empty($success)): ?><p><?= htmlspecialchars($success) ?></p><?php endif; ?>
    <?php if (!empty($error)): ?><p><?= htmlspecialchars($error) ?></p><?php endif; ?>
    <div class="overflow-x-auto">
        <table class="min-w-full border-collapse text-left text-sm">
            <thead><tr class="border-y border-slate-300 bg-slate-50 text-xs uppercase tracking-wide text-slate-600">
                <th class="px-3 py-3">Tipe Pengajuan</th><th class="px-3 py-3">Judul</th><th class="px-3 py-3">Nama Mahasiswa</th><th class="px-3 py-3">NIM</th><th class="px-3 py-3">Program Studi</th><th class="px-3 py-3">Kelas</th><th class="px-3 py-3">Status</th><th class="px-3 py-3">Sumber Topik</th><th class="px-3 py-3">Aksi</th>
            </tr></thead>
            <tbody>
            <?php foreach ($requests as $item): ?>
                <?php $isGroup = !empty($item['kelompok_id']) && count($item['anggota_kelompok']) > 1; $members = $item['anggota_kelompok'] ?: [[
                    'mahasiswa_nama' => $item['mahasiswa_nama'], 'nim' => $item['nim'], 'nama_prodi' => $item['nama_prodi'], 'kelas' => $item['kelas'],
                ]]; ?>
                <?php foreach ($members as $index => $member): ?>
                <tr class="border-b border-slate-200 align-top">
                    <?php if ($index === 0): ?>
                    <td rowspan="<?= count($members) ?>" class="px-3 py-3 font-medium text-slate-700"><?= $isGroup ? 'Kelompok' : 'Sendiri' ?></td>
                    <td rowspan="<?= count($members) ?>" class="max-w-xs px-3 py-3 font-medium text-slate-800"><span class="line-clamp-2"><?= htmlspecialchars($item['judul']) ?></span></td>
                    <?php endif; ?>
                    <td class="px-3 py-3 text-slate-700"><?= htmlspecialchars($member['mahasiswa_nama']) ?></td>
                    <td class="px-3 py-3 text-slate-600"><?= htmlspecialchars($member['nim']) ?></td>
                    <td class="px-3 py-3 text-slate-600"><?= htmlspecialchars($member['nama_prodi'] ?? '-') ?></td>
                    <td class="px-3 py-3 text-slate-600"><?= htmlspecialchars($member['kelas'] ?? '-') ?></td>
                    <?php if ($index === 0): ?>
                    <td rowspan="<?= count($members) ?>" class="px-3 py-3"><span class="inline-flex rounded-full bg-amber-50 px-2.5 py-1 text-xs font-semibold text-amber-700">Menunggu Keputusan</span></td>
                    <td rowspan="<?= count($members) ?>" class="px-3 py-3 text-slate-600"><?= $item['type'] === 'topik_dosen' ? 'Topik Dosen' : 'Topik sendiri' ?></td>
                    <td rowspan="<?= count($members) ?>" class="min-w-48 px-3 py-3">
                        <div class="flex flex-wrap items-center gap-2">
                            <a class="font-medium text-blue-700 hover:underline" href="<?= BASE_URL ?>/dosen/pengajuan-bimbingan/<?= rawurlencode($item['id']) ?>">Lihat detail</a>
                            <form action="<?= BASE_URL ?>/dosen/pengajuan-bimbingan/<?= rawurlencode($item['id']) ?>/terima" method="post">
                                <?= Auth::csrfField() ?><button class="rounded-md bg-emerald-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-emerald-700" type="submit" onclick="return confirm('Terima pengajuan ini sebagai dosen pembimbing?')">Terima</button>
                            </form>
                            <form action="<?= BASE_URL ?>/dosen/pengajuan-bimbingan/<?= rawurlencode($item['id']) ?>/tolak" method="post">
                                <?= Auth::csrfField() ?><button class="rounded-md bg-red-600 px-2.5 py-1.5 text-xs font-semibold text-white hover:bg-red-700" type="submit" onclick="return confirm('Tolak pengajuan ini? Pengajuan akan diteruskan ke dosen prioritas berikutnya.')">Tolak</button>
                            </form>
                        </div>
                    </td>
                    <?php endif; ?>
                </tr>
                <?php endforeach; ?>
            <?php endforeach; ?>
            <?php if (!$requests): ?><tr><td colspan="9" class="px-3 py-8 text-center text-slate-500">Tidak ada pengajuan yang menunggu keputusan Anda.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
