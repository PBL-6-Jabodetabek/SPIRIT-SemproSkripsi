<?php
$page = str_contains($basePath, 'sempro') ? 'bimbingan-sempro' : 'bimbingan-skripsi';
$routePath = $page === 'bimbingan-sempro' ? '/dosen/sempro/bimbingan' : '/dosen/skripsi/bimbingan';
$title = ($title ?? 'Detail Bimbingan') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<main><h1><?= $escape($title) ?></h1>
<?php foreach (['success' => 'emerald', 'error' => 'red'] as $key => $color): if (!empty($$key)): ?><div><?= $escape($$key) ?></div><?php endif; endforeach; ?>
<dl><?php foreach (['mahasiswa_nama'=>'Nama mahasiswa','nim'=>'NIM','kelas'=>'Kelas','judul_penelitian'=>'Judul penelitian','topik_bimbingan'=>'Topik bimbingan','tanggal_bimbingan'=>'Tanggal bimbingan','tahapan'=>'Tahapan','status'=>'Status','catatan'=>'Catatan dosen'] as $key=>$label): ?><div><dt><?= $label ?></dt><dd><?= nl2br($escape($request[$key] ?? '-')) ?></dd></div><?php endforeach; ?></dl>
<?php if (($request['status'] ?? '') === 'pending'): ?><div><form method="post" action="<?= BASE_URL . $routePath . '/' . rawurlencode($request['id']) . '/terima' ?>"><?= Auth::csrfField() ?><button>Terima</button></form><form method="post" action="<?= BASE_URL . $routePath . '/' . rawurlencode($request['id']) . '/tolak' ?>" onsubmit="return !!this.catatan.value.trim()"><?= Auth::csrfField() ?><input required name="catatan" placeholder="Catatan wajib untuk menolak"><button>Tolak</button></form></div><?php endif; ?><a href="<?= BASE_URL . $routePath ?>">Kembali ke daftar</a></main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
