<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(PDO $pdo): void
    {
        $this->call([
            ProdiSeeder::class,
            DummyTahunAkademikSeeder::class,
            UserSeeder::class,
            DummyDosenSeeder::class,
            DummyMahasiswaSeeder::class,
            DummyTopikSeeder::class,
            DummyPenjadwalanSeeder::class,
        ]);
    }
}
