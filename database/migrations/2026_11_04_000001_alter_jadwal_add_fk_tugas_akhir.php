<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE jadwal
                ADD CONSTRAINT fk_jadwal_tugas_akhir
                FOREIGN KEY (tugas_akhir_id) REFERENCES tugas_akhir (id)
                ON UPDATE CASCADE ON DELETE CASCADE;
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("
            ALTER TABLE jadwal
                DROP CONSTRAINT IF EXISTS fk_jadwal_tugas_akhir;
        ");
    }
};
