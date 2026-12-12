<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE pembimbing (
                id UUID NOT NULL,
                dosen_id UUID NOT NULL,
                mahasiswa_id UUID NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_pembimbing_dosen FOREIGN KEY (dosen_id) REFERENCES dosen (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_pembimbing_mahasiswa FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa (id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            );

            CREATE UNIQUE INDEX uq_pembimbing_dosen_mhs_active
                ON pembimbing (dosen_id, mahasiswa_id)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_pembimbing_mahasiswa_active
                ON pembimbing (mahasiswa_id)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS pembimbing");
    }
};
