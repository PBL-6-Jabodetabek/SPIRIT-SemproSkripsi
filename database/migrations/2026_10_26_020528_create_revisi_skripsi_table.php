<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE revisi_skripsi (
                id UUID NOT NULL,
                tugas_akhir_id UUID NOT NULL,
                dosen_id UUID NOT NULL,
                status BOOLEAN NOT NULL,
                catatan TEXT NOT NULL,
                deadline TIMESTAMP NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                type TEXT NOT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id),
                FOREIGN KEY (dosen_id) REFERENCES dosen (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS revisi_skripsi");
    }
};
