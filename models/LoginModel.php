<?php

require_once __DIR__ . '/../config/database.php';

class LoginModel
{
    private PDO $db;

    public function __construct()
    {
        global $conn;
        $this->db = $conn;
    }

    public function findActiveUserByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('
            SELECT id, email, password_hash, role
            FROM "user"
            WHERE LOWER(email) = LOWER(?)
              AND is_active = TRUE
              AND deleted_at IS NULL
            LIMIT 1
        ');
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        return $user === false ? null : $user;
    }
}
