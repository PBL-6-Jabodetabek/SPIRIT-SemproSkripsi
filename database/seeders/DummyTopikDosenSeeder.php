<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

require_once dirname(__DIR__, 2) . '/vendor/autoload.php';

use Ramsey\Uuid\Uuid;

class DummyTopikDosenSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Menambahkan 3 data dummy topik dosen (masing-masing dosen memiliki 1 topik).
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public function run(PDO $pdo): void
    {
        // 1. Ambil tahun akademik aktif
        $taStmt = $pdo->prepare('
            SELECT id FROM tahun_akademik 
            WHERE is_active = TRUE AND deleted_at IS NULL 
            LIMIT 1
        ');
        $taStmt->execute();
        $tahunAkademikId = $taStmt->fetchColumn();

        if (!$tahunAkademikId) {
            $fallbackTaStmt = $pdo->query('
                SELECT id FROM tahun_akademik 
                WHERE deleted_at IS NULL 
                ORDER BY tahun DESC, semester ASC 
                LIMIT 1
            ');
            $tahunAkademikId = $fallbackTaStmt ? $fallbackTaStmt->fetchColumn() : null;
        }

        if (!$tahunAkademikId) {
            throw new RuntimeException('Tahun akademik tidak ditemukan. Jalankan DummyTahunAkademikSeeder terlebih dahulu.');
        }

        // 2. Definisi 3 topik yang dipetakan ke NIP masing-masing dosen
        $topiks = [
            [
                'nip'       => '197503122000121001', // Dr. Eng. Bambang Wahyudi, S.T., M.T.
                'judul'     => 'Rancang Bangun Sistem Informasi Manajemen Skripsi dan Seminar Proposal Berbasis Web',
                'uraian'    => 'Pengembangan platform manajemen terpadu proses pendaftaran judul, bimbingan berkala, verifikasi berkas administrasi, dan penjadwalan sidang sempro dan skripsi secara transparan dan akuntabel.',
                'kuota_min' => 1,
                'kuota_max' => 3,
            ],
            [
                'nip'       => '198205142006042002', // Siti Nurhaliza, S.Kom., M.Cs.
                'judul'     => 'Penerapan Deep Learning dengan Arsitektur YOLOv8 untuk Deteksi Kerusakan Permukaan Jalan Raya',
                'uraian'    => 'Penelitian visi komputer untuk mengenali, mengklasifikasikan jenis cacat (lubang, retakan buaya, retak memanjang), serta mengestimasi tingkat keparahan jalan raya secara real-time.',
                'kuota_min' => 1,
                'kuota_max' => 2,
            ],
            [
                'nip'       => '197908202005011003', // Hendra Kurniawan, S.T., M.Kom.
                'judul'     => 'Pengembangan Media Pembelajaran Interaktif Anatomi Manusia 3D Berbasis Markerless Augmented Reality',
                'uraian'    => 'Pembangunan aplikasi edukasi mobile interaktif yang memproyeksikan struktur organ tubuh manusia tiga dimensi secara presisi untuk meningkatkan efektivitas pemahaman materi perkuliahan.',
                'kuota_min' => 1,
                'kuota_max' => 2,
            ],
        ];

        foreach ($topiks as $t) {
            // Cari dosen berdasarkan NIP
            $dosenStmt = $pdo->prepare('SELECT id FROM dosen WHERE nip = ? AND deleted_at IS NULL LIMIT 1');
            $dosenStmt->execute([$t['nip']]);
            $dosenId = $dosenStmt->fetchColumn();

            if (!$dosenId) {
                // Fallback cari dosen pertama jika NIP spesifik tidak ditemukan
                $dosenId = $pdo->query('SELECT id FROM dosen WHERE deleted_at IS NULL LIMIT 1')->fetchColumn();
            }

            if (!$dosenId) {
                throw new RuntimeException('Data dosen tidak ditemukan. Jalankan DummyDosenSeeder terlebih dahulu.');
            }

            // Cek apakah topik dengan judul yang sama sudah ada
            $checkStmt = $pdo->prepare('
                SELECT id FROM topik_dosen 
                WHERE judul = ? AND deleted_at IS NULL 
                LIMIT 1
            ');
            $checkStmt->execute([$t['judul']]);
            $existingId = $checkStmt->fetchColumn();

            if ($existingId) {
                $updateStmt = $pdo->prepare('
                    UPDATE topik_dosen 
                    SET dosen_id = ?, tahun_akademik_id = ?, uraian = ?, kuota_min = ?, kuota_max = ?, updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ');
                $updateStmt->execute([
                    $dosenId,
                    $tahunAkademikId,
                    $t['uraian'],
                    $t['kuota_min'],
                    $t['kuota_max'],
                    $existingId,
                ]);
            } else {
                $id = Uuid::uuid4()->toString();
                $insertStmt = $pdo->prepare('
                    INSERT INTO topik_dosen (id, dosen_id, tahun_akademik_id, judul, uraian, kuota_min, kuota_max, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, CURRENT_TIMESTAMP)
                ');
                $insertStmt->execute([
                    $id,
                    $dosenId,
                    $tahunAkademikId,
                    $t['judul'],
                    $t['uraian'],
                    $t['kuota_min'],
                    $t['kuota_max'],
                ]);
            }
        }
    }
}
