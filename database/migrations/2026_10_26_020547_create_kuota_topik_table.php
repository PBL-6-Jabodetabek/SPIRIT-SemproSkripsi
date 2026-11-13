<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE kuota_topik (
                id UUID NOT NULL,
                
                mahasiswa_id UUID NOT NULL,
                topik_dosen_id UUID NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa (id),
                FOREIGN KEY (topik_dosen_id) REFERENCES topik_dosen (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS kuota_topik");
    }
};
