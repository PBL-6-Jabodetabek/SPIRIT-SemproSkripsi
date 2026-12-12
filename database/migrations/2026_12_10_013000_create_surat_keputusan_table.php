<?php

return new class {
    /**
     * Creates the `surat_keputusan` metadata table for deterministic SK Sidang Skripsi numbering.
     *
     * Technical Sketch:
     * - Table: `surat_keputusan` (stores SK metadata only; PDF documents are streamed on-the-fly without disk or S3 storage)
     * - Columns: `id` (UUID PK), `jadwal_id` (FK `jadwal.id` ON DELETE CASCADE), `tugas_akhir_id` (FK `tugas_akhir.id` ON DELETE CASCADE),
     *   `prodi_id` (FK `prodi.id`), `tahun` (INT), `nomor_urut` (INT), `nomor_surat` (VARCHAR(80)), `batas_revisi` (DATE NULL),
     *   `issued_by` (FK `users.id` NULL), `issued_at`, `created_at`
     * - Constraints:
     *   - `uq_sk_jadwal_ta`: one SK record per `(jadwal_id, tugas_akhir_id)` defense attempt
     *   - `uq_sk_prodi_tahun_urut`: collision-free sequential numbering per `(prodi_id, tahun)`
     *   - `uq_sk_nomor_surat`: globally unique formatted SK number (`NNN/PAN-TA/<kode_prodi>/<tahun>`)
     *
     * @param PDO $pdo Active PostgreSQL PDO connection managed by the migration runner
     * @return void
     * @throws PDOException When SQL DDL execution fails on PostgreSQL
     */
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS surat_keputusan (
                id UUID PRIMARY KEY,
                jadwal_id UUID NOT NULL REFERENCES jadwal(id) ON DELETE CASCADE,
                tugas_akhir_id UUID NOT NULL REFERENCES tugas_akhir(id) ON DELETE CASCADE,
                prodi_id UUID NOT NULL REFERENCES prodi(id),
                tahun INT NOT NULL,
                nomor_urut INT NOT NULL,
                nomor_surat VARCHAR(80) NOT NULL,
                batas_revisi DATE NULL,
                issued_by UUID NULL REFERENCES users(id),
                issued_at TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
                created_at TIMESTAMP WITHOUT TIME ZONE NOT NULL DEFAULT CURRENT_TIMESTAMP,
                CONSTRAINT uq_sk_jadwal_ta UNIQUE (jadwal_id, tugas_akhir_id),
                CONSTRAINT uq_sk_prodi_tahun_urut UNIQUE (prodi_id, tahun, nomor_urut),
                CONSTRAINT uq_sk_nomor_surat UNIQUE (nomor_surat)
            );

            CREATE INDEX IF NOT EXISTS idx_sk_tugas_akhir_id ON surat_keputusan (tugas_akhir_id);
        ");
    }

    /**
     * Drops the `surat_keputusan` metadata table.
     *
     * Technical Sketch:
     * - Drops `surat_keputusan` idempotently with `DROP TABLE IF EXISTS`.
     *
     * @param PDO $pdo Active PostgreSQL PDO connection managed by the migration runner
     * @return void
     * @throws PDOException When SQL DDL execution fails on PostgreSQL
     */
    public function down(PDO $pdo): void
    {
        $pdo->exec("
            DROP TABLE IF EXISTS surat_keputusan;
        ");
    }
};
