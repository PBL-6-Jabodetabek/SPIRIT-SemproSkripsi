<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_type_jadwal AS ENUM ( 'sempro', 'skripsi' );
            CREATE TYPE enum_type_keputusan AS ENUM ( 'lulus', 'lulus_revisi', 'tidak_lulus' );
            CREATE TYPE enum_type_student_confirmation AS ENUM ( 'terima', 'tolak' );

            CREATE TABLE jadwal (
                id UUID NOT NULL,

                tugas_akhir_id UUID DEFAULT NULL,
                lokasi_id INT NOT NULL,

                status BOOLEAN NOT NULL DEFAULT TRUE,
                type enum_type_jadwal NOT NULL DEFAULT 'sempro',
                tahun_akademik_id UUID NOT NULL,
                tanggal DATE NOT NULL,

                waktu_mulai VARCHAR(5) NOT NULL,
                waktu_selesai VARCHAR(5) NOT NULL,

                session_started TIMESTAMP DEFAULT NULL,
                session_closed TIMESTAMP DEFAULT NULL,

                draft_decision enum_type_keputusan DEFAULT NULL,
                draft_sent_at TIMESTAMP DEFAULT NULL,

                student_confirmation_action enum_type_student_confirmation DEFAULT NULL,
                student_confirmed_at TIMESTAMP DEFAULT NULL,

                final_decision enum_type_keputusan DEFAULT NULL,
                total_score NUMERIC(6,2) DEFAULT NULL,
                result_snapshot JSONB DEFAULT NULL,

                needs_reschedule BOOLEAN NOT NULL DEFAULT FALSE,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,

                PRIMARY KEY (id),
                CONSTRAINT chk_jadwal_waktu CHECK (waktu_selesai > waktu_mulai),
                CONSTRAINT fk_jadwal_tahun_akademik FOREIGN KEY (tahun_akademik_id) REFERENCES tahun_akademik (id)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            );

            CREATE UNIQUE INDEX uq_jadwal_ta_type_active
                ON jadwal (tugas_akhir_id, type)
                WHERE status = TRUE AND deleted_at IS NULL AND tugas_akhir_id IS NOT NULL;

            CREATE INDEX idx_jadwal_ta_type_active
                ON jadwal (tugas_akhir_id, type, status)
                WHERE deleted_at IS NULL;

            CREATE INDEX idx_jadwal_lokasi_tanggal
                ON jadwal (lokasi_id, tanggal, waktu_mulai, waktu_selesai)
                WHERE status = TRUE AND deleted_at IS NULL;

            CREATE INDEX idx_jadwal_tahun_type
                ON jadwal (tahun_akademik_id, type, tanggal DESC)
                WHERE deleted_at IS NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS jadwal");
        $pdo->exec('DROP TYPE IF EXISTS enum_type_jadwal');
        $pdo->exec('DROP TYPE IF EXISTS enum_type_keputusan');
        $pdo->exec('DROP TYPE IF EXISTS enum_type_student_confirmation');
    }
};
