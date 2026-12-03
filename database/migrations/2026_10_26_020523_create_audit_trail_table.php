<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec('
            CREATE TABLE audit_trail (
                id UUID NOT NULL,
                user_id UUID DEFAULT NULL,
                action VARCHAR(50) NOT NULL,
                table_name VARCHAR(50) NOT NULL,
                new_data TEXT NOT NULL,
                old_data TEXT NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_audit_trail_user FOREIGN KEY (user_id) REFERENCES users (id)
                    ON UPDATE CASCADE ON DELETE CASCADE
            );

            CREATE INDEX idx_audit_trail_table_created
                ON audit_trail (table_name, created_at DESC);

            CREATE INDEX idx_audit_trail_user_created
                ON audit_trail (user_id, created_at DESC);
        ');
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS audit_trail");
    }
};
