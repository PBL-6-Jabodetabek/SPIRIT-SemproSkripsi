<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

require_once __DIR__ . '/AdminSeeder.php';
require_once __DIR__ . '/DummyProdiSeeder.php';
require_once __DIR__ . '/DummyTahunAkademikSeeder.php';
require_once __DIR__ . '/DummyLokasiSeeder.php';
require_once __DIR__ . '/DummyRubrikPenilaianSeeder.php';
require_once __DIR__ . '/DummyKomponenPenilaianSeeder.php';
require_once __DIR__ . '/DummyDosenSeeder.php';
require_once __DIR__ . '/DummyMahasiswaSeeder.php';
require_once __DIR__ . '/DummyTopikDosenSeeder.php';

class DatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public function run(PDO $pdo): void
    {
        $this->call([
            AdminSeeder::class,
            DummyProdiSeeder::class,
            DummyTahunAkademikSeeder::class,
            DummyLokasiSeeder::class,
            DummyRubrikPenilaianSeeder::class,
            DummyKomponenPenilaianSeeder::class,
            DummyDosenSeeder::class,
            DummyMahasiswaSeeder::class,
            DummyTopikDosenSeeder::class,
        ]);
    }
}
