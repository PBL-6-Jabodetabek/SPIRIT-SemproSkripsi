<?php
require_once __DIR__ . '/AdminBimbinganController.php';
require_once __DIR__ . '/../../models/AdminBimbinganSkripsi.php';

class BimbinganSkripsi extends AdminBimbinganController
{
    protected function makeModel(): AdminBimbinganSempro { return new AdminBimbinganSkripsi(); }
    protected function routePath(): string { return '/admin/skripsi/bimbingan'; }
    protected function viewFolder(): string { return 'bimbingan-skripsi'; }
    protected function pageTitle(): string { return 'Bimbingan Skripsi'; }
}
