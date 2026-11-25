<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE komponen_penilaian (
                id UUID NOT NULL,
                rubrik_id UUID NOT NULL,
                nama VARCHAR(150) NOT NULL,
                bobot DOUBLE PRECISION NOT NULL,
                max_nilai INTEGER NOT NULL,
                
                parameter_uji VARCHAR(150) DEFAULT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (rubrik_id) REFERENCES rubrik (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS komponen_penilaian");
    }
};
