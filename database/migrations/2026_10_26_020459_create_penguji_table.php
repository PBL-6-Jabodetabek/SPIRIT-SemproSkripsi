<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE penguji (
                id UUID NOT NULL,

                dosen_id UUID NOT NULL,

                peran VARCHAR(50) NOT NULL,
                kategori VARCHAR(10) NOT NULL CHECK (kategori IN ('sempro', 'skripsi')),
                tugas_akhir_id UUID NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_penguji_dosen FOREIGN KEY (dosen_id) REFERENCES dosen (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_penguji_tugas_akhir FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            );

            CREATE UNIQUE INDEX uq_penguji_ta_kategori_dosen_active
                ON penguji (tugas_akhir_id, kategori, dosen_id)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_penguji_dosen_kategori
                ON penguji (dosen_id, kategori)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS penguji");
    }
};
