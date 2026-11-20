<?php

require_once __DIR__ . '/AdminPenjadwalanModel.php';

/**
 * Model penjadwalan khusus Sidang Skripsi (type = 'skripsi').
 * Mewarisi seluruh logika dari AdminPenjadwalanModel,
 * namun getAll() dan getStudentOptions() hanya mengembalikan data bertipe 'skripsi'.
 */
class AdminPenjadwalanSkripsiModel extends AdminPenjadwalanModel
{
    public const TYPE = 'skripsi';

    /**
     * Ambil seluruh jadwal Sidang Skripsi.
     */
    public function getAll(string $search = ''): array
    {
        return $this->getAllByType(self::TYPE, $search);
    }

    /**
     * Ambil daftar mahasiswa yang relevan untuk Sidang Skripsi.
     */
    public function getStudentOptions(): array
    {
        return $this->getStudentOptionsByType(self::TYPE);
    }

    /**
     * Ambil daftar lokasi luring dan daring (untuk skripsi).
     */
    public function getLokasiOptions(): array
    {
        return $this->getLokasiOptionsByType(self::TYPE);
    }
}
