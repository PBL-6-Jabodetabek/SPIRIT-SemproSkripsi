<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE rubrik (
                id UUID NOT NULL,
                tahun_akademik_id UUID NOT NULL,
                nama VARCHAR(150) NOT NULL,
                tipe TEXT NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS rubrik");
    }
};
