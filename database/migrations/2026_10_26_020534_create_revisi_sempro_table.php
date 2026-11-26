<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE revisi_sempro (
                id UUID NOT NULL,
                dosen_id UUID NOT NULL,
                tugas_akhir_id UUID NOT NULL,

                status BOOLEAN NOT NULL DEFAULT FALSE,
                catatan TEXT DEFAULT NULL,
                catatan_dosen TEXT DEFAULT NULL,
                deadline TIMESTAMP NOT NULL,
                file_path TEXT NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_revisi_sempro_dosen FOREIGN KEY (dosen_id) REFERENCES dosen (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_revisi_sempro_tugas_akhir FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            );

            CREATE INDEX idx_revisi_sempro_ta_created
                ON revisi_sempro (tugas_akhir_id, created_at DESC);

            CREATE INDEX idx_revisi_sempro_dosen_status
                ON revisi_sempro (dosen_id, status, created_at DESC);
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS revisi_sempro");
    }
};
