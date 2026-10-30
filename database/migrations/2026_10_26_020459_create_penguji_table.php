<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE penguji (
                id UUID NOT NULL,

                dosen_id UUID NOT NULL,

                peran VARCHAR(50) NOT NULL,
                kategori VARCHAR(10) NOT NULL,
                tugas_akhir_id UUID NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (dosen_id) REFERENCES dosen (id),
                FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS penguji");
    }
};
