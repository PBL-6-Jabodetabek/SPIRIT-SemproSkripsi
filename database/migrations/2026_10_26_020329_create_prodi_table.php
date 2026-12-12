<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_jenjang AS ENUM ( 'D1', 'D2', 'D3', 'D4' );

            CREATE TABLE prodi (
                id UUID NOT NULL,
                kode_prodi VARCHAR(10) NOT NULL,
                nama_prodi VARCHAR(100) NOT NULL,
                jenjang enum_jenjang NOT NULL DEFAULT 'D4',

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id)
            );

            CREATE UNIQUE INDEX uq_prodi_kode_active
                ON prodi (kode_prodi)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_prodi_nama_active
                ON prodi (nama_prodi)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS prodi");
        $pdo->exec('DROP TYPE IF EXISTS enum_jenjang');
    }
};
