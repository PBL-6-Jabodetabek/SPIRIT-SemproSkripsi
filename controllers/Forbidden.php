<?php

class Forbidden
{
    public function index(): void
    {
        http_response_code(403);
        require dirname(__DIR__) . '/views/errors/403.php';
        exit;
    }
}
