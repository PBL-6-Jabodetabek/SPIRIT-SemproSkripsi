<?php

require_once __DIR__ . '/DosenPenjadwalanModel.php';

/**
 * Model penjadwalan khusus Dosen Penguji Sidang Skripsi (type = 'skripsi').
 */
class DosenPenjadwalanSkripsiModel extends DosenPenjadwalanModel
{
    public const TYPE = 'skripsi';

    /**
     * Ambil jadwal menguji khusus Sidang Skripsi.
     */
    public function getSchedulesForExaminer(string $dosenId): array
    {
        return $this->getSchedulesForExaminerByType($dosenId, self::TYPE);
    }
}
