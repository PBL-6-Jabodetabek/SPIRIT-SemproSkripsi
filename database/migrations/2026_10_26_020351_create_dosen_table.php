<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec('
            CREATE TABLE dosen (
                id UUID NOT NULL,
                nip VARCHAR(20) NOT NULL UNIQUE,
                nidn VARCHAR(20) NOT NULL UNIQUE,
                nama_lengkap VARCHAR(150) NOT NULL,
                gelar_depan VARCHAR(50) DEFAULT NULL,
                gelar_belakang VARCHAR(50) DEFAULT NULL,
                peminatan TEXT DEFAULT NULL,
                
                prodi_id UUID NOT NULL,
                user_id UUID NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                FOREIGN KEY (prodi_id) REFERENCES prodi (id),
                FOREIGN KEY (user_id) REFERENCES users (id)
            );
        ');
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS dosen');
    }
};
