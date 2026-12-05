<?php

return new class {
    /**
     * Daftar tabel bisnis yang dicatat otomatis oleh trigger PL/pgSQL audit_trail.
     * Tabel `audit_trail` dan `log_tugas_akhir` sengaja dikecualikan.
     */
    private const AUDITED_TABLES = [
        'users',
        'admin',
        'dosen',
        'mahasiswa',
        'prodi',
        'tahun_akademik',
        'lokasi',
        'topik_dosen',
        'rubrik',
        'komponen_penilaian',
        'tugas_akhir',
        'kelompok',
        'pembimbing',
        'pembimbing_diajukan',
        'kuota_topik',
        'bimbingan',
        'jadwal',
        'penguji',
        'nilai_sempro',
        'nilai_skripsi',
        'revisi_sempro',
        'revisi_skripsi',
    ];

    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE OR REPLACE FUNCTION fn_audit_sanitize_jsonb(input_data JSONB)
            RETURNS JSONB
            LANGUAGE plpgsql
            IMMUTABLE
            AS \$\$
            DECLARE
                result_data JSONB := input_data;
                key_name TEXT;
            BEGIN
                IF input_data IS NULL OR jsonb_typeof(input_data) <> 'object' THEN
                    RETURN input_data;
                END IF;

                FOR key_name IN SELECT jsonb_object_keys(input_data) LOOP
                    IF LOWER(key_name) IN ('password', 'password_hash', 'token', 'remember_token', 'secret', 'api_key')
                       OR LOWER(key_name) LIKE '%password%' THEN
                        result_data := jsonb_set(result_data, ARRAY[key_name], '\"********\"'::JSONB, false);
                    END IF;
                END LOOP;

                RETURN result_data;
            END;
            \$\$;

            CREATE OR REPLACE FUNCTION fn_audit_trail_trigger()
            RETURNS TRIGGER
            LANGUAGE plpgsql
            AS \$\$
            DECLARE
                v_disabled TEXT;
                v_raw_user_id TEXT;
                v_user_id UUID := NULL;
                v_action VARCHAR(50);
                v_record_id VARCHAR(100) := NULL;
                v_old_data JSONB := NULL;
                v_new_data JSONB := NULL;
                v_custom_desc TEXT;
                v_description TEXT;
                v_ip_address VARCHAR(45);
                v_user_agent TEXT;
                v_request_method VARCHAR(10);
                v_request_url TEXT;
            BEGIN
                v_disabled := COALESCE(current_setting('app.audit_disabled', true), '');
                IF LOWER(v_disabled) IN ('1', 'true', 'on') THEN
                    IF TG_OP = 'DELETE' THEN
                        RETURN OLD;
                    END IF;
                    RETURN NEW;
                END IF;

                IF TG_OP = 'UPDATE' AND to_jsonb(NEW) = to_jsonb(OLD) THEN
                    RETURN NEW;
                END IF;

                v_raw_user_id := NULLIF(TRIM(COALESCE(current_setting('app.current_user_id', true), '')), '');
                IF v_raw_user_id IS NOT NULL
                   AND v_raw_user_id ~* '^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}\$' THEN
                    IF EXISTS (SELECT 1 FROM users WHERE id = v_raw_user_id::UUID) THEN
                        v_user_id := v_raw_user_id::UUID;
                    END IF;
                END IF;

                v_custom_desc := NULLIF(TRIM(COALESCE(current_setting('app.audit_description', true), '')), '');
                v_ip_address := LEFT(NULLIF(TRIM(COALESCE(current_setting('app.ip_address', true), '')), ''), 45);
                v_user_agent := NULLIF(TRIM(COALESCE(current_setting('app.user_agent', true), '')), '');
                v_request_method := LEFT(UPPER(NULLIF(TRIM(COALESCE(current_setting('app.request_method', true), '')), '')), 10);
                v_request_url := NULLIF(TRIM(COALESCE(current_setting('app.request_url', true), '')), '');

                IF TG_OP = 'INSERT' THEN
                    v_action := 'INSERT';
                    v_new_data := fn_audit_sanitize_jsonb(to_jsonb(NEW));
                    v_old_data := NULL;
                    v_record_id := LEFT(v_new_data->>'id', 100);
                    v_description := COALESCE(v_custom_desc, 'Menambahkan data baru pada tabel ' || TG_TABLE_NAME);
                ELSIF TG_OP = 'UPDATE' THEN
                    v_old_data := fn_audit_sanitize_jsonb(to_jsonb(OLD));
                    v_new_data := fn_audit_sanitize_jsonb(to_jsonb(NEW));
                    v_record_id := LEFT(COALESCE(v_new_data->>'id', v_old_data->>'id'), 100);

                    IF jsonb_exists(v_old_data, 'deleted_at')
                       AND (v_old_data->>'deleted_at') IS NULL
                       AND (v_new_data->>'deleted_at') IS NOT NULL THEN
                        v_action := 'DELETE';
                        v_description := COALESCE(v_custom_desc, 'Menghapus (soft delete) data pada tabel ' || TG_TABLE_NAME);
                    ELSE
                        v_action := 'UPDATE';
                        v_description := COALESCE(v_custom_desc, 'Memperbarui data pada tabel ' || TG_TABLE_NAME);
                    END IF;
                ELSIF TG_OP = 'DELETE' THEN
                    v_action := 'DELETE';
                    v_old_data := fn_audit_sanitize_jsonb(to_jsonb(OLD));
                    v_new_data := NULL;
                    v_record_id := LEFT(v_old_data->>'id', 100);
                    v_description := COALESCE(v_custom_desc, 'Menghapus permanen data pada tabel ' || TG_TABLE_NAME);
                END IF;

                INSERT INTO audit_trail (
                    id,
                    user_id,
                    action,
                    table_name,
                    record_id,
                    old_data,
                    new_data,
                    description,
                    ip_address,
                    user_agent,
                    request_method,
                    request_url,
                    status,
                    created_at
                ) VALUES (
                    gen_random_uuid(),
                    v_user_id,
                    v_action,
                    TG_TABLE_NAME,
                    v_record_id,
                    v_old_data,
                    v_new_data,
                    v_description,
                    v_ip_address,
                    v_user_agent,
                    v_request_method,
                    v_request_url,
                    'success'::enum_audit_trail_status,
                    CURRENT_TIMESTAMP
                );

                IF TG_OP = 'DELETE' THEN
                    RETURN OLD;
                END IF;
                RETURN NEW;
            END;
            \$\$;
        ");

        foreach (self::AUDITED_TABLES as $table) {
            $triggerName = 'trg_audit_' . $table;
            $pdo->exec("
                DROP TRIGGER IF EXISTS {$triggerName} ON {$table};
                CREATE TRIGGER {$triggerName}
                AFTER INSERT OR UPDATE OR DELETE ON {$table}
                FOR EACH ROW
                EXECUTE FUNCTION fn_audit_trail_trigger();
            ");
        }
    }

    public function down(PDO $pdo): void
    {
        foreach (self::AUDITED_TABLES as $table) {
            $triggerName = 'trg_audit_' . $table;
            $pdo->exec("DROP TRIGGER IF EXISTS {$triggerName} ON {$table};");
        }

        $pdo->exec('DROP FUNCTION IF EXISTS fn_audit_trail_trigger();');
        $pdo->exec('DROP FUNCTION IF EXISTS fn_audit_sanitize_jsonb(JSONB);');
    }
};
