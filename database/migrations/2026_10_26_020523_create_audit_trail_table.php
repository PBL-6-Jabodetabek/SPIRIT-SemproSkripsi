<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec('
            CREATE TABLE audit_trail (
                id UUID NOT NULL,
                user_id UUID NOT NULL,
                action VARCHAR(50) NOT NULL,
                table_name VARCHAR(50) NOT NULL,
                new_data TEXT NOT NULL,
                old_data TEXT NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,
                
                PRIMARY KEY (id),
                FOREIGN KEY (user_id) REFERENCES users (id)
            );
        ');
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS audit_trail");
    }
};
