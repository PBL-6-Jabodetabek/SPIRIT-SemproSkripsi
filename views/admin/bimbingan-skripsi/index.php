<?php
$page = 'bimbingan';
$title = 'Manajemen Bimbingan Skripsi - SPIRIT Academic';
$bimbinganRoute = '/admin/skripsi/bimbingan';
require_once __DIR__ . '/../../layout/header.php';
$requests = is_array($requests ?? null) ? $requests : [];
$escape = static fn ($value): string => htmlspecialchars((string) ($value ?? ''), ENT_QUOTES, 'UTF-8');
?>
<main>
  <header>
    <div><h1>Manajemen Bimbingan Skripsi</h1><span>Data bimbingan mahasiswa</span></div>
    <div><span>Total Data: <strong id="total-data"><?= count($requests) ?></strong></span><a href="<?= BASE_URL . $bimbinganRoute ?>/create">Tambah Bimbingan</a></div>
  </header>
  <?php foreach (['success' => 'emerald', 'error' => 'red'] as $key => $color): if (!empty($$key)): ?><div><?= $escape($$key) ?></div><?php endif; endforeach; ?>
  <form method="get"><label for="bimbingan-search">Cari mahasiswa atau dosen</label><input id="bimbingan-search" type="search" placeholder="Cari mahasiswa atau dosen..."><input type="date" name="tanggal" value="<?= $escape($filters['tanggal'] ?? '') ?>"><input type="number" min="1" name="tahapan" value="<?= $escape($filters['tahapan'] ?? '') ?>" placeholder="Tahapan"><div><button>Filter</button><a href="<?= BASE_URL . $bimbinganRoute ?>">Reset</a></div></form>
  <section aria-label="Daftar bimbingan Skripsi"><div><table><thead><tr><th>No</th><th>Mahasiswa</th><th>Kelas</th><th>Judul Penelitian</th><th>Topik Bimbingan</th><th>Tanggal</th><th>Tahapan</th><th>Dosen Pembimbing</th><th>Status</th><th>Aksi</th></tr></thead><tbody id="bimbingan-rows">
  <?php foreach ($requests as $index => $row): $status = (string) ($row['status'] ?? 'pending'); $dosen = trim(($row['gelar_depan'] ? $row['gelar_depan'] . ' ' : '') . ($row['dosen_nama'] ?? '') . (!empty($row['gelar_belakang']) ? ', ' . $row['gelar_belakang'] : '')); $search = implode(' ', [$row['mahasiswa_nama'] ?? '', $row['nim'] ?? '', $row['dosen_nama'] ?? '', $row['judul_penelitian'] ?? '', $row['topik_bimbingan'] ?? '']); ?>
  <tr data-bimbingan-row data-search="<?= $escape($search) ?>"><td data-row-number><?= $index + 1 ?></td><td><p><?= $escape($row['mahasiswa_nama']) ?></p><p>NIM <?= $escape($row['nim']) ?></p></td><td><?= $escape($row['kelas']) ?></td><td><?= $escape($row['judul_penelitian']) ?></td><td><?= $escape($row['topik_bimbingan']) ?></td><td><?= $escape($row['tanggal_bimbingan']) ?></td><td><span>Skripsi · <?= $escape($row['tahapan']) ?></span></td><td><?= $escape($dosen) ?></td><td><span><?= $escape(ucfirst($status)) ?></span></td><td><a href="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($row['id']) ?>">Detail</a> | <a href="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($row['id']) ?>/edit">Edit</a> | <form method="post" action="<?= BASE_URL . $bimbinganRoute . '/' . rawurlencode($row['id']) ?>/delete" onsubmit="return confirm('Hapus bimbingan ini?')"><?= Auth::csrfField() ?><button type="submit">Hapus</button></form></td></tr>
  <?php endforeach; ?><tr id="empty-row"<?= $requests ? ' hidden' : '' ?>><td colspan="10">Tidak ada data bimbingan yang ditemukan.</td></tr></tbody></table></div>
  <footer><p id="pagination-info"></p><nav aria-label="Navigasi halaman"><button id="page-prev" type="button">Sebelumnya</button><span id="page-number"></span><button id="page-next" type="button">Selanjutnya</button></nav></footer></section>
</main>
<script>
(() => { const body=document.getElementById('bimbingan-rows'), search=document.getElementById('bimbingan-search'), empty=document.getElementById('empty-row'), info=document.getElementById('pagination-info'), pageLabel=document.getElementById('page-number'), prev=document.getElementById('page-prev'), next=document.getElementById('page-next'); const rows=Array.from(body.querySelectorAll('[data-bimbingan-row]')); const perPage=10; let page=1; const render=()=>{const q=search.value.trim().toLocaleLowerCase('id'), matches=rows.filter(r=>(r.dataset.search||'').toLocaleLowerCase('id').includes(q)), pages=Math.max(1,Math.ceil(matches.length/perPage)); page=Math.min(page,pages); const start=(page-1)*perPage; rows.forEach(r=>r.hidden=true); matches.slice(start,start+perPage).forEach((r,i)=>{r.hidden=false;r.querySelector('[data-row-number]').textContent=String(start+i+1)});empty.hidden=matches.length>0;info.textContent=matches.length?`Menampilkan ${start+1}–${Math.min(start+perPage,matches.length)} dari ${matches.length} bimbingan`:'Menampilkan 0 bimbingan';pageLabel.textContent=`${page} / ${pages}`;prev.disabled=page<=1;next.disabled=page>=pages};search.addEventListener('input',()=>{page=1;render()});prev.addEventListener('click',()=>{page--;render()});next.addEventListener('click',()=>{page++;render()});render()})();
</script>
<?php require_once __DIR__ . '/../../layout/footer.php'; ?>
