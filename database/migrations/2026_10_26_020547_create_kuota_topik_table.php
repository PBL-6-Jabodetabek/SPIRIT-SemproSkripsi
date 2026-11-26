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
                CONSTRAINT fk_kuota_topik_mahasiswa FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_kuota_topik_topik_dosen FOREIGN KEY (topik_dosen_id) REFERENCES topik_dosen (id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            );

            CREATE UNIQUE INDEX uq_kuota_topik_mhs_topik
                ON kuota_topik (mahasiswa_id, topik_dosen_id);

            CREATE INDEX idx_kuota_topik_topik_dosen
                ON kuota_topik (topik_dosen_id);
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS kuota_topik");
    }
};
