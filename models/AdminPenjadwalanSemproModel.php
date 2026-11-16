<?php

require_once __DIR__ . '/AdminPenjadwalanModel.php';

/**
 * Model penjadwalan khusus Seminar Proposal (type = 'sempro').
 * Mewarisi seluruh logika dari AdminPenjadwalanModel,
 * namun getAll() dan getStudentOptions() hanya mengembalikan data bertipe 'sempro'.
 */
class AdminPenjadwalanSemproModel extends AdminPenjadwalanModel
{
    public const TYPE = 'sempro';

    /**
     * Ambil seluruh jadwal Seminar Proposal.
     */
    public function getAll(string $search = ''): array
    {
        return $this->getAllByType(self::TYPE, $search);
    }

    /**
     * Ambil daftar mahasiswa yang relevan untuk Seminar Proposal.
     * Hanya mahasiswa yang status tugas akhirnya bukan skripsi/sidang.
     */
    public function getStudentOptions(): array
    {
        return $this->getStudentOptionsByType(self::TYPE);
    }

    /**
     * Ambil daftar lokasi daring saja (untuk sempro).
     */
    public function getLokasiOptions(): array
    {
        return $this->getLokasiOptionsByType(self::TYPE);
    }
}
