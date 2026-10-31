<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE status_bimbingan AS ENUM ( 'diterima', 'pending', 'ditolak' );
            CREATE TYPE enum_type_bimbingan AS ENUM ( 'sempro', 'skripsi' );

            CREATE TABLE bimbingan (
                id UUID NOT NULL,
                
                pembimbing_id UUID NOT NULL,
                tugas_akhir_id UUID NOT NULL,
                tahun_akademik_id UUID NOT NULL,

                tahapan INTEGER NOT NULL,
                status status_bimbingan NOT NULL DEFAULT 'pending',
                tipe enum_type_bimbingan NOT NULL DEFAULT 'sempro',
                tanggal_bimbingan TIMESTAMP NOT NULL,
                topik_bimbingan VARCHAR(255) NOT NULL,
                catatan TEXT DEFAULT NULL,
                file_lampiran TEXT NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (pembimbing_id) REFERENCES pembimbing (id),
                FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id),
                FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS bimbingan");
        $pdo->exec('DROP TYPE IF EXISTS status_bimbingan');
        $pdo->exec('DROP TYPE IF EXISTS enum_type_bimbingan');
    }
};
