<?php

require_once __DIR__ . '/../core/Auth.php';
require_once __DIR__ . '/../core/Loader.php';

class Dashboard
{
    private Loader $load;

    public function __construct()
    {
        Auth::startSession();
        $this->load = new Loader();
    }

    public function index(): void
    {
        if (!Auth::check()) {
            header('Location: ' . BASE_URL . '/login');
            exit;
        }

        if (!Auth::hasRole('admin')) {
            header('Location: ' . BASE_URL . '/forbidden');
            exit;
        }

        $user = Auth::user();

        $this->load->view('views/dashboard/index.php', [
            'user'  => $user,
            'title' => 'Dashboard Admin - SPIRIT Academic',
        ]);
    }
}
