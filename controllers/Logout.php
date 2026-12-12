<?php

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../models/AuditTrailModel.php';

class Logout
{
    public function index(): void
    {
        $this->handle();
    }

    public function logout(): void
    {
        $this->handle();
    }

    private function handle(): void
    {
        $user = Auth::user();
        if (!empty($user['id'])) {
            AuditTrailModel::logAuthEvent(
                'LOGOUT',
                (string) $user['id'],
                ['email' => $user['email'] ?? null, 'role' => $user['role'] ?? null],
                'User logout dari sistem.',
                'success'
            );
        }

        Auth::logout();

        header('Location: ' . BASE_URL . '/login');
        exit;
    }
}
