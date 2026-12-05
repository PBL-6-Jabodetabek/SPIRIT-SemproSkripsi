<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_type_revisi_skripsi_approval_status AS ENUM ( 'menunggu', 'disetujui', 'ditolak' );

            CREATE TABLE revisi_skripsi (
                id UUID NOT NULL,
                tugas_akhir_id UUID NOT NULL,
                dosen_id UUID NOT NULL,

                status BOOLEAN NOT NULL DEFAULT FALSE,
                catatan TEXT NOT NULL,

                approval_status enum_type_revisi_skripsi_approval_status NOT NULL DEFAULT 'menunggu',
                catatan_penolakan TEXT DEFAULT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_revisi_skripsi_tugas_akhir FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_revisi_skripsi_dosen FOREIGN KEY (dosen_id) REFERENCES dosen (id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            );

            CREATE INDEX idx_revisi_skripsi_ta_created
                ON revisi_skripsi (tugas_akhir_id, created_at DESC);

            CREATE INDEX idx_revisi_skripsi_dosen_status
                ON revisi_skripsi (dosen_id, status, created_at DESC);
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS revisi_skripsi");
        $pdo->exec('DROP TYPE IF EXISTS enum_type_revisi_skripsi_approval_status');
    }
};
