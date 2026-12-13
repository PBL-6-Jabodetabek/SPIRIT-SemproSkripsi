<?php

return new class {
    /**
     * Menghapus kolom JSONB `komponen_nilai_skripsi` dan `komponen_nilai_sempro` secara idempoten
     * agar kedua tabel menyimpan 1 baris per `(penguji_id, komponen_penilaian_id)`.
     *
     * @param PDO $pdo Koneksi PDO PostgreSQL aktif.
     * @return void
     */
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE IF EXISTS nilai_skripsi
                DROP COLUMN IF EXISTS komponen_nilai_skripsi;

            ALTER TABLE IF EXISTS nilai_sempro
                DROP COLUMN IF EXISTS komponen_nilai_sempro;
        ");
    }

    /**
     * Mengembalikan kolom JSONB `komponen_nilai_skripsi` dan `komponen_nilai_sempro` saat rollback.
     *
     * @param PDO $pdo Koneksi PDO PostgreSQL aktif.
     * @return void
     */
    public function down(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE IF EXISTS nilai_skripsi
                ADD COLUMN IF NOT EXISTS komponen_nilai_skripsi JSONB NOT NULL DEFAULT '[]'::jsonb;

            ALTER TABLE IF EXISTS nilai_sempro
                ADD COLUMN IF NOT EXISTS komponen_nilai_sempro JSONB NOT NULL DEFAULT '[]'::jsonb;
        ");
    }
};
