<?php

declare(strict_types=1);

/**
 * IDE Helper / Stub declarations for Static Analyzers (Intelephense, PHPStan, Psalm).
 *
 * CATATAN PENTING:
 * File ini TIDAK dieksekusi saat test berjalan (`if (false)`).
 * Fungsinya khusus memberikan metadata simbol kepada PHP Intelephense (VS Code)
 * agar tidak menampilkan garis merah "Undefined type intelephense(P10009)"
 * pada seluruh 36 controller yang di-alias secara dinamis oleh TestFileInterceptor.
 */
if (false) {
    class AdminTopikDosen
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class DosenTopikDosen
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class MahasiswaTopikDosen
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(string $id = ''): void {}
    }

    class AdminPengajuanJudul
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class DosenPengajuanJudul
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(string $id = ''): void {}
        public function accept(string $id = ''): void {}
        public function reject(string $id = ''): void {}
    }

    class MahasiswaPengajuanJudul
    {
        public function __construct() {}
        public function index(): void {}
        public function store(): void {}
    }

    class AdminPenjadwalanSempro
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class AdminPenjadwalanSkripsi
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class DosenPenjadwalanSempro
    {
        public function __construct() {}
        public function index(): void {}
    }

    class DosenPenjadwalanSkripsi
    {
        public function __construct() {}
        public function index(): void {}
    }

    class AdminPendaftaranSempro
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class MahasiswaPendaftaranSempro
    {
        public function __construct() {}
        public function index(): void {}
        public function uploadDraft(): void {}
        public function ajukan(): void {}
        public function daftar(): void {}
    }

    class AdminBimbinganSemproController
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class DosenBimbinganSemproController
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(string $id = ''): void {}
        public function accept(string $id = ''): void {}
        public function reject(string $id = ''): void {}
    }

    class MahasiswaBimbinganSempro
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class AdminBimbinganSkripsiController
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class DosenBimbinganSkripsiController
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(string $id = ''): void {}
        public function accept(string $id = ''): void {}
        public function reject(string $id = ''): void {}
    }

    class MahasiswaBimbinganSkripsi
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class AdminPenilaianSemproController
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class DosenPenilaianSemproController
    {
        public function __construct() {}
        public function legacyRedirect(): void {}
        public function index(string $id = ''): void {}
        public function start(string $id = ''): void {}
        public function saveDraft(string $id = ''): void {}
        public function close(string $id = ''): void {}
    }

    class AdminHasilSeminarController
    {
        public function __construct() {}
        public function index(): void {}
    }

    class DosenHasilSeminarController
    {
        public function __construct() {}
        public function index(): void {}
    }

    class MahasiswaRevisiSemproController
    {
        public function __construct() {}
        public function index(): void {}
        public function ajukan(): void {}
    }

    class DosenRevisiSemproController
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(string $id = ''): void {}
        public function terima(string $id = ''): void {}
        public function tolak(string $id = ''): void {}
    }

    class AdminRevisiSemproController
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class DosenPengajuanSkripsiController
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(string $id = ''): void {}
        public function approve(string $id = ''): void {}
        public function reject(string $id = ''): void {}
    }

    class MahasiswaPendaftaranSkripsiController
    {
        public function __construct() {}
        public function index(): void {}
        public function ajukan(): void {}
        public function daftar(): void {}
    }

    class AdminPendaftaranSkripsiController
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
        public function verifySertifikat(string $id = ''): void {}
    }

    class AdminPenilaianSkripsiController
    {
        public function __construct() {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }

    class DosenPenilaianSkripsiController
    {
        public function __construct() {}
        public function legacyRedirect(): void {}
        public function index(string $id = ''): void {}
        public function start(string $id = ''): void {}
        public function saveDraft(string $id = ''): void {}
        public function close(string $id = ''): void {}
    }

    class AdminHasilSkripsiController
    {
        public function __construct() {}
        public function index(): void {}
    }

    class DosenHasilSkripsiController
    {
        public function __construct() {}
        public function index(): void {}
    }

    class MahasiswaHasilSkripsiController
    {
        public function __construct() {}
        public function index(): void {}
        public function konfirmasi(): void {}
    }

    class MahasiswaRevisiSkripsiController
    {
        public function __construct() {}
        public function index(): void {}
        public function ajukan(): void {}
    }

    class DosenRevisiSkripsiController
    {
        public function __construct() {}
        public function index(): void {}
        public function detail(string $id = ''): void {}
        public function terima(string $id = ''): void {}
        public function tolak(string $id = ''): void {}
    }

    class AdminRevisiSkripsiController
    {
        public function __construct() {}
        public function legacyRedirect(): void {}
        public function index(): void {}
        public function create(): void {}
        public function detail(string $id = ''): void {}
        public function edit(string $id = ''): void {}
        public function store(): void {}
        public function update(string $id = ''): void {}
        public function delete(string $id = ''): void {}
    }
}
