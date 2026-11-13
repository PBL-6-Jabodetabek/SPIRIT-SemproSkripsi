<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec('
            CREATE TABLE mahasiswa (
                id UUID NOT NULL,

                user_id UUID NOT NULL,
                prodi_id UUID NOT NULL,
                kelompok_id UUID DEFAULT NULL,

                nim VARCHAR(20) NOT NULL,
                nama_lengkap VARCHAR(150) NOT NULL,
                kelas VARCHAR(20) NOT NULL,
                angkatan VARCHAR(20) NOT NULL,
                sertifikat JSONB DEFAULT NULL,
                alamat TEXT DEFAULT NULL,
                no_telp VARCHAR(20) DEFAULT NULL,

                foto_profile VARCHAR(255) DEFAULT NULL,

                nama_ortu VARCHAR(150) NOT NULL,
                no_telp_ortu VARCHAR(20) NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                
                PRIMARY KEY (id),
                FOREIGN KEY (user_id) REFERENCES users (id),
                FOREIGN KEY (prodi_id) REFERENCES prodi (id)
            );
        ');
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS mahasiswa");
    }
};
