<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_type_pengajuan AS ENUM ( 'topik_dosen', 'topik_sendiri' );

            CREATE TYPE enum_type_tugas_akhir_approval_status AS ENUM ( 'belum_diajukan', 'menunggu', 'disetujui', 'ditolak' );

            CREATE TYPE enum_status_tugas_akhir AS ENUM (
                'pengajuan_judul',
                'bimbingan_proposal',
                'pengajuan_seminar',
                'seminar_ditolak',
                'seminar_proposal',
                'revisi_proposal',
                'bimbingan_skripsi',
                'sidang_skripsi',
                'revisi_skripsi',
                'lulus',
                'tidak_lulus'
            );

            CREATE TABLE tugas_akhir (
                id UUID NOT NULL,
                
                mahasiswa_id UUID NOT NULL,
                topik_dosen_id UUID DEFAULT NULL,

                judul VARCHAR(255) NOT NULL,
                type enum_type_pengajuan NOT NULL DEFAULT 'topik_sendiri',

                dosen_pembimbing_id UUID DEFAULT NULL,
                tahun_akademik_id UUID NOT NULL,

                status enum_status_tugas_akhir NOT NULL DEFAULT 'pengajuan_judul',
                sub_judul VARCHAR(255) NOT NULL,
                abstrak TEXT NOT NULL,
                sumber_referensi JSONB DEFAULT NULL,
                
                draft_proposal VARCHAR(255) DEFAULT NULL,
                draft_proposal_updated_at TIMESTAMP DEFAULT NULL

                sempro_approval_status enum_type_tugas_akhir_approval_status NOT NULL DEFAULT 'belum_diajukan',
                sempro_approval_note TEXT DEFAULT NULL,
                sempro_registered_at TIMESTAMP DEFAULT NULL,
                sempro_rejection_count INTEGER NOT NULL DEFAULT 0,
                sempro_last_rejected_at TIMESTAMP DEFAULT NULL,
                
                skripsi_approval_status enum_type_tugas_akhir_approval_status NOT NULL DEFAULT 'belum_diajukan',
                skripsi_approval_note TEXT DEFAULT NULL,
                skripsi_registered_at TIMESTAMP DEFAULT NULL,
                skripsi_rejection_count INTEGER NOT NULL DEFAULT 0,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_tugas_akhir_mahasiswa FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_tugas_akhir_topik_dosen FOREIGN KEY (topik_dosen_id) REFERENCES topik_dosen (id)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_tugas_akhir_dosen_pembimbing FOREIGN KEY (dosen_pembimbing_id) REFERENCES dosen (id)
                    ON UPDATE CASCADE ON DELETE SET NULL,
                CONSTRAINT fk_tugas_akhir_tahun_akademik FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik (id)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            );

            CREATE INDEX idx_tugas_akhir_mahasiswa
                ON tugas_akhir (mahasiswa_id, created_at DESC)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_tugas_akhir_dosen_status
                ON tugas_akhir (dosen_pembimbing_id, status)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_tugas_akhir_status_tahun
                ON tugas_akhir (status, tahun_akademik_id)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_tugas_akhir_topik
                ON tugas_akhir (topik_dosen_id)
                WHERE topik_dosen_id IS NOT NULL AND deleted_at IS NULL;

            CREATE INDEX idx_tugas_akhir_created_judul
                ON tugas_akhir (created_at DESC, judul ASC)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS tugas_akhir");
        $pdo->exec('DROP TYPE IF EXISTS enum_status_tugas_akhir');
        $pdo->exec('DROP TYPE IF EXISTS enum_type_pengajuan');
        $pdo->exec('DROP TYPE IF EXISTS enum_type_tugas_akhir_approval_status');
    }
};
