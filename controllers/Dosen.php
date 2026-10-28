<?php

class Dosen
{
    public function index(): void
    {
        header('Location: ' . BASE_URL . '/admin/dosen');
        exit;
    }

    public function create(): void
    {
        header('Location: ' . BASE_URL . '/admin/dosen/create');
        exit;
    }
}

