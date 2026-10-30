<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec('
            CREATE TABLE admin (
                id UUID NOT NULL,
                user_id UUID NOT NULL,
                nama_lengkap VARCHAR(150) NOT NULL,
                
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                updated_at TIMESTAMP DEFAULT NULL,
                deleted_at TIMESTAMP DEFAULT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (user_id) REFERENCES users (id)
            );
        ');
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS admin");
    }
};
