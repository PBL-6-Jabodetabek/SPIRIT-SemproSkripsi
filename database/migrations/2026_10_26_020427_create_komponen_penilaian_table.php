<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE komponen_penilaian (
                id UUID NOT NULL,
                rubrik_id UUID NOT NULL,
                nama VARCHAR(150) NOT NULL,
                bobot DOUBLE PRECISION NOT NULL CHECK (bobot >= 0),
                max_nilai NUMERIC(5,2) NOT NULL DEFAULT 0,
                min_nilai NUMERIC(5,2) NOT NULL DEFAULT 0,

                parameter_uji VARCHAR(150) DEFAULT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_komponen_penilaian_rubrik FOREIGN KEY (rubrik_id) REFERENCES rubrik (id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            );

            CREATE INDEX idx_komponen_penilaian_rubrik
                ON komponen_penilaian (rubrik_id)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS komponen_penilaian");
    }
};
