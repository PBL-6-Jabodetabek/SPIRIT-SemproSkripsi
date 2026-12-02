<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE nilai_skripsi (
                id UUID NOT NULL,
                penguji_id UUID NOT NULL,
                komponen_penilaian_id UUID NOT NULL,

                catatan TEXT DEFAULT NULL,
                komponen_nilai_skripsi JSONB NOT NULL,
                skor NUMERIC(5,2) NOT NULL CHECK (skor >= 0),
                skor_rata NUMERIC(5,2) NOT NULL CHECK (skor_Rata >= 0),

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_nilai_skripsi_penguji FOREIGN KEY (penguji_id) REFERENCES penguji (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_nilai_skripsi_komponen FOREIGN KEY (komponen_penilaian_id) REFERENCES komponen_penilaian (id)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            );

            CREATE UNIQUE INDEX uq_nilai_skripsi_penguji_komponen_active
                ON nilai_skripsi (penguji_id, komponen_penilaian_id)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_nilai_skripsi_komponen
                ON nilai_skripsi (komponen_penilaian_id)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS nilai_skripsi");
    }
};
