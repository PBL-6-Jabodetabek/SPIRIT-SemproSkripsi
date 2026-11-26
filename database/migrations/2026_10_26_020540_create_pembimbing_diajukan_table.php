<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE status_pembimbing_diajukan AS ENUM ( 'diterima', 'pending', 'ditolak' );

            CREATE TABLE pembimbing_diajukan (
                id UUID NOT NULL,

                dosen_id UUID NOT NULL,
                mahasiswa_id UUID NOT NULL,
                tugas_akhir_id UUID NOT NULL,

                urutan INT NOT NULL CHECK (urutan >= 1),
                status status_pembimbing_diajukan NOT NULL DEFAULT 'pending',

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_pembimbing_diajukan_dosen FOREIGN KEY (dosen_id) REFERENCES dosen (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_pembimbing_diajukan_mahasiswa FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_pembimbing_diajukan_tugas_akhir FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            );

            CREATE UNIQUE INDEX uq_pembimbing_diajukan_ta_dosen_active
                ON pembimbing_diajukan (tugas_akhir_id, dosen_id)
                WHERE deleted_at IS NULL;

            CREATE UNIQUE INDEX uq_pembimbing_diajukan_ta_urutan_active
                ON pembimbing_diajukan (tugas_akhir_id, urutan)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_pembimbing_diajukan_dosen_status
                ON pembimbing_diajukan (dosen_id, status, urutan)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_pembimbing_diajukan_ta_status
                ON pembimbing_diajukan (tugas_akhir_id, status, urutan)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_pembimbing_diajukan_mahasiswa
                ON pembimbing_diajukan (mahasiswa_id)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS pembimbing_diajukan");
        $pdo->exec('DROP TYPE IF EXISTS status_pembimbing_diajukan');
    }
};
