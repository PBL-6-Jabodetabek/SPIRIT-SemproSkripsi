<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE status_pembimbing_diajukan AS ENUM ( 'diterima', 'pending', 'ditolak' );

            CREATE TABLE pembimbing_diajukan (
                id UUID NOT NULL,
                
                dosen_id UUID NOT NULL,
                mahasiswa_id UUID NOT NULL,
                tugas_akhir_id UUID NOT NULL,

                urutan INT NOT NULL,
                status status_pembimbing_diajukan NOT NULL DEFAULT 'pending',

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (dosen_id) REFERENCES dosen (id),
                FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS pembimbing_diajukan");
        $pdo->exec('DROP TYPE IF EXISTS status_pembimbing_diajukan');
    }
};
