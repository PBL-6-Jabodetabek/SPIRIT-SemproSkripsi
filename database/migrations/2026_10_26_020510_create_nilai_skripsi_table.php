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
                skor NUMERIC(5,2) NOT NULL,
                
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (penguji_id) REFERENCES penguji (id),
                FOREIGN KEY (komponen_penilaian_id) REFERENCES komponen_penilaian (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS nilai_skripsi");
    }
};
