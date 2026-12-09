<?php

return new class {
    /**
     * Deduplicates existing `revisi_skripsi` rows and enforces a unique `(tugas_akhir_id, dosen_id)` index.
     *
     * Technical Sketch:
     * - Table: `revisi_skripsi` (columns: `id`, `tugas_akhir_id`, `dosen_id`, `status`, `approval_status`, `created_at`, `updated_at`)
     * - Note: `revisi_skripsi` does not have a `deleted_at` soft-delete column, so a standard unique index is used instead of a partial `WHERE deleted_at IS NULL` index.
     * - Deduplication Strategy: Idempotent CTE using `ROW_NUMBER() OVER (PARTITION BY tugas_akhir_id, dosen_id ...)` that retains approved rows (`approval_status = 'disetujui'` or `status = TRUE`) first, then the most recently updated/created row.
     * - Index: `CREATE UNIQUE INDEX IF NOT EXISTS uq_revisi_skripsi_ta_dosen ON revisi_skripsi (tugas_akhir_id, dosen_id)`.
     *
     * @param PDO $pdo Active PostgreSQL PDO connection managed by the migration runner
     * @return void
     * @throws PDOException When SQL execution fails on PostgreSQL
     */
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            WITH ranked AS (
                SELECT
                    id,
                    ROW_NUMBER() OVER (
                        PARTITION BY tugas_akhir_id, dosen_id
                        ORDER BY
                            (approval_status = 'disetujui' OR status = TRUE) DESC,
                            COALESCE(updated_at, created_at) DESC,
                            created_at DESC,
                            id DESC
                    ) AS rn
                FROM revisi_skripsi
            )
            DELETE FROM revisi_skripsi r
            USING ranked
            WHERE r.id = ranked.id
              AND ranked.rn > 1;

            CREATE UNIQUE INDEX IF NOT EXISTS uq_revisi_skripsi_ta_dosen
                ON revisi_skripsi (tugas_akhir_id, dosen_id);
        ");
    }

    /**
     * Drops the unique `(tugas_akhir_id, dosen_id)` index from `revisi_skripsi`.
     *
     * Technical Sketch:
     * - Drops `uq_revisi_skripsi_ta_dosen` idempotently with `DROP INDEX IF EXISTS`.
     * - Does not restore deduplicated historical duplicate rows.
     *
     * @param PDO $pdo Active PostgreSQL PDO connection managed by the migration runner
     * @return void
     * @throws PDOException When SQL execution fails on PostgreSQL
     */
    public function down(PDO $pdo): void
    {
        $pdo->exec("
            DROP INDEX IF EXISTS uq_revisi_skripsi_ta_dosen;
        ");
    }
};
