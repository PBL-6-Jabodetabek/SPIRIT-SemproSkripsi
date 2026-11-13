<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_type_pengajuan AS ENUM ( 'topik_dosen', 'topik_sendiri' );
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

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa (id),
                FOREIGN KEY (topik_dosen_id) REFERENCES topik_dosen (id),
                FOREIGN KEY (dosen_pembimbing_id) REFERENCES dosen (id),
                FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS tugas_akhir");
        $pdo->exec('DROP TYPE IF EXISTS enum_status_tugas_akhir');
        $pdo->exec('DROP TYPE IF EXISTS enum_type_pengajuan');
    }
};
