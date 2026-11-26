<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE jadwal
                ADD CONSTRAINT fk_jadwal_lokasi
                FOREIGN KEY (lokasi_id) REFERENCES lokasi (id)
                ON UPDATE CASCADE ON DELETE RESTRICT;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE jadwal
                DROP CONSTRAINT IF EXISTS fk_jadwal_lokasi;
        ");
    }
};
