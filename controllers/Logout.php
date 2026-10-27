<?php

require_once __DIR__ . '/../core/Auth.php';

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
        Auth::logout();

        header('Location: ' . BASE_URL . '/login');
        exit;
    }
}
