<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE jadwal
                ADD CONSTRAINT fk_jadwal_lokasi
                FOREIGN KEY (lokasi_id) REFERENCES lokasi (id);
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE jadwal
                DROP CONSTRAINT fk_jadwal_lokasi;
        ");
    }
};
