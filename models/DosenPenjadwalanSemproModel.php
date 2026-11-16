<?php

require_once __DIR__ . '/DosenPenjadwalanModel.php';

/**
 * Model penjadwalan khusus Dosen Penguji Seminar Proposal (type = 'sempro').
 */
class DosenPenjadwalanSemproModel extends DosenPenjadwalanModel
{
    public const TYPE = 'sempro';

    /**
     * Ambil jadwal menguji khusus Seminar Proposal.
     */
    public function getSchedulesForExaminer(string $dosenId): array
    {
        return $this->getSchedulesForExaminerByType($dosenId, self::TYPE);
    }
}
