<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_semester AS ENUM ( 'ganjil', 'genap' );

            CREATE TABLE tahun_akademik (
                id UUID NOT NULL,
                tahun INTEGER NOT NULL,
                semester enum_semester NOT NULL DEFAULT 'genap',
                is_active BOOLEAN NOT NULL DEFAULT TRUE,

                open_sempro TIMESTAMP DEFAULT NULL,
                close_sempro TIMESTAMP DEFAULT NULL,
                open_skripsi TIMESTAMP DEFAULT NULL,
                close_skripsi TIMESTAMP DEFAULT NULL,
                
                min_sempro INTEGER DEFAULT NULL,
                min_skripsi FLOAT DEFAULT NULL,
                
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS tahun_akademik");
        $pdo->exec('DROP TYPE IF EXISTS enum_semester');
    }
};
