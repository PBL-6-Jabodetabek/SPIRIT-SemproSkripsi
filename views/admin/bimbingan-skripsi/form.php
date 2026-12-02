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
<main class="mx-auto max-w-5xl space-y-6 font-sans">
  <header class="flex flex-col gap-3 sm:flex-row sm:items-center">
    <a href="<?= BASE_URL . $bimbinganRoute ?>" class="inline-flex w-fit items-center gap-2 rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-primary/20">
      <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5"></path><path d="m12 19-7-7 7-7"></path></svg>
      Kembali ke daftar
    </a>
    <div>
      <h1 class="text-2xl font-bold tracking-tight text-slate-800"><?= $escape($title) ?></h1>
      <p class="mt-1 text-sm text-slate-500">Kelola informasi tugas akhir dan detail bimbingan.</p>
    </div>
  </header>

  <?php if (!empty($errors)): ?>
    <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800" role="alert">
      <svg class="mt-0.5 h-5 w-5 shrink-0 text-red-600" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm-.75-11a.75.75 0 011.5 0v4a.75.75 0 01-1.5 0V7zm.75 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd"/></svg>
      <ul class="list-inside list-disc space-y-1">
        <?php foreach ($errors as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if (!$isEdit && $selectedTask === ''): ?>
    <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
      <div class="border-b border-slate-100 px-6 py-5">
        <h2 class="text-lg font-bold text-slate-800">Pilih Mahasiswa dan Tugas Akhir</h2>
        <p class="mt-1 text-sm text-slate-500">Pilih data yang sudah memiliki dosen pembimbing untuk membuat catatan bimbingan.</p>
      </div>
      <div class="space-y-3 p-6">
        <?php foreach (($options['tasks'] ?? []) as $taskOption): $optionDosen = trim(($taskOption['gelar_depan'] ? $taskOption['gelar_depan'] . ' ' : '') . $taskOption['dosen_nama'] . ($taskOption['gelar_belakang'] ? ', ' . $taskOption['gelar_belakang'] : '')); ?>
          <a href="<?= BASE_URL . $bimbinganRoute ?>/create?tugas_akhir_id=<?= rawurlencode((string) $taskOption['id']) ?>" class="block rounded-xl border border-slate-200 bg-white p-4 transition hover:border-primary/40 hover:bg-violet-50/40 focus:outline-none focus:ring-2 focus:ring-primary/20">
            <div class="flex flex-col justify-between gap-3 sm:flex-row sm:items-start">
              <div class="min-w-0">
                <p class="font-semibold text-slate-800"><?= $escape($taskOption['mahasiswa_nama']) ?></p>
                <p class="mt-1 text-sm text-slate-500">NIM <?= $escape($taskOption['nim']) ?> <span class="mx-1 text-slate-300">·</span> Kelas <?= $escape($taskOption['kelas'] ?? '-') ?></p>
                <p class="mt-3 text-sm font-medium text-slate-700"><?= $escape($taskOption['judul']) ?></p>
                <p class="mt-2 text-xs text-slate-500">Dosen pembimbing: <span class="font-semibold text-slate-700"><?= $escape($optionDosen) ?></span></p>
              </div>
              <span class="inline-flex shrink-0 items-center gap-2 text-sm font-semibold text-primary">
                Pilih tugas akhir
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14"></path><path d="m12 5 7 7-7 7"></path></svg>
              </span>
            </div>
          </a>
        <?php endforeach; ?>
        <?php if (empty($options['tasks'])): ?>
          <div class="rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center">
            <p class="text-sm font-semibold text-slate-700">Belum ada tugas akhir yang tersedia</p>
            <p class="mt-1 text-sm text-slate-500">Belum ada tugas akhir dengan dosen pembimbing aktif.</p>
          </div>
        <?php endif; ?>
      </div>
    </section>
  <?php else: ?>
    <form id="bimbingan-form" method="post" action="<?= $action ?>" class="space-y-6">
      <?= Auth::csrfField() ?>
      <input type="hidden" name="tugas_akhir_id" value="<?= $escape($selectedTask) ?>">

      <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-5">
          <h2 class="text-lg font-bold text-slate-800">Informasi Tugas Akhir</h2>
          <p class="mt-1 text-sm text-slate-500">Mahasiswa, judul penelitian, dan dosen pembimbing terkait.</p>
        </div>
        <div class="p-6">
          <dl class="grid grid-cols-1 gap-5 sm:grid-cols-2">
            <div>
              <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Mahasiswa, Judul Penelitian, dan Dosen Pembimbing</dt>
              <dd class="mt-1.5 text-sm font-semibold leading-relaxed text-slate-800"><?= $escape($selectedTaskLabel) ?></dd>
            </div>
            <div>
              <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tahap Bimbingan</dt>
              <dd class="mt-1.5 text-sm font-semibold text-slate-800">Skripsi</dd>
            </div>
          </dl>
        </div>
      </section>

      <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 px-6 py-5">
          <h2 class="text-lg font-bold text-slate-800">Detail Bimbingan</h2>
          <p class="mt-1 text-sm text-slate-500">Lengkapi waktu, tahapan, lokasi, tujuan, hasil, dan biaya bimbingan.</p>
        </div>
        <div class="grid grid-cols-1 gap-5 p-6 sm:grid-cols-2">
          <div>
            <label for="tanggal-bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Tanggal Bimbingan</label>
            <input id="tanggal-bimbingan" required type="datetime-local" name="tanggal_bimbingan" value="<?= $escape($dateValue) ?>" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
          </div>
          <div>
            <label for="tahapan-bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Tahapan</label>
            <?php if ($isEdit): ?>
              <input id="tahapan-bimbingan" required type="number" min="1" name="tahapan" value="<?= $escape($old['tahapan'] ?? $request['tahapan'] ?? '1') ?>" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
            <?php else: ?>
              <div class="rounded-lg border border-slate-200 bg-slate-50 px-4 py-2.5 text-sm font-semibold text-slate-700">
                Tahap <?= (int) ($nextTahapan ?? 1) ?> <span class="font-normal text-slate-500">(Otomatis)</span>
              </div>
            <?php endif; ?>
          </div>
          <div>
            <label for="lokasi-bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Lokasi Bimbingan</label>
            <input id="lokasi-bimbingan" required type="text" maxlength="255" name="lokasi" value="<?= $escape($old['lokasi'] ?? $request['lokasi'] ?? '') ?>" placeholder="Contoh: Ruang Dosen / Zoom Meeting" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
          </div>
          <div>
            <label for="biaya-bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Biaya (Rp)</label>
            <input id="biaya-bimbingan" type="number" step="0.01" min="0" name="biaya" value="<?= $escape(($old['biaya'] ?? $request['biaya'] ?? '0') !== '' ? ($old['biaya'] ?? $request['biaya'] ?? '0') : '0') ?>" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
          </div>
          <div class="sm:col-span-2">
            <label for="tujuan-bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Tujuan Bimbingan</label>
            <textarea id="tujuan-bimbingan" required rows="3" name="tujuan" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><?= $escape($old['tujuan'] ?? $request['tujuan'] ?? '') ?></textarea>
          </div>
          <div class="sm:col-span-2">
            <label for="hasil-bimbingan" class="mb-1.5 block text-sm font-semibold text-slate-700">Hasil Bimbingan</label>
            <textarea id="hasil-bimbingan" required rows="3" name="hasil" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"><?= $escape($old['hasil'] ?? $request['hasil'] ?? '') ?></textarea>
          </div>
          <?php if ($isEdit): ?>
            <div>
              <label for="status-select" class="mb-1.5 block text-sm font-semibold text-slate-700">Status Bimbingan</label>
              <select id="status-select" name="status" class="block w-full rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm text-slate-800 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20">
                <option value="pending" <?= $selectedStatus === 'pending' ? 'selected' : '' ?>>Pending</option>
                <option value="diterima" <?= $selectedStatus === 'diterima' ? 'selected' : '' ?>>Diterima</option>
              </select>
            </div>
          <?php endif; ?>
        </div>
        <div class="flex flex-col-reverse gap-3 border-t border-slate-100 px-6 py-4 sm:flex-row sm:justify-end">
          <a href="<?= BASE_URL . $bimbinganRoute ?>" class="inline-flex items-center justify-center rounded-lg border border-slate-300 bg-white px-5 py-2.5 text-sm font-semibold text-slate-700 transition hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-300">Batal</a>
          <button type="submit" class="inline-flex items-center justify-center rounded-lg bg-primary px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-primaryhover focus:outline-none focus:ring-2 focus:ring-primary/40">Simpan</button>
        </div>
      </section>
    </form>
  <?php endif; ?>
</main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
