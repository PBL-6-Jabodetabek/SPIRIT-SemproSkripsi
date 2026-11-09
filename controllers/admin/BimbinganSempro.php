<?php
require_once __DIR__ . '/AdminBimbinganController.php';
require_once __DIR__ . '/../../models/AdminBimbinganSempro.php';

class BimbinganSempro extends AdminBimbinganController
{
    protected function makeModel(): AdminBimbinganSempro { return new AdminBimbinganSempro(); }
    protected function routePath(): string { return '/admin/sempro/bimbingan'; }
    protected function viewFolder(): string { return 'bimbingan-sempro'; }
    protected function pageTitle(): string { return 'Bimbingan Sempro'; }
}
