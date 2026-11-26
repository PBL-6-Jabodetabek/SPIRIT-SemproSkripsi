<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE topik_dosen (
                id UUID NOT NULL,
                dosen_id UUID NOT NULL,
                tahun_akademik_id UUID NOT NULL,
                judul VARCHAR(255) NOT NULL,
                uraian TEXT NOT NULL,

                kuota_min INTEGER NOT NULL CHECK (kuota_min >= 1),
                kuota_max INTEGER NOT NULL CHECK (kuota_max >= kuota_min),

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_topik_dosen_dosen FOREIGN KEY (dosen_id) REFERENCES dosen (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_topik_dosen_tahun_akademik FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik (id)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            );

            CREATE INDEX idx_topik_dosen_tahun_dosen
                ON topik_dosen (tahun_akademik_id, dosen_id)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_topik_dosen_dosen
                ON topik_dosen (dosen_id)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS topik_dosen");
    }
};
