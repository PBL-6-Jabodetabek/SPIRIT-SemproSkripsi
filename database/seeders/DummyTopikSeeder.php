<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

use Ramsey\Uuid\Uuid;

class DummyTopikSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * Menambahkan 5 data dummy topik dosen yang terhubung dengan dosen dan tahun akademik.
     */
    public function run(PDO $pdo): void
    {
        // 1. Pastikan dependensi Tahun Akademik dan Dosen sudah tersedia
        $this->callOnce('DummyTahunAkademikSeeder');
        $this->callOnce('UserSeeder');

        // 2. Ambil tahun akademik aktif (atau tahun akademik terbaru)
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

        // 3. Ambil daftar ID dosen aktif
        $dosenStmt = $pdo->query('
            SELECT id, nama_lengkap FROM dosen 
            WHERE deleted_at IS NULL 
            ORDER BY created_at ASC 
            LIMIT 10
        ');
        $dosens = $dosenStmt ? $dosenStmt->fetchAll(PDO::FETCH_ASSOC) : [];

        if (empty($dosens)) {
            throw new RuntimeException('Data dosen tidak ditemukan. Jalankan DummyDosenSeeder atau UserSeeder terlebih dahulu.');
        }

        // 4. Daftar 5 topik dummy
        $topikList = [
            [
                'judul'     => 'Rancang Bangun Sistem Informasi Manajemen Skripsi dan Seminar Proposal Berbasis Web',
                'uraian'    => 'Pengembangan platform manajemen terpadu proses pendaftaran judul, bimbingan berkala, verifikasi berkas administrasi, dan penjadwalan sidang sempro dan skripsi secara transparan dan akuntabel.',
                'kuota_min' => 1,
                'kuota_max' => 3,
            ],
            [
                'judul'     => 'Penerapan Deep Learning dengan Arsitektur YOLOv8 untuk Deteksi Kerusakan Permukaan Jalan Raya',
                'uraian'    => 'Penelitian visi komputer untuk mengenali, mengklasifikasikan jenis cacat (lubang, retakan buaya, retak memanjang), serta mengestimasi tingkat keparahan jalan raya secara real-time.',
                'kuota_min' => 1,
                'kuota_max' => 2,
            ],
            [
                'judul'     => 'Analisis Sentimen Terhadap Layanan Publik Menggunakan Model IndoBERT Berbasis Transfer Learning',
                'uraian'    => 'Implementasi pemrosesan bahasa alami (NLP) untuk menganalisis opini masyarakat pada media sosial dan portal aspirasi guna mendukung pengambilan keputusan kebijakan publik.',
                'kuota_min' => 1,
                'kuota_max' => 2,
            ],
            [
                'judul'     => 'Otomasi Pengelompokan Dokumen Akademik Tugas Akhir Menggunakan TF-IDF dan K-Means Clustering',
                'uraian'    => 'Sistem temu kembali informasi cerdas yang mengekstraksi kata kunci dan mengelompokkan repositori karya ilmiah mahasiswa berdasarkan kemiripan konten semantik.',
                'kuota_min' => 1,
                'kuota_max' => 3,
            ],
            [
                'judul'     => 'Pengembangan Media Pembelajaran Interaktif Anatomi Manusia 3D Berbasis Markerless Augmented Reality',
                'uraian'    => 'Pembangunan aplikasi edukasi mobile interaktif yang memproyeksikan struktur organ tubuh manusia tiga dimensi secara presisi untuk meningkatkan efektivitas pemahaman materi perkuliahan.',
                'kuota_min' => 1,
                'kuota_max' => 2,
            ],
        ];

        $totalDosen = count($dosens);

        foreach ($topikList as $index => $topik) {
            // Distribusikan topik ke dosen yang berbeda
            $dosen = $dosens[$index % $totalDosen];
            $dosenId = $dosen['id'];

            // Cek apakah topik dengan judul yang sama sudah ada
            $checkStmt = $pdo->prepare('
                SELECT id FROM topik_dosen 
                WHERE judul = ? AND deleted_at IS NULL 
                LIMIT 1
            ');
            $checkStmt->execute([$topik['judul']]);
            $existingId = $checkStmt->fetchColumn();

            if ($existingId) {
                // Perbarui relasi dan kuota jika sudah ada
                $updateStmt = $pdo->prepare('
                    UPDATE topik_dosen 
                    SET dosen_id = ?, tahun_akademik_id = ?, uraian = ?, kuota_min = ?, kuota_max = ?, updated_at = CURRENT_TIMESTAMP
                    WHERE id = ?
                ');
                $updateStmt->execute([
                    $dosenId,
                    $tahunAkademikId,
                    $topik['uraian'],
                    $topik['kuota_min'],
                    $topik['kuota_max'],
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
                    $topik['judul'],
                    $topik['uraian'],
                    $topik['kuota_min'],
                    $topik['kuota_max'],
                ]);
            }
        }
    }
}

