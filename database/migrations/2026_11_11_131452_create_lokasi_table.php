<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_jenis_pelaksanaan AS ENUM ( 'daring', 'luring' );

            CREATE TABLE lokasi (
                id INT PRIMARY KEY,

                gedung VARCHAR(50) NOT NULL,
                ruangan VARCHAR(50) NOT NULL,
                jenis_pelaksanaan enum_jenis_pelaksanaan NOT NULL DEFAULT 'daring',
                link TEXT DEFAULT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL
            );

            CREATE INDEX idx_lokasi_jenis_gedung_ruangan
                ON lokasi (jenis_pelaksanaan, gedung, ruangan)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS lokasi");
        $pdo->exec('DROP TYPE IF EXISTS enum_jenis_pelaksanaan');
    }
};
