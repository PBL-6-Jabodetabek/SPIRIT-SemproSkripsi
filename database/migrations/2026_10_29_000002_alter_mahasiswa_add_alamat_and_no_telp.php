<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE mahasiswa
                ADD COLUMN IF NOT EXISTS alamat TEXT DEFAULT NULL,
                ADD COLUMN IF NOT EXISTS no_telp VARCHAR(20) DEFAULT NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE mahasiswa
                DROP COLUMN IF EXISTS alamat,
                DROP COLUMN IF EXISTS no_telp;
        ");
    }
};
