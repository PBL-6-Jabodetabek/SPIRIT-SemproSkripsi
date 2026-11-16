<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

use Ramsey\Uuid\Uuid;

class DummyPenjadwalanSeeder extends Seeder
{
    public function run(PDO $pdo): void
    {
        // Allow this seeder to run on its own as well as through DatabaseSeeder.
        $this->callOnce([
            'ProdiSeeder',
            'DummyTahunAkademikSeeder',
            'DummyDosenSeeder',
            'DummyMahasiswaSeeder',
        ]);

        $ownsTransaction = !$pdo->inTransaction();
        if ($ownsTransaction) {
            $pdo->beginTransaction();
        }

        try {
        $studentStmt = $pdo->prepare("SELECT m.id FROM mahasiswa m JOIN users u ON u.id = m.user_id WHERE LOWER(u.email) = LOWER(?) AND u.role = 'mahasiswa' AND u.is_active = TRUE AND u.deleted_at IS NULL AND m.deleted_at IS NULL LIMIT 1");
        $studentStmt->execute(['bagas.wicaksono@student.spirit.ac.id']);
        $studentId = $studentStmt->fetchColumn();
        if (!$studentId) {
            throw new RuntimeException('Mahasiswa Bagas Wicaksono belum tersedia. Jalankan DummyMahasiswaSeeder.');
        }

        $chairStmt = $pdo->prepare("SELECT d.id FROM dosen d JOIN users u ON u.id = d.user_id WHERE LOWER(u.email) = LOWER(?) AND u.role = 'dosen' AND u.is_active = TRUE AND u.deleted_at IS NULL AND d.deleted_at IS NULL LIMIT 1");
        $chairStmt->execute(['hendra.kurniawan@spirit.ac.id']);
        $chairId = $chairStmt->fetchColumn();
        if (!$chairId) {
            throw new RuntimeException('Dosen Hendra Kurniawan belum tersedia. Jalankan DummyDosenSeeder.');
        }

        $otherExaminersStmt = $pdo->prepare("SELECT d.id FROM dosen d JOIN users u ON u.id = d.user_id WHERE d.id <> ? AND d.deleted_at IS NULL AND u.role = 'dosen' AND u.is_active = TRUE AND u.deleted_at IS NULL ORDER BY d.nama_lengkap ASC LIMIT 2");
        $otherExaminersStmt->execute([$chairId]);
        $otherExaminerIds = array_map('strval', $otherExaminersStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        if (count($otherExaminerIds) !== 2) {
            throw new RuntimeException('Seeder membutuhkan dua dosen aktif lain selain Hendra Kurniawan.');
        }
        $examinerIds = array_merge([(string) $chairId], $otherExaminerIds);

        $academicYearStmt = $pdo->query('SELECT id FROM tahun_akademik WHERE deleted_at IS NULL ORDER BY is_active DESC, tahun DESC, created_at DESC LIMIT 1');
        $academicYearId = $academicYearStmt ? $academicYearStmt->fetchColumn() : false;
        if (!$academicYearId) {
            throw new RuntimeException('Tahun akademik tidak ditemukan. Jalankan DummyTahunAkademikSeeder.');
        }

        $demoTitle = '[DEMO PENJADWALAN] Sistem Pemantauan Kualitas Layanan Akademik Berbasis Web';
        $taskStmt = $pdo->prepare('SELECT id FROM tugas_akhir WHERE mahasiswa_id = ? AND judul = ? ORDER BY created_at DESC LIMIT 1');
        $taskStmt->execute([$studentId, $demoTitle]);
        $taskId = $taskStmt->fetchColumn();

        if (!$taskId) {
            $taskId = Uuid::uuid4()->toString();
            $insertTask = $pdo->prepare("INSERT INTO tugas_akhir (id, mahasiswa_id, judul, type, dosen_pembimbing_id, tahun_akademik_id, status, sub_judul, abstrak, created_at) VALUES (?, ?, ?, 'topik_sendiri', NULL, ?, 'seminar_proposal', ?, ?, CURRENT_TIMESTAMP)");
            $insertTask->execute([
                $taskId,
                $studentId,
                $demoTitle,
                $academicYearId,
                'Evaluasi dan pemantauan kualitas layanan akademik secara berkala',
                'Data tugas akhir ini dibuat khusus sebagai fixture demo untuk alur penjadwalan seminar proposal.',
            ]);
        } else {
            $restoreTask = $pdo->prepare("UPDATE tugas_akhir SET tahun_akademik_id = ?, status = 'seminar_proposal', created_at = CURRENT_TIMESTAMP, deleted_at = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $restoreTask->execute([$academicYearId, $taskId]);
        }

        $demoLink = 'https://example.com/demo-seminar-bagas';
        $locationStmt = $pdo->prepare('SELECT id FROM lokasi WHERE link = ? ORDER BY id ASC LIMIT 1');
        $locationStmt->execute([$demoLink]);
        $locationId = $locationStmt->fetchColumn();
        if ($locationId) {
            $updateLocation = $pdo->prepare("UPDATE lokasi SET gedung = 'Daring', ruangan = 'Ruang Seminar Demo Bagas', jenis_pelaksanaan = 'daring', deleted_at = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $updateLocation->execute([$locationId]);
        } else {
            $pdo->exec('LOCK TABLE lokasi IN EXCLUSIVE MODE');
            $locationId = (int) $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM lokasi')->fetchColumn();
            $insertLocation = $pdo->prepare("INSERT INTO lokasi (id, gedung, ruangan, jenis_pelaksanaan, link, created_at) VALUES (?, 'Daring', 'Ruang Seminar Demo Bagas', 'daring', ?, CURRENT_TIMESTAMP)");
            $insertLocation->execute([$locationId, $demoLink]);
        }

        $timezone = new DateTimeZone('Asia/Jakarta');
        $scheduleDate = (new DateTimeImmutable('now', $timezone))->modify('+3 days')->format('Y-m-d');
        $scheduleStmt = $pdo->prepare("SELECT id FROM jadwal WHERE tugas_akhir_id = ? AND type = 'sempro' ORDER BY created_at DESC LIMIT 1");
        $scheduleStmt->execute([$taskId]);
        $scheduleId = $scheduleStmt->fetchColumn();
        if ($scheduleId) {
            $updateSchedule = $pdo->prepare("UPDATE jadwal SET lokasi_id = ?, status = TRUE, tahun_akademik_id = ?, tanggal = ?, waktu_mulai = '09:00', waktu_selesai = '10:30', deleted_at = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
            $updateSchedule->execute([$locationId, $academicYearId, $scheduleDate, $scheduleId]);
        } else {
            $scheduleId = Uuid::uuid4()->toString();
            $insertSchedule = $pdo->prepare("INSERT INTO jadwal (id, tugas_akhir_id, lokasi_id, status, type, tahun_akademik_id, tanggal, waktu_mulai, waktu_selesai, created_at) VALUES (?, ?, ?, TRUE, 'sempro', ?, ?, '09:00', '10:30', CURRENT_TIMESTAMP)");
            $insertSchedule->execute([$scheduleId, $taskId, $locationId, $academicYearId, $scheduleDate]);
        }

        $currentExaminerStmt = $pdo->prepare("SELECT dosen_id FROM penguji WHERE tugas_akhir_id = ? AND kategori = 'sempro' AND deleted_at IS NULL");
        $currentExaminerStmt->execute([$taskId]);
        $currentExaminerIds = array_map('strval', $currentExaminerStmt->fetchAll(PDO::FETCH_COLUMN) ?: []);
        $removedExaminerIds = array_values(array_diff($currentExaminerIds, $examinerIds));
        if ($removedExaminerIds) {
            $placeholders = implode(', ', array_fill(0, count($removedExaminerIds), '?'));
            $removeExaminers = $pdo->prepare("UPDATE penguji SET deleted_at = CURRENT_TIMESTAMP, updated_at = CURRENT_TIMESTAMP WHERE tugas_akhir_id = ? AND kategori = 'sempro' AND dosen_id IN ({$placeholders}) AND deleted_at IS NULL");
            $removeExaminers->execute(array_merge([$taskId], $removedExaminerIds));
        }

        $findExaminer = $pdo->prepare("SELECT id FROM penguji WHERE tugas_akhir_id = ? AND kategori = 'sempro' AND dosen_id = ? ORDER BY created_at DESC LIMIT 1");
        $insertExaminer = $pdo->prepare("INSERT INTO penguji (id, dosen_id, peran, kategori, tugas_akhir_id, created_at) VALUES (?, ?, ?, 'sempro', ?, CURRENT_TIMESTAMP)");
        $updateExaminer = $pdo->prepare("UPDATE penguji SET peran = ?, deleted_at = NULL, updated_at = CURRENT_TIMESTAMP WHERE id = ?");
        foreach ($examinerIds as $index => $examinerId) {
            $findExaminer->execute([$taskId, $examinerId]);
            $examinerRowId = $findExaminer->fetchColumn();
            $role = $index === 0 ? 'ketua' : 'anggota';
            if ($examinerRowId) {
                $updateExaminer->execute([$role, $examinerRowId]);
            } else {
                $insertExaminer->execute([Uuid::uuid4()->toString(), $examinerId, $role, $taskId]);
            }
        }

        if ($ownsTransaction) {
            $pdo->commit();
        }
        echo "\tDEMO | Jadwal Sempro Bagas Wicaksono, ketua penguji Hendra Kurniawan ({$scheduleDate} 09:00 WIB)\n";
        } catch (Throwable $e) {
            if ($ownsTransaction && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }
}
