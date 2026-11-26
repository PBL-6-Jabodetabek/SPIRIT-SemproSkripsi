<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec('
            CREATE TABLE mahasiswa (
                id UUID NOT NULL,

                user_id UUID NOT NULL,
                prodi_id UUID NOT NULL,
                kelompok_id UUID DEFAULT NULL,

                nim VARCHAR(20) NOT NULL,
                nama_lengkap VARCHAR(150) NOT NULL,
                kelas VARCHAR(20) NOT NULL,
                angkatan VARCHAR(20) NOT NULL,
                sertifikat JSONB DEFAULT NULL,
                alamat TEXT DEFAULT NULL,
                no_telp VARCHAR(20) DEFAULT NULL,

                foto_profile VARCHAR(255) DEFAULT NULL,

                nama_ortu VARCHAR(150) NOT NULL,
                no_telp_ortu VARCHAR(20) NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_mahasiswa_user FOREIGN KEY (user_id) REFERENCES users (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_mahasiswa_prodi FOREIGN KEY (prodi_id) REFERENCES prodi (id)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            );

            CREATE UNIQUE INDEX uq_mahasiswa_nim_active
                ON mahasiswa (nim)
                WHERE deleted_at IS NULL;

            CREATE UNIQUE INDEX uq_mahasiswa_user_active
                ON mahasiswa (user_id)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_mahasiswa_prodi_active
                ON mahasiswa (prodi_id)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_mahasiswa_kelompok_active
                ON mahasiswa (kelompok_id)
                WHERE kelompok_id IS NOT NULL AND deleted_at IS NULL;

            CREATE INDEX idx_mahasiswa_nama_active
                ON mahasiswa (nama_lengkap)
                WHERE deleted_at IS NULL;
        ');
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS mahasiswa");
    }
};
