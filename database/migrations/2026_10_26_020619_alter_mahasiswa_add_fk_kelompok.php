<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE mahasiswa
                ADD CONSTRAINT fk_mahasiswa_kelompok
                FOREIGN KEY (kelompok_id) REFERENCES kelompok (id);
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE mahasiswa
                DROP CONSTRAINT fk_mahasiswa_kelompok;
        ");
    }
};
