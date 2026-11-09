<?php
$page = 'bimbingan'; $title = ($title ?? 'Bimbingan Skripsi') . ' - SPIRIT Academic';
$bimbinganRoute = '/admin/skripsi/bimbingan';
require_once __DIR__ . '/../../layout/header.php';
$escape = static fn ($v): string => htmlspecialchars((string) ($v ?? ''), ENT_QUOTES, 'UTF-8');
$selectedTask = (string) ($old['tugas_akhir_id'] ?? $request['tugas_akhir_id'] ?? '');
$rawDate = (string) ($old['tanggal_input'] ?? $request['tanggal_bimbingan'] ?? '');
$dateValue = $rawDate !== '' ? date('Y-m-d\TH:i', strtotime($rawDate)) : date('Y-m-d\TH:i');
$action = BASE_URL . $bimbinganRoute . ($isEdit ? '/' . rawurlencode((string) $request['id']) . '/update' : '/store');
?>
<main class="mx-auto max-w-3xl space-y-5"><header><a class="text-sm text-blue-700 underline" href="<?= BASE_URL . $bimbinganRoute ?>">Kembali ke daftar</a><h1 class="mt-3 text-xl font-bold text-slate-800"><?= $escape($title) ?></h1></header>
<?php if (!empty($errors)): ?><div class="rounded-lg border border-red-200 bg-red-50 p-4 text-sm text-red-800"><ul class="list-inside list-disc"><?php foreach ($errors as $error): ?><li><?= $escape($error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post" action="<?= $action ?>" class="space-y-5 rounded-xl border border-slate-200 bg-white p-6"><?= Auth::csrfField() ?>
<label class="block text-sm font-semibold text-slate-700">Mahasiswa / Judul Penelitian / Dosen Pembimbing<select required name="tugas_akhir_id" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"><option value="">Pilih tugas akhir</option><?php foreach (($options['tasks'] ?? []) as $task): ?><option value="<?= $escape($task['id']) ?>" <?= $selectedTask === (string) $task['id'] ? 'selected' : '' ?>><?= $escape($task['mahasiswa_nama'] . ' (' . $task['nim'] . ') — ' . $task['judul'] . ' — ' . trim(($task['gelar_depan'] ? $task['gelar_depan'] . ' ' : '') . $task['dosen_nama'] . ($task['gelar_belakang'] ? ', ' . $task['gelar_belakang'] : ''))) ?></option><?php endforeach; ?></select></label>
<label class="block text-sm font-semibold text-slate-700">Tanggal Bimbingan<input required type="datetime-local" name="tanggal_bimbingan" value="<?= $escape($dateValue) ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"></label>
<label class="block text-sm font-semibold text-slate-700">Tahapan<input required type="number" min="1" name="tahapan" value="<?= $escape($old['tahapan'] ?? $request['tahapan'] ?? '1') ?>" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"></label>
<label class="block text-sm font-semibold text-slate-700">Topik Bimbingan<textarea required maxlength="255" rows="4" name="topik_bimbingan" class="mt-1.5 w-full rounded-lg border border-slate-300 px-3 py-2.5 text-sm"><?= $escape($old['topik_bimbingan'] ?? $request['topik_bimbingan'] ?? '') ?></textarea></label>
<div class="flex justify-end gap-3 border-t pt-4"><a href="<?= BASE_URL . $bimbinganRoute ?>" class="rounded-lg border px-4 py-2 text-sm">Batal</a><button class="rounded-lg bg-primary px-4 py-2 text-sm font-semibold text-white">Simpan</button></div></form></main>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
