<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec('
            CREATE TABLE log_tugas_akhir (
                id UUID NOT NULL,

                tugas_akhir_id UUID NOT NULL,
                user_id UUID NOT NULL,

                tipe VARCHAR(10) NOT NULL,
                aktivitas VARCHAR(100) NOT NULL,
                status_lama VARCHAR(50) NOT NULL,
                status_baru VARCHAR(50) NOT NULL,
                keterangan TEXT DEFAULT NULL,
                
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id),
                FOREIGN KEY (user_id) REFERENCES users (id)
            );
        ');
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS log_tugas_akhir");
    }
};
