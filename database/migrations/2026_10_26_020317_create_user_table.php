<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_role AS ENUM ( 'dosen', 'mahasiswa', 'admin' );

            CREATE TABLE users (
                id UUID NOT NULL,
                email VARCHAR(255) NOT NULL UNIQUE,
                password_hash VARCHAR(255) NOT NULL,
                role enum_role DEFAULT 'mahasiswa' NOT NULL,
                is_active BOOLEAN NOT NULL DEFAULT TRUE,
                
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id)
            );
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec('DROP TABLE IF EXISTS users');
        $pdo->exec('DROP TYPE IF EXISTS enum_role');
    }
};
