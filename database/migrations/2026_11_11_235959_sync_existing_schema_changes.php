<?php

return new class {
    public function up(PDO $pdo): void
    {
        // 1. Pastikan seluruh tipe ENUM yang diperlukan sudah ada
        $pdo->exec("
            DO \$\$
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_type_keputusan') THEN
                    CREATE TYPE enum_type_keputusan AS ENUM ('lulus', 'lulus_revisi', 'tidak_lulus');
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_type_student_confirmation') THEN
                    CREATE TYPE enum_type_student_confirmation AS ENUM ('terima', 'tolak');
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_type_tugas_akhir_approval_status') THEN
                    CREATE TYPE enum_type_tugas_akhir_approval_status AS ENUM ('belum_diajukan', 'menunggu', 'disetujui', 'ditolak');
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_audit_trail_status') THEN
                    CREATE TYPE enum_audit_trail_status AS ENUM ('success', 'failed', 'pending');
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_type_revisi_skripsi_approval_status') THEN
                    CREATE TYPE enum_type_revisi_skripsi_approval_status AS ENUM ('menunggu', 'disetujui', 'ditolak');
                END IF;
                IF NOT EXISTS (SELECT 1 FROM pg_type WHERE typname = 'enum_type_log_tugas_akhir') THEN
                    CREATE TYPE enum_type_log_tugas_akhir AS ENUM ('sempro', 'skripsi', 'lainnya');
                END IF;
            END
            \$\$;
        ");

        // 2. Sinkronisasi tabel jadwal
        $pdo->exec("
            ALTER TABLE jadwal
                ADD COLUMN IF NOT EXISTS session_started TIMESTAMP DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS session_closed TIMESTAMP DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS draft_decision enum_type_keputusan DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS draft_sent_at TIMESTAMP DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS student_confirmation_action enum_type_student_confirmation DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS student_confirmed_at TIMESTAMP DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS final_decision enum_type_keputusan DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS total_score NUMERIC(6,2) DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS result_snapshot JSONB DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS needs_reschedule BOOLEAN NOT NULL DEFAULT FALSE;

            ALTER TABLE jadwal
                ALTER COLUMN total_score TYPE NUMERIC(6,2);

            CREATE UNIQUE INDEX IF NOT EXISTS uq_jadwal_ta_type_active
                ON jadwal (tugas_akhir_id, type)
                WHERE status = TRUE AND deleted_at IS NULL AND tugas_akhir_id IS NOT NULL;

            CREATE INDEX IF NOT EXISTS idx_jadwal_ta_type_active
                ON jadwal (tugas_akhir_id, type, status)
                WHERE deleted_at IS NULL;

            CREATE INDEX IF NOT EXISTS idx_jadwal_lokasi_tanggal
                ON jadwal (lokasi_id, tanggal, waktu_mulai, waktu_selesai)
                WHERE status = TRUE AND deleted_at IS NULL;

            CREATE INDEX IF NOT EXISTS idx_jadwal_tahun_type
                ON jadwal (tahun_akademik_id, type, tanggal DESC)
                WHERE deleted_at IS NULL;
        ");

        // 3. Sinkronisasi tabel tugas_akhir
        $pdo->exec("
            ALTER TABLE tugas_akhir
                ADD COLUMN IF NOT EXISTS sempro_approval_status enum_type_tugas_akhir_approval_status NOT NULL DEFAULT 'belum_diajukan',
                ADD COLUMN IF NOT EXISTS sempro_approval_note TEXT DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS sempro_registered_at TIMESTAMP DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS sempro_rejection_count INTEGER NOT NULL DEFAULT 0,
                ADD COLUMN IF NOT EXISTS sempro_last_rejected_at TIMESTAMP DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS skripsi_approval_status enum_type_tugas_akhir_approval_status NOT NULL DEFAULT 'belum_diajukan',
                ADD COLUMN IF NOT EXISTS skripsi_approval_note TEXT DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS skripsi_registered_at TIMESTAMP DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS skripsi_rejection_count INTEGER NOT NULL DEFAULT 0;

            CREATE INDEX IF NOT EXISTS idx_tugas_akhir_mahasiswa
                ON tugas_akhir (mahasiswa_id, created_at DESC)
                WHERE deleted_at IS NULL;

            CREATE INDEX IF NOT EXISTS idx_tugas_akhir_dosen_status
                ON tugas_akhir (dosen_pembimbing_id, status)
                WHERE deleted_at IS NULL;

            CREATE INDEX IF NOT EXISTS idx_tugas_akhir_status_tahun
                ON tugas_akhir (status, tahun_akademik_id)
                WHERE deleted_at IS NULL;

            CREATE INDEX IF NOT EXISTS idx_tugas_akhir_topik
                ON tugas_akhir (topik_dosen_id)
                WHERE topik_dosen_id IS NOT NULL AND deleted_at IS NULL;

            CREATE INDEX IF NOT EXISTS idx_tugas_akhir_created_judul
                ON tugas_akhir (created_at DESC, judul ASC)
                WHERE deleted_at IS NULL;
        ");

        // 4. Sinkronisasi tabel komponen_penilaian (min_nilai & max_nilai NUMERIC(5,2))
        $pdo->exec("
            ALTER TABLE komponen_penilaian
                ADD COLUMN IF NOT EXISTS min_nilai NUMERIC(5,2) NOT NULL DEFAULT 0,
                ADD COLUMN IF NOT EXISTS parameter_uji VARCHAR(150) DEFAULT NULL;

            ALTER TABLE komponen_penilaian
                ALTER COLUMN max_nilai TYPE NUMERIC(5,2) USING max_nilai::NUMERIC(5,2),
                ALTER COLUMN max_nilai SET DEFAULT 0,
                ALTER COLUMN max_nilai SET NOT NULL,
                ALTER COLUMN min_nilai TYPE NUMERIC(5,2) USING min_nilai::NUMERIC(5,2),
                ALTER COLUMN min_nilai SET DEFAULT 0,
                ALTER COLUMN min_nilai SET NOT NULL;

            CREATE INDEX IF NOT EXISTS idx_komponen_penilaian_rubrik
                ON komponen_penilaian (rubrik_id)
                WHERE deleted_at IS NULL;
        ");

        // 5. Sinkronisasi tabel audit_trail
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS audit_trail (
                id UUID NOT NULL,
                user_id UUID DEFAULT NULL,
                action VARCHAR(50) NOT NULL,
                table_name VARCHAR(100) DEFAULT NULL,
                record_id VARCHAR(100) DEFAULT NULL,
                old_data JSONB DEFAULT NULL,
                new_data JSONB DEFAULT NULL,
                description TEXT DEFAULT NULL,
                ip_address VARCHAR(45) DEFAULT NULL,
                user_agent TEXT DEFAULT NULL,
                request_method VARCHAR(10) DEFAULT NULL,
                request_url TEXT DEFAULT NULL,
                status enum_audit_trail_status DEFAULT 'success' NOT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                PRIMARY KEY (id),
                CONSTRAINT fk_audit_trail_user FOREIGN KEY (user_id) REFERENCES users (id)
                    ON UPDATE CASCADE ON DELETE SET NULL
            );

            ALTER TABLE audit_trail
                ADD COLUMN IF NOT EXISTS user_id UUID DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS table_name VARCHAR(100) DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS record_id VARCHAR(100) DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS old_data JSONB DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS new_data JSONB DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS description TEXT DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS ip_address VARCHAR(45) DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS user_agent TEXT DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS request_method VARCHAR(10) DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS request_url TEXT DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS status enum_audit_trail_status DEFAULT 'success' NOT NULL;

            ALTER TABLE audit_trail
                DROP CONSTRAINT IF EXISTS fk_audit_trail_user;

            ALTER TABLE audit_trail
                ADD CONSTRAINT fk_audit_trail_user
                FOREIGN KEY (user_id) REFERENCES users (id)
                ON UPDATE CASCADE ON DELETE SET NULL;

            CREATE INDEX IF NOT EXISTS idx_audit_trail_table_created
                ON audit_trail (table_name, created_at DESC);

            CREATE INDEX IF NOT EXISTS idx_audit_trail_user_created
                ON audit_trail (user_id, created_at DESC);
        ");

        // 6. Sinkronisasi tabel revisi_skripsi
        $pdo->exec("
            ALTER TABLE revisi_skripsi
                ADD COLUMN IF NOT EXISTS approval_status enum_type_revisi_skripsi_approval_status NOT NULL DEFAULT 'menunggu',
                ADD COLUMN IF NOT EXISTS catatan_penolakan TEXT DEFAULT NULL;

            CREATE INDEX IF NOT EXISTS idx_revisi_skripsi_ta_created
                ON revisi_skripsi (tugas_akhir_id, created_at DESC);

            CREATE INDEX IF NOT EXISTS idx_revisi_skripsi_dosen_status
                ON revisi_skripsi (dosen_id, status, created_at DESC);
        ");

        // 7. Sinkronisasi tabel log_tugas_akhir
        $pdo->exec("
            ALTER TABLE log_tugas_akhir
                ADD COLUMN IF NOT EXISTS recipient_user_id UUID DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS recipient_role VARCHAR(30) DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS tipe enum_type_log_tugas_akhir NOT NULL DEFAULT 'lainnya',
                ADD COLUMN IF NOT EXISTS target_url VARCHAR(255) DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS is_read BOOLEAN NOT NULL DEFAULT FALSE,
                ADD COLUMN IF NOT EXISTS read_at TIMESTAMP DEFAULT NULL;

            DO \$\$
            BEGIN
                IF NOT EXISTS (
                    SELECT 1 FROM pg_constraint WHERE conname = 'fk_log_tugas_akhir_recipient'
                ) THEN
                    ALTER TABLE log_tugas_akhir
                        ADD CONSTRAINT fk_log_tugas_akhir_recipient
                        FOREIGN KEY (recipient_user_id) REFERENCES users (id)
                        ON UPDATE CASCADE ON DELETE CASCADE;
                END IF;
            END
            \$\$;

            CREATE INDEX IF NOT EXISTS idx_log_tugas_akhir_ta_tipe_created
                ON log_tugas_akhir (tugas_akhir_id, tipe, created_at DESC);

            CREATE INDEX IF NOT EXISTS idx_log_tugas_akhir_aktivitas
                ON log_tugas_akhir (tugas_akhir_id, aktivitas, status_baru);

            CREATE INDEX IF NOT EXISTS idx_log_tugas_akhir_user_created
                ON log_tugas_akhir (user_id, created_at DESC);

            CREATE INDEX IF NOT EXISTS idx_log_tugas_akhir_recipient_created
                ON log_tugas_akhir (recipient_user_id, is_read, created_at DESC)
                WHERE recipient_user_id IS NOT NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        // Migrasi sinkronisasi idempoten tidak menghapus kolom/tabel eksisting saat rollback
    }
};
