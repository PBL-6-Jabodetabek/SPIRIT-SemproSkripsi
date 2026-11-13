<?php
require_once __DIR__ . '/AdminBimbinganSempro.php';

class AdminBimbinganSkripsi extends AdminBimbinganSempro
{
    protected function type(): string { return 'skripsi'; }
}
