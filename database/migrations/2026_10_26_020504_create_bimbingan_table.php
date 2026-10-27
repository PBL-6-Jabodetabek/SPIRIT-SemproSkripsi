<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE bimbingan (
                id UUID NOT NULL,
                pembimbing_id UUID NOT NULL,
                status VARCHAR(50) NOT NULL,
                file_lampiran TEXT NOT NULL,
                tugas_akhir_id UUID NOT NULL,
                tahapan INTEGER NOT NULL,
                tanggal_bimbingan TIMESTAMP NOT NULL,
                topik_bimbingan VARCHAR(255) NOT NULL,
                catatan TEXT DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                tipe VARCHAR(10) NOT NULL,
                tahun_akademik_id UUID NOT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (pembimbing_id) REFERENCES pembimbing (id),
                FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id),
                FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS bimbingan");
    }
};
