<?php

declare(strict_types=1);

/**
 * IDE Helper / Stub declarations for Static Analyzers (Intelephense, PHPStan, Psalm).
 *
 * CATATAN PENTING:
 * File ini TIDAK dieksekusi saat test berjalan (`if (false)`).
 * Fungsinya khusus memberikan metadata simbol kepada PHP Intelephense (VS Code)
 * agar tidak menampilkan garis merah "Undefined type intelephense(P10009)"
 * pada controller yang di-alias secara dinamis oleh TestFileInterceptor.
 */
if (false) {
    class MahasiswaPengajuanJudul
    {
        public function __construct() {}
        public function index(): void {}
        public function store(): void {}
    }

    class AdminPengajuanJudul
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(): void {}
        public function store(): void {}
    }

    class DosenPengajuanJudul
    {
        public function __construct() {}
        public function index(): void {}
        public function verifikasi(): void {}
    }

    class MahasiswaTopikDosen
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(): void {}
    }

    class AdminTopikDosen
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(): void {}
        public function store(): void {}
    }

    class DosenTopikDosen
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(): void {}
        public function store(): void {}
        public function update(): void {}
        public function delete(): void {}
    }

    class PublicDosenRedirectController
    {
        public function __construct() {}
    }

    class PublicMahasiswaRedirectController
    {
        public function __construct() {}
    }
}

