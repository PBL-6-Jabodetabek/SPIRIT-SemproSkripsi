<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE topik_dosen (
                id UUID NOT NULL,
                dosen_id UUID NOT NULL,
                tahun_akademik_id UUID NOT NULL,
                judul VARCHAR(255) NOT NULL,
                uraian TEXT NOT NULL,
                kuota_min INTEGER NOT NULL,
                kuota_max INTEGER NOT NULL,
                status BOOLEAN NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                FOREIGN KEY (dosen_id) REFERENCES dosen (id),
                FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS topik_dosen");
    }
};
