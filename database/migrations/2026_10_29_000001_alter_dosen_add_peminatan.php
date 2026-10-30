<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE dosen
                ADD COLUMN IF NOT EXISTS peminatan VARCHAR(100) DEFAULT NULL;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE dosen
                DROP COLUMN IF EXISTS peminatan;
        ");
    }
};
