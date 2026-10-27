# Panduan Command CLI Jabodetabek

Tool CLI `jabodetabek` adalah utilitas baris perintah bawaan project ini (terinspirasi dari konsep *Artisan* pada Laravel) untuk mempermudah manajemen skema database, data awal (seeding), dan pembuatan boilerplate MVC tanpa harus menulis query atau file manual berulang kali.

Jalankan perintah ini melalui terminal di direktori root project:
```bash
php jabodetabek <command> [options]
```

---

## Ringkasan Perintah (Quick Reference)

| Command | Keterangan |
| :--- | :--- |
| `php jabodetabek` | Menampilkan menu bantuan dan daftar perintah yang tersedia |
| **Migration** | |
| `php jabodetabek make:migration <nama>` | Membuat file migration baru |
| `php jabodetabek migrate` atau `migrate:up` | Menjalankan seluruh file migration skema database |
| `php jabodetabek migrate:rollback` | Membatalkan / rollback seluruh migration (menjalankan method `down`) |
| `php jabodetabek migrate:fresh` | Drop semua tabel yang ada, lalu jalankan seluruh migration dari nol |
| `php jabodetabek migrate:refresh` | Rollback seluruh migration, lalu jalankan ulang seluruh migration |
| **Seeder** | |
| `php jabodetabek make:seeder <Nama>` | Membuat file class seeder baru |
| `php jabodetabek db:seed` | Menjalankan seeder utama (`DatabaseSeeder`) |
| `php jabodetabek db:seed --class=<Nama>` | Menjalankan class seeder tertentu secara langsung |
| **Migrate + Seed** | |
| `php jabodetabek migrate:fresh --seed` | Hapus semua tabel, buat ulang skema, lalu jalankan seeder |
| `php jabodetabek migrate:refresh --seed`| Rollback migrasi, terapkan ulang, lalu jalankan seeder |
| `php jabodetabek migrate --seed` | Jalankan migrasi skema, lalu jalankan seeder |
| **MVC Generator** | |
| `php jabodetabek make:mvc <Name>` | Men-generate Model, Controller, dan Views CRUD lengkap |

---

## 1. Migration (Manajemen Skema Database)

File migration disimpan pada direktori:
```
database/migrations/
```
Setiap file migration memiliki method `up(PDO $pdo)` untuk membuat/mengubah tabel dan `down(PDO $pdo)` untuk membatalkan perubahan tersebut.

### 1.1 Membuat File Migration Baru
```bash
php jabodetabek make:migration create_categories_table
```
atau untuk alter tabel:
```bash
php jabodetabek make:migration alter_users_add_avatar
```

> **Tip:** Jika nama migration menggunakan format `create_<nama_tabel>_table`, CLI akan secara otomatis menyiapkan boilerplate `CREATE TABLE` dan `DROP TABLE IF EXISTS`.

### 1.2 Menjalankan Migration
```bash
php jabodetabek migrate
# atau
php jabodetabek migrate:up
```
Mengeksekusi method `up(PDO $pdo)` pada seluruh file migration sesuai urutan nama file (timestamp).

### 1.3 Rollback Migration
```bash
php jabodetabek migrate:rollback
```
Mengeksekusi method `down(PDO $pdo)` pada seluruh file migration dengan urutan terbalik (dari yang terbaru ke yang terlama).

### 1.4 Migrate Fresh
```bash
php jabodetabek migrate:fresh
```
Menghapus seluruh tabel dan constraint yang ada di database (driver MySQL maupun PostgreSQL), lalu menjalankan seluruh migration dari awal. Sangat berguna ketika Anda ingin mereset total database lokal.

### 1.5 Migrate Refresh
```bash
php jabodetabek migrate:refresh
```
Menjalankan seluruh method `down()` untuk membatalkan skema, lalu segera menjalankan kembali seluruh method `up()`.

---

## 2. Seeders (Pengisian Data Awal)

File seeder disimpan pada direktori:
```
database/seeders/
```
Setiap seeder meng-extend base class `Seeder` dan mengimplementasikan method `run(PDO $pdo): void`.

### 2.1 Membuat Seeder Baru
```bash
php jabodetabek make:seeder UserSeeder
```
Perintah ini akan membuat file `database/seeders/UserSeeder.php`:
```php
<?php

if (!class_exists('Seeder')) {
    require_once dirname(__DIR__, 2) . '/tools/make-seeder.php';
}

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(PDO $pdo): void
    {
        $stmt = $pdo->prepare("INSERT INTO users (id, email, password_hash, role) VALUES (gen_random_uuid(), ?, ?, ?)");
        $stmt->execute([
            'admin@spirit.ac.id',
            password_hash('admin#123', PASSWORD_BCRYPT),
            'admin'
        ]);
    }
}
```

### 2.2 Menjalankan Seeder Utama (`DatabaseSeeder`)
```bash
php jabodetabek db:seed
```
Secara default akan mengeksekusi class `DatabaseSeeder` di `database/seeders/DatabaseSeeder.php`.

Di dalam `DatabaseSeeder`, Anda dapat memanggil seeder lain menggunakan `$this->call(...)`:
```php
class DatabaseSeeder extends Seeder
{
    public function run(PDO $pdo): void
    {
        $this->call([
            UserSeeder::class,
            ProdiSeeder::class,
        ]);
    }
}
```

### 2.3 Menjalankan Seeder Tertentu
Jika ingin menjalankan seeder spesifik tanpa menjalankan seluruh isi `DatabaseSeeder`:
```bash
php jabodetabek db:seed --class=UserSeeder
```
*(Bisa juga ditulis `php jabodetabek db:seed --class=UserSeeder.php`)*

---

## 3. Kombinasi Migration & Seeding

Anda dapat menambahkan flag `--seed` pada perintah migrasi agar database langsung terisi data uji/data awal:

### 3.1 Migrate Fresh lalu Seed
```bash
php jabodetabek migrate:fresh --seed
```
Alur eksekusi:
1. Drop semua tabel database.
2. Jalankan seluruh migration secara berurutan.
3. Jalankan `DatabaseSeeder`.

### 3.2 Migrate Refresh lalu Seed
```bash
php jabodetabek migrate:refresh --seed
```
Alur eksekusi:
1. Rollback seluruh migration yang ada.
2. Terapkan ulang seluruh migration.
3. Jalankan `DatabaseSeeder`.

### 3.3 Migrate lalu Seed
```bash
php jabodetabek migrate --seed
```

> **Opsi Lanjutan:** Anda juga dapat menggabungkan flag `--class` dengan `--seed`, contoh:
> ```bash
> php jabodetabek migrate:fresh --seed --class=UserSeeder
> ```

---

## 4. Generator Resource MVC (`make:mvc`)

Untuk mempercepat pembuatan fitur baru berformat MVC lengkap:
```bash
php jabodetabek make:mvc Categories
```

Generator ini akan membuat 4 file sekaligus:
1. **Model**: `models/CategoriesModel.php` (Query CRUD dasar dengan UUID)
2. **Controller**: `controllers/Categories.php` (Action: `index`, `create`, `store`, `edit`, `update`, `delete`)
3. **View Tabel**: `views/categories/index.php` (Tampilan daftar data dengan Bootstrap 5)
4. **View Form**: `views/categories/form.php` (Form tambah & edit data)

Setelah di-generate, URL routing otomatis aktif:
- `GET  /categories` &rarr; Menampilkan data
- `GET  /categories/create` &rarr; Form tambah
- `POST /categories/store` &rarr; Simpan data baru
- `GET  /categories/{id}/edit` &rarr; Form edit
- `POST /categories/{id}/update` &rarr; Perbarui data
- `POST /categories/{id}/delete` &rarr; Hapus data

---

## 5. Tips & Troubleshooting

1. **Error: `nilai kunci ganda melanggar batasan unik` (Unique Violation)**
   - Terjadi jika Anda menjalankan `db:seed` berulang kali padahal data dengan email / identifier yang sama sudah pernah dimasukkan.
   - **Solusi:** Gunakan `php jabodetabek migrate:fresh --seed` untuk membersihkan data lama sebelum mengisinya kembali.

2. **Error: `relasi / tabel tidak ada`**
   - Terjadi jika Anda menjalankan `db:seed` saat database dalam keadaan kosong (belum di-migrate).
   - **Solusi:** Jalankan `php jabodetabek migrate` atau `php jabodetabek migrate:fresh` terlebih dahulu.

3. **Autoloading & Dependensi**
   - Di dalam seeder, Anda dapat menggunakan library bawaan composer seperti `Ramsey\Uuid\Uuid` atau fungsi PHP seperti `password_hash()`.
