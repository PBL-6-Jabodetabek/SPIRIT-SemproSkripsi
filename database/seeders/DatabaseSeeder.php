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
        // Daftarkan seeder di sini, contoh:
        // $this->call([
        //     UserSeeder::class,
        // ]);

        $this->call([
            UserSeeder::class,
            ProdiSeeder::class,
            DummyDosenSeeder::class,
            DummyMahasiswaSeeder::class,
        ]);
    }
}