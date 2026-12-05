<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_type_log_tugas_akhir AS ENUM ( 'sempro', 'skripsi', 'lainnya' );

            CREATE TABLE log_tugas_akhir (
                id UUID NOT NULL,

                tugas_akhir_id UUID NOT NULL,
                user_id UUID NOT NULL,
                recipient_user_id UUID DEFAULT NULL,
                recipient_role VARCHAR(30) DEFAULT NULL,

                tipe enum_type_log_tugas_akhir NOT NULL DEFAULT 'lainnya',
                aktivitas VARCHAR(255) NOT NULL,
                status_lama VARCHAR(50) NOT NULL DEFAULT 'belum_ada',
                status_baru VARCHAR(50) NOT NULL,
                keterangan TEXT DEFAULT NULL,
                target_url VARCHAR(255) DEFAULT NULL,

                is_read BOOLEAN NOT NULL DEFAULT FALSE,
                read_at TIMESTAMP DEFAULT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_log_tugas_akhir_ta FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_log_tugas_akhir_user FOREIGN KEY (user_id) REFERENCES users (id)
                    ON UPDATE CASCADE ON DELETE CASCADE,
                CONSTRAINT fk_log_tugas_akhir_recipient FOREIGN KEY (recipient_user_id) REFERENCES users (id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            );

            CREATE INDEX idx_log_tugas_akhir_ta_tipe_created
                ON log_tugas_akhir (tugas_akhir_id, tipe, created_at DESC);

            CREATE INDEX idx_log_tugas_akhir_aktivitas
                ON log_tugas_akhir (tugas_akhir_id, aktivitas, status_baru);

            CREATE INDEX idx_log_tugas_akhir_user_created
                ON log_tugas_akhir (user_id, created_at DESC);

            CREATE INDEX idx_log_tugas_akhir_recipient_created
                ON log_tugas_akhir (recipient_user_id, is_read, created_at DESC)
                WHERE recipient_user_id IS NOT NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS log_tugas_akhir");
        $pdo->exec('DROP TYPE IF EXISTS enum_type_log_tugas_akhir');
    }
};
