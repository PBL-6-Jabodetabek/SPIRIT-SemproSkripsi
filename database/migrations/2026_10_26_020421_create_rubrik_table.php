<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_type_rubrik AS ENUM ( 'sempro', 'skripsi' );

            CREATE TABLE rubrik (
                id UUID NOT NULL,
                tahun_akademik_id UUID NOT NULL,
                nama VARCHAR(150) NOT NULL,
                tipe enum_type_rubrik NOT NULL DEFAULT 'sempro',

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_rubrik_tahun_akademik FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik (id)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            );

            CREATE INDEX idx_rubrik_tahun_tipe
                ON rubrik (tahun_akademik_id, tipe)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS rubrik");
        $pdo->exec('DROP TYPE IF EXISTS enum_type_rubrik');
    }
};
