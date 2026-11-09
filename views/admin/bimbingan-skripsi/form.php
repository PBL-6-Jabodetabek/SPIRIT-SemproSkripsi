<?php
$page = 'bimbingan';
$title = ($title ?? 'Bimbingan Skripsi') . ' - SPIRIT Academic';
$bimbinganRoute = '/admin/skripsi/bimbingan';
require_once __DIR__ . '/../../layout/header.php';
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$selectedTask = (string) ($old['tugas_akhir_id'] ?? $request['tugas_akhir_id'] ?? $selectedTaskId ?? '');
$selectedStatus = (string) ($old['status'] ?? $request['status'] ?? 'pending');
$selectedTaskLabel = '';
$rawDate = (string) ($old['tanggal_input'] ?? $request['tanggal_bimbingan'] ?? '');
$dateValue = $rawDate !== '' ? date('Y-m-d\TH:i', strtotime($rawDate)) : date('Y-m-d\TH:i');
foreach (($options['tasks'] ?? []) as $taskOption) {
    if ($selectedTask !== '' && $selectedTask === (string) $taskOption['id']) {
        $selectedTaskLabel = $taskOption['mahasiswa_nama'] . ' (' . $taskOption['nim'] . ') — ' . $taskOption['judul'] . ' — ' . trim(($taskOption['gelar_depan'] ? $taskOption['gelar_depan'] . ' ' : '') . $taskOption['dosen_nama'] . ($taskOption['gelar_belakang'] ? ', ' . $taskOption['gelar_belakang'] : ''));
        break;
    }
}
$action = BASE_URL . $bimbinganRoute . ($isEdit ? '/' . rawurlencode((string) $request['id']) . '/update' : '/store');
?>
<main class="mx-auto max-w-3xl space-y-5">
  <header><a class="text-sm text-blue-700 underline" href="<?= BASE_URL . $bimbinganRoute ?>">Kembali ke daftar</a><h1 class="mt-3 text-xl font-bold text-slate-800"><?= $escape($title) ?></h1></header>
  <?php if (!empty($errors)): ?><div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"><ul class="list-inside list-disc"><?php foreach ($errors as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?php if (!$isEdit && $selectedTask === ''): ?>
    <section class="rounded-xl border border-slate-200 bg-white p-6"><h2 class="font-semibold text-slate-800">Pilih Mahasiswa dan Tugas Akhir</h2><p class="mt-1 text-sm text-slate-500">Pilih data yang sudah memiliki dosen pembimbing untuk membuat catatan bimbingan.</p><div class="mt-4 divide-y"><?php foreach (($options['tasks'] ?? []) as $taskOption): $optionDosen = trim(($taskOption['gelar_depan'] ? $taskOption['gelar_depan'] . ' ' : '') . $taskOption['dosen_nama'] . ($taskOption['gelar_belakang'] ? ', ' . $taskOption['gelar_belakang'] : '')); ?><a class="block rounded-lg px-3 py-3 hover:bg-slate-50" href="<?= BASE_URL . $bimbinganRoute ?>/create?tugas_akhir_id=<?= rawurlencode((string) $taskOption['id']) ?>"><p class="font-semibold text-slate-800"><?= $escape($taskOption['mahasiswa_nama']) ?> <span class="font-normal text-slate-500">(<?= $escape($taskOption['nim']) ?> · Kelas <?= $escape($taskOption['kelas'] ?? '-') ?>)</span></p><p class="mt-1 text-sm text-slate-600"><?= $escape($taskOption['judul']) ?></p><p class="mt-1 text-xs text-slate-500">Dosen pembimbing: <?= $escape($optionDosen) ?></p></a><?php endforeach; ?><?php if (empty($options['tasks'])): ?><p class="py-6 text-center text-sm text-slate-500">Belum ada tugas akhir dengan dosen pembimbing aktif.</p><?php endif; ?></div></section>
  <?php else: ?>
  <section class="rounded-xl border border-slate-200 bg-white p-5"><h2 class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mahasiswa / Judul Penelitian / Dosen Pembimbing</h2><p class="mt-2 font-semibold text-slate-800"><?= $escape($selectedTaskLabel) ?></p></section>
  <form id="bimbingan-form" method="post" action="<?= $action ?>" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="tugas_akhir_id" value="<?= $escape($selectedTask) ?>">
    <label class="block text-sm font-semibold text-slate-700">Tanggal Bimbingan<input required type="datetime-local" name="tanggal_bimbingan" value="<?= $escape($dateValue) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"></label>
    <label class="block text-sm font-semibold text-slate-700">Tahapan<input required type="number" min="1" name="tahapan" value="<?= $escape($old['tahapan'] ?? $request['tahapan'] ?? '1') ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"></label>
    <?php if ($isEdit): ?>
      <label class="block text-sm font-semibold text-slate-700">Status Bimbingan<select id="status-select" name="status" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"><option value="pending" <?= $selectedStatus === 'pending' ? 'selected' : '' ?>>Pending</option><option value="diterima" <?= $selectedStatus === 'diterima' ? 'selected' : '' ?>>Diterima</option><option value="ditolak" <?= $selectedStatus === 'ditolak' ? 'selected' : '' ?>>Ditolak</option></select></label>
      <label class="block text-sm font-semibold text-slate-700">Catatan Dosen Pembimbing<textarea id="status-note" name="catatan" rows="3" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"><?= $escape($old['catatan'] ?? $request['catatan'] ?? '') ?></textarea><span class="mt-1 block text-xs font-normal text-slate-500">Wajib diisi jika status bimbingan ditolak.</span></label>
    <?php endif; ?>
    <label class="block text-sm font-semibold text-slate-700">Topik Bimbingan<textarea required maxlength="255" rows="4" name="topik_bimbingan" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"><?= $escape($old['topik_bimbingan'] ?? $request['topik_bimbingan'] ?? '') ?></textarea></label>
    <div class="flex justify-end gap-3 border-t pt-4"><a href="<?= BASE_URL . $bimbinganRoute ?>" class="rounded-lg border px-4 py-2 text-sm">Batal</a><button class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white">Simpan</button></div>
  </form>
  <?php endif; ?>
</main>
<script>
(() => { const status=document.getElementById('status-select'),note=document.getElementById('status-note');if(status&&note){const syncNote=()=>{note.required=status.value==='ditolak'};status.addEventListener('change',syncNote);syncNote()} })();
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
