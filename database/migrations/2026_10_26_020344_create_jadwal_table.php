<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_type_jadwal AS ENUM ( 'sempro', 'skripsi' );

            CREATE TABLE jadwal (
                id UUID NOT NULL,

                tugas_akhir_id UUID DEFAULT NULL,

                status BOOLEAN NOT NULL DEFAULT TRUE,
                type enum_type_jadwal NOT NULL DEFAULT 'sempro',
                tahun_akademik_id UUID NOT NULL,
                tanggal DATE NOT NULL,
                
                waktu_mulai VARCHAR(5) NOT NULL,
                waktu_selesai VARCHAR(5) NOT NULL,

                ruangan VARCHAR(50) NOT NULL,
                link TEXT DEFAULT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS jadwal");
        $pdo->exec('DROP TYPE IF EXISTS enum_type_jadwal');
    }
};
