<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_type_tugas_akhir AS ENUM ( 'sempro', 'skripsi' );

            CREATE TABLE tugas_akhir (
                id UUID NOT NULL,
                
                jadwal_id UUID NOT NULL,
                mahasiswa_id UUID NOT NULL,
                topik_dosen_id UUID NOT NULL,

                judul VARCHAR(255) NOT NULL,
                type enum_type_tugas_akhir NOT NULL DEFAULT 'sempro',

                dosen_pembimbing_id UUID NOT NULL,
                tahun_akademik_id UUID NOT NULL,

                status VARCHAR(50) NOT NULL,
                sub_judul VARCHAR(255) NOT NULL,
                abstrak TEXT NOT NULL,
                studi_kasus TEXT NOT NULL,
                sumber_referensi JSONB NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (jadwal_id) REFERENCES jadwal (id),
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
        $pdo->exec('DROP TYPE IF EXISTS enum_type_tugas_akhir');
    }
};
