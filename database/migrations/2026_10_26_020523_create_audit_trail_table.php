<?php

return new class {
    public function up(PDO $pdo): void
    {
        $pdo->exec("
            CREATE TYPE enum_audit_trail_status AS ENUM ( 'success', 'failed', 'pending' );

            CREATE TABLE audit_trail (
                id UUID NOT NULL,
                user_id UUID DEFAULT NULL,

                action VARCHAR(50) NOT NULL,
                table_name VARCHAR(100) DEFAULT NULL,
                record_id VARCHAR(100) DEFAULT NULL,
                old_data JSONB DEFAULT NULL,
                new_data JSONB DEFAULT NULL,

                description TEXT DEFAULT NULL,

                ip_address VARCHAR(45) DEFAULT NULL,
                user_agent TEXT DEFAULT NULL,
                request_method VARCHAR(10) DEFAULT NULL,
                request_url TEXT DEFAULT NULL,

                status enum_audit_trail_status DEFAULT 'success' NOT NULL,

                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP NOT NULL,

                PRIMARY KEY (id),
                CONSTRAINT fk_audit_trail_user FOREIGN KEY (user_id) REFERENCES users (id)
                    ON UPDATE CASCADE ON DELETE SET NULL
            );

            CREATE INDEX idx_audit_trail_table_created
                ON audit_trail (table_name, created_at DESC);

            CREATE INDEX idx_audit_trail_user_created
                ON audit_trail (user_id, created_at DESC);
        ");
    }

    public function down(PDO $pdo): void
    {
        $pdo->exec("DROP TABLE IF EXISTS audit_trail");
        $pdo->exec('DROP TYPE IF EXISTS enum_audit_trail_status');
    }
};
