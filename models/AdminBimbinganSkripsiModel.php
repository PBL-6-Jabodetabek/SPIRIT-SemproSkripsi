<?php
require_once __DIR__ . '/AdminBimbinganSemproModel.php';

class AdminBimbinganSkripsiModel extends AdminBimbinganSemproModel
{
    protected function type(): string { return 'skripsi'; }
}
