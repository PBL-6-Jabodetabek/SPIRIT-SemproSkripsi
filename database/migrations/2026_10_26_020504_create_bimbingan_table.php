<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_status_bimbingan AS ENUM ( 'diterima', 'pending' );
            CREATE TYPE enum_type_bimbingan AS ENUM ( 'sempro', 'skripsi' );

            CREATE TABLE bimbingan (
                id UUID NOT NULL,
                
                pembimbing_id UUID NOT NULL,
                tugas_akhir_id UUID NOT NULL,
                tahun_akademik_id UUID NOT NULL,

                tahapan INTEGER NOT NULL CHECK (tahapan >= 1),
                status enum_status_bimbingan NOT NULL DEFAULT 'pending',
                tipe enum_type_bimbingan NOT NULL DEFAULT 'sempro',
                tanggal_bimbingan TIMESTAMP NOT NULL,

                lokasi VARCHAR(255) NOT NULL,
                tujuan TEXT NOT NULL,
                hasil TEXT NOT NULL,
                biaya NUMERIC(12, 2) NOT NULL DEFAULT 0,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_bimbingan_pembimbing FOREIGN KEY (pembimbing_id) REFERENCES pembimbing (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_bimbingan_tugas_akhir FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_bimbingan_tahun_akademik FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik (id)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            );

            CREATE INDEX idx_bimbingan_ta_tipe_status
                ON bimbingan (tugas_akhir_id, tipe, status)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_bimbingan_pembimbing_tipe
                ON bimbingan (pembimbing_id, tipe, status)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_bimbingan_tahun_akademik
                ON bimbingan (tahun_akademik_id)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_bimbingan_ta_tahapan
                ON bimbingan (tugas_akhir_id, tipe, tahapan, tanggal_bimbingan)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS bimbingan");
        $pdo->exec('DROP TYPE IF EXISTS enum_status_bimbingan');
        $pdo->exec('DROP TYPE IF EXISTS enum_type_bimbingan');
    }
};
