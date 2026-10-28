<?php
/**
 * View Form Program Studi (Create & Edit)
 * Murni HTML dan PHP tanpa CSS / style sedikitpun sesuai instruksi pengguna.
 */

$isEdit = !empty($isEdit);
$valKodeProdi = $old['kode_prodi'] ?? ($isEdit ? ($prodi['kode_prodi'] ?? '') : '');
$valNamaProdi = $old['nama_prodi'] ?? ($isEdit ? ($prodi['nama_prodi'] ?? '') : '');
$valJenjang   = $old['jenjang'] ?? ($isEdit ? ($prodi['jenjang'] ?? 'D4') : 'D4');

$jenjangOptions = [
    'D1' => 'D1 - Diploma 1',
    'D2' => 'D2 - Diploma 2',
    'D3' => 'D3 - Diploma 3',
    'D4' => 'D4 - Sarjana Terapan',
    'S1' => 'S1 - Sarjana',
    'S2' => 'S2 - Magister',
    'S3' => 'S3 - Doktor',
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title><?= $isEdit ? 'Edit Program Studi' : 'Tambah Program Studi Baru' ?></title>
</head>
<body>

    <h1><?= $isEdit ? 'Edit Program Studi' : 'Tambah Program Studi Baru' ?></h1>

    <p>
        <a href="<?= BASE_URL ?>/admin/prodi">&laquo; Kembali ke Daftar Program Studi</a> | 
        <a href="<?= BASE_URL ?>/dashboard">Ke Dashboard</a>
    </p>

    <hr>

    <?php if (!empty($errors)): ?>
        <p><strong>Terjadi Kesalahan:</strong></p>
        <ul>
            <?php foreach ($errors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
            <?php endforeach; ?>
        </ul>
        <hr>
    <?php endif; ?>

    <form action="<?= $isEdit ? BASE_URL . '/admin/prodi/' . $prodi['id'] . '/update' : BASE_URL . '/admin/prodi/store' ?>" method="POST">

        <fieldset>
            <legend>Data Program Studi</legend>

            <p>
                <label for="kode_prodi">Kode Program Studi:</label><br>
                <input type="text" id="kode_prodi" name="kode_prodi" value="<?= htmlspecialchars($valKodeProdi) ?>" maxlength="10" placeholder="Misal: TI, TMD, RKS" required>
                <br>
                <small>*Maksimal 10 karakter, harus unik (contoh: TI, TMD, TMJ, RKS, TKJ).</small>
            </p>

            <p>
                <label for="nama_prodi">Nama Program Studi:</label><br>
                <input type="text" id="nama_prodi" name="nama_prodi" value="<?= htmlspecialchars($valNamaProdi) ?>" maxlength="100" size="50" placeholder="Misal: Teknik Informatika" required>
                <br>
                <small>*Maksimal 100 karakter.</small>
            </p>

            <p>
                <label for="jenjang">Jenjang Pendidikan:</label><br>
                <select id="jenjang" name="jenjang" required>
                    <option value="">-- Pilih Jenjang --</option>
                    <?php foreach ($jenjangOptions as $key => $label): ?>
                        <option value="<?= $key ?>" <?= strtoupper($valJenjang) === $key ? 'selected' : '' ?>>
                            <?= htmlspecialchars($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <br>
                <small>*Pilih jenjang pendidikan yang sesuai (D1 - S3).</small>
            </p>

        </fieldset>

        <br>

        <button type="submit"><?= $isEdit ? 'Perbarui Data' : 'Simpan Data' ?></button>
        <a href="<?= BASE_URL ?>/admin/prodi">Batal</a>

    </form>

    <hr>
    <p>
        <small>SPIRIT - Sistem Pengelolaan Skripsi &amp; Seminar Proposal</small>
    </p>

</body>
</html>

