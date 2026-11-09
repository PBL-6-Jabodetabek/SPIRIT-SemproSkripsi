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
<main>
  <header><a href="<?= BASE_URL . $bimbinganRoute ?>">Kembali ke daftar</a><h1><?= $escape($title) ?></h1></header>
  <?php if (!empty($errors)): ?><div><ul><?php foreach ($errors as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <?php if (!$isEdit && $selectedTask === ''): ?>
    <section><h2>Pilih Mahasiswa dan Tugas Akhir</h2><p>Pilih data yang sudah memiliki dosen pembimbing untuk membuat catatan bimbingan.</p><div><?php foreach (($options['tasks'] ?? []) as $taskOption): $optionDosen = trim(($taskOption['gelar_depan'] ? $taskOption['gelar_depan'] . ' ' : '') . $taskOption['dosen_nama'] . ($taskOption['gelar_belakang'] ? ', ' . $taskOption['gelar_belakang'] : '')); ?><a href="<?= BASE_URL . $bimbinganRoute ?>/create?tugas_akhir_id=<?= rawurlencode((string) $taskOption['id']) ?>"><p><?= $escape($taskOption['mahasiswa_nama']) ?> <span>(<?= $escape($taskOption['nim']) ?> · Kelas <?= $escape($taskOption['kelas'] ?? '-') ?>)</span></p><p><?= $escape($taskOption['judul']) ?></p><p>Dosen pembimbing: <?= $escape($optionDosen) ?></p></a><?php endforeach; ?><?php if (empty($options['tasks'])): ?><p>Belum ada tugas akhir dengan dosen pembimbing aktif.</p><?php endif; ?></div></section>
  <?php else: ?>
  <section><h2>Mahasiswa / Judul Penelitian / Dosen Pembimbing</h2><p><?= $escape($selectedTaskLabel) ?></p></section>
  <form id="bimbingan-form" method="post" action="<?= $action ?>">
    <?= Auth::csrfField() ?>
    <input type="hidden" name="tugas_akhir_id" value="<?= $escape($selectedTask) ?>">
    <label>Tanggal Bimbingan<input required type="datetime-local" name="tanggal_bimbingan" value="<?= $escape($dateValue) ?>"></label>
    <label>Tahapan<input required type="number" min="1" name="tahapan" value="<?= $escape($old['tahapan'] ?? $request['tahapan'] ?? '1') ?>"></label>
    <?php if ($isEdit): ?>
      <label>Status Bimbingan<select id="status-select" name="status"><option value="pending" <?= $selectedStatus === 'pending' ? 'selected' : '' ?>>Pending</option><option value="diterima" <?= $selectedStatus === 'diterima' ? 'selected' : '' ?>>Diterima</option><option value="ditolak" <?= $selectedStatus === 'ditolak' ? 'selected' : '' ?>>Ditolak</option></select></label>
      <label>Catatan Dosen Pembimbing<textarea id="status-note" name="catatan" rows="3"><?= $escape($old['catatan'] ?? $request['catatan'] ?? '') ?></textarea><span>Wajib diisi jika status bimbingan ditolak.</span></label>
    <?php endif; ?>
    <label>Topik Bimbingan<textarea required maxlength="255" rows="4" name="topik_bimbingan"><?= $escape($old['topik_bimbingan'] ?? $request['topik_bimbingan'] ?? '') ?></textarea></label>
    <div><a href="<?= BASE_URL . $bimbinganRoute ?>">Batal</a><button>Simpan</button></div>
  </form>
  <?php endif; ?>
</main>
<script>
(() => { const status=document.getElementById('status-select'),note=document.getElementById('status-note');if(status&&note){const syncNote=()=>{note.required=status.value==='ditolak'};status.addEventListener('change',syncNote);syncNote()} })();
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
