<?php
$page = str_contains($basePath, 'sempro') ? 'bimbingan-sempro' : 'bimbingan-skripsi';
$routePath = $page === 'bimbingan-sempro' ? '/dosen/sempro/bimbingan' : '/dosen/skripsi/bimbingan';
$title = ($title ?? 'Detail Bimbingan') . ' - SPIRIT Academic';
require_once __DIR__ . '/../../layout/header.php';
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<main class="mx-auto max-w-3xl space-y-5 rounded-xl border border-slate-200 bg-white p-6"><h1 class="text-xl font-bold text-slate-800"><?= $escape($title) ?></h1>
<?php foreach (['success' => 'emerald', 'error' => 'red'] as $key => $color): if (!empty($$key)): ?><div class="rounded border border-<?= $color ?>-200 bg-<?= $color ?>-50 p-3 text-sm text-<?= $color ?>-800"><?= $escape($$key) ?></div><?php endif; endforeach; ?>
<dl class="grid gap-4 sm:grid-cols-2"><?php foreach (['mahasiswa_nama'=>'Nama mahasiswa','nim'=>'NIM','kelas'=>'Kelas','judul_penelitian'=>'Judul penelitian','topik_bimbingan'=>'Topik bimbingan','tanggal_bimbingan'=>'Tanggal bimbingan','tahapan'=>'Tahapan','status'=>'Status','catatan'=>'Catatan dosen'] as $key=>$label): ?><div><dt class="text-xs font-semibold uppercase text-slate-500"><?= $label ?></dt><dd class="mt-1 text-sm text-slate-800"><?= nl2br($escape($request[$key] ?? '-')) ?></dd></div><?php endforeach; ?></dl>
<?php if (($request['status'] ?? '') === 'pending'): ?><div class="flex flex-wrap gap-3"><form method="post" action="<?= BASE_URL . $routePath . '/' . rawurlencode($request['id']) . '/terima' ?>"><?= Auth::csrfField() ?><button class="rounded-lg bg-emerald-600 px-4 py-2 text-sm font-semibold text-white">Terima</button></form><form method="post" action="<?= BASE_URL . $routePath . '/' . rawurlencode($request['id']) . '/tolak' ?>" class="flex gap-2" onsubmit="return !!this.catatan.value.trim()"><?= Auth::csrfField() ?><input required name="catatan" placeholder="Catatan wajib untuk menolak" class="rounded-lg border px-3 py-2 text-sm"><button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Tolak</button></form></div><?php endif; ?><a class="text-sm text-blue-700 underline" href="<?= BASE_URL . $routePath ?>">Kembali ke daftar</a></main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
