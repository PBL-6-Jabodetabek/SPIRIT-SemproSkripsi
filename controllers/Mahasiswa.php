<?php

class Mahasiswa
{
    public function index(): void
    {
        header('Location: ' . BASE_URL . '/admin/mahasiswa');
        exit;
    }

    public function create(): void
    {
        header('Location: ' . BASE_URL . '/admin/mahasiswa/create');
        exit;
    }
}

