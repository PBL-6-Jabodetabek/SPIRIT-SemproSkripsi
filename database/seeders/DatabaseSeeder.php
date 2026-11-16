<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

require_once dirname(__DIR__, 2) . '/core/Env.php';

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database safely based on `APP_ENV`.
     *
     * Technical Sketch:
     * - Production Guard: In `APP_ENV=production`, only runs master data seeders (`ProdiSeeder`)
     *   and skips `UserSeeder` plus all `Dummy*Seeder` classes carrying hardcoded development passwords.
     *
     * @param PDO $pdo Active database connection
     * @return void
     */
    public function run(PDO $pdo): void
    {
        $this->call([
            ProdiSeeder::class,
        ]);

        if (strtolower((string) env('APP_ENV', 'local')) === 'production') {
            echo "\tINFO | APP_ENV=production terdeteksi: UserSeeder dan Dummy*Seeder dilewati.\n";
            return;
        }

        $this->call([
            DummyTahunAkademikSeeder::class,
            UserSeeder::class,
            DummyDosenSeeder::class,
            DummyMahasiswaSeeder::class,
            DummyTopikSeeder::class,
            DummyPenjadwalanSeeder::class,
        ]);
    }
}
