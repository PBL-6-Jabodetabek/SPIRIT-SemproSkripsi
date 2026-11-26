<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec('
            CREATE TABLE dosen (
                id UUID NOT NULL,
                nip VARCHAR(20) NOT NULL,
                nidn VARCHAR(20) NOT NULL,
                nama_lengkap VARCHAR(150) NOT NULL,
                gelar_depan VARCHAR(50) DEFAULT NULL,
                gelar_belakang VARCHAR(50) DEFAULT NULL,
                peminatan TEXT DEFAULT NULL,

                prodi_id UUID NOT NULL,
                user_id UUID NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_dosen_prodi FOREIGN KEY (prodi_id) REFERENCES prodi (id)
                    ON UPDATE CASCADE ON DELETE RESTRICT,
                CONSTRAINT fk_dosen_user FOREIGN KEY (user_id) REFERENCES users (id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            );

            CREATE UNIQUE INDEX uq_dosen_nip_active
                ON dosen (nip)
                WHERE deleted_at IS NULL;

            CREATE UNIQUE INDEX uq_dosen_nidn_active
                ON dosen (nidn)
                WHERE deleted_at IS NULL;

            CREATE UNIQUE INDEX uq_dosen_user_active
                ON dosen (user_id)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_dosen_prodi_active
                ON dosen (prodi_id)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_dosen_nama_active
                ON dosen (nama_lengkap)
                WHERE deleted_at IS NULL;
        ');
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS dosen');
    }
};
