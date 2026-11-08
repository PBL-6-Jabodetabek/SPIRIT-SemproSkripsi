<?php

/**
 * ============================================================================
 * SPIRIT Academic — Centralized Web Routing
 * ============================================================================
 *
 * Seluruh rute aplikasi didefinisikan secara eksplisit di file ini menggunakan
 * Route facade / Router engine.
 *
 * Sintaks yang didukung:
 * - Route::get($uri, $handler)
 * - Route::post($uri, $handler)
 * - Route::match($methods, $uri, $handler)
 * - Route::redirect($from, $to)
 * - Route::group($prefix, $callback)
 *
 * Handler format:
 * - 'Controller@action' (contoh: 'Dashboard@index')
 * - 'subfolder/Controller@action' (contoh: 'admin/Dosen@index')
 * - Closure / Callable function
 */

// ----------------------------------------------------------------------------
// 1. Dashboard & Root Landing
// ----------------------------------------------------------------------------
Route::get('/', 'Dashboard@index');
Route::get('/dashboard', 'Dashboard@index');

// ----------------------------------------------------------------------------
// 2. Autentikasi & Sesi
// ----------------------------------------------------------------------------
Route::get('/login', 'Login@index');
Route::post('/login', 'Login@authenticate');
Route::post('/login/authenticate', 'Login@authenticate');

// Logout mendukung GET maupun POST sesuai spesifikasi
Route::post('/logout', 'Logout@logout');

// ----------------------------------------------------------------------------
// 3. Profil Pengguna (Dosen, Mahasiswa, Admin)
// Mendukung URL /profil maupun /profile langsung tanpa 404
// ----------------------------------------------------------------------------
Route::get('/profil', 'Profile@index');
Route::get('/profile', 'Profile@index');

Route::get('/profil/edit', 'Profile@edit');
Route::get('/profil/edit/{id}', 'Profile@edit');

Route::post('/profil/update', 'Profile@update');
Route::post('/profil/update/{id}', 'Profile@update');

// ----------------------------------------------------------------------------
// Pengajuan Judul Mahasiswa
// ----------------------------------------------------------------------------
Route::get('/mahasiswa/dosen/topik', 'mahasiswa/MahasiswaTopikDosen@index');
Route::get('/mahasiswa/dosen/topik/{id}', 'mahasiswa/MahasiswaTopikDosen@detail');
Route::get('/mahasiswa/pengajuan-judul', 'mahasiswa/MahasiswaPengajuanJudul@index');
Route::post('/mahasiswa/pengajuan-judul', 'mahasiswa/MahasiswaPengajuanJudul@store');
// ----------------------------------------------------------------------------
// Bimbingan Mahasiswa
// ----------------------------------------------------------------------------
Route::get('/mahasiswa/bimbingan', 'mahasiswa/MahasiswaBimbingan@index');
Route::get('/bimbingan-sempro', 'mahasiswa/MahasiswaBimbingan@sempro');
Route::get('/bimbingan-skripsi', 'mahasiswa/MahasiswaBimbingan@skripsi');
// Alias lama yang digunakan menu mahasiswa.
Route::get('/pengajuan-judul', 'mahasiswa/MahasiswaPengajuanJudul@index');
Route::post('/pengajuan-judul', 'mahasiswa/MahasiswaPengajuanJudul@store');

// ----------------------------------------------------------------------------
// Bimbingan Mahasiswa (Sempro & Skripsi)
// ----------------------------------------------------------------------------
Route::group('/mahasiswa/sempro/bimbingan', function () {
    Route::get('/', 'mahasiswa/BimbinganSempro@index');
    Route::get('/create', 'mahasiswa/BimbinganSempro@create');
    Route::post('/store', 'mahasiswa/BimbinganSempro@store');
    Route::get('/{id}', 'mahasiswa/BimbinganSempro@detail');
    Route::get('/{id}/detail', 'mahasiswa/BimbinganSempro@detail');
    Route::get('/{id}/edit', 'mahasiswa/BimbinganSempro@edit');
    Route::post('/{id}/update', 'mahasiswa/BimbinganSempro@update');
    Route::post('/{id}/delete', 'mahasiswa/BimbinganSempro@delete');
});
Route::get('/bimbingan-sempro', 'mahasiswa/BimbinganSempro@index');

Route::group('/mahasiswa/skripsi/bimbingan', function () {
    Route::get('/', 'mahasiswa/BimbinganSkripsi@index');
    Route::get('/create', 'mahasiswa/BimbinganSkripsi@create');
    Route::post('/store', 'mahasiswa/BimbinganSkripsi@store');
    Route::get('/{id}', 'mahasiswa/BimbinganSkripsi@detail');
    Route::get('/{id}/detail', 'mahasiswa/BimbinganSkripsi@detail');
    Route::get('/{id}/edit', 'mahasiswa/BimbinganSkripsi@edit');
    Route::post('/{id}/update', 'mahasiswa/BimbinganSkripsi@update');
    Route::post('/{id}/delete', 'mahasiswa/BimbinganSkripsi@delete');
});
Route::get('/bimbingan-skripsi', 'mahasiswa/BimbinganSkripsi@index');

// Pengajuan pembimbing untuk dosen
Route::get('/dosen/pengajuan-bimbingan', 'dosen/PengajuanBimbingan@index');
Route::get('/dosen/pengajuan-bimbingan/{id}', 'dosen/PengajuanBimbingan@detail');
Route::post('/dosen/pengajuan-bimbingan/{id}/terima', 'dosen/PengajuanBimbingan@accept');
Route::post('/dosen/pengajuan-bimbingan/{id}/tolak', 'dosen/PengajuanBimbingan@reject');

// Pengelolaan topik dosen oleh dosen pemiliknya
Route::get('/dosen/topik', 'dosen/TopikDosen@index');
Route::get('/dosen/topik/create', 'dosen/TopikDosen@create');
Route::post('/dosen/topik/store', 'dosen/TopikDosen@store');
Route::get('/dosen/topik/{id}/edit', 'dosen/TopikDosen@edit');
Route::post('/dosen/topik/{id}/update', 'dosen/TopikDosen@update');
Route::post('/dosen/topik/{id}/delete', 'dosen/TopikDosen@delete');
Route::get('/dosen/topik/{id}', 'dosen/TopikDosen@detail');

// ----------------------------------------------------------------------------
// 4. Modul Admin: Topik Dosen (/admin/dosen/topik)
// Didefinisikan SEBELUM /admin/dosen/{id} agar tidak tertangkap oleh parameter wildcard dosen
// ----------------------------------------------------------------------------
Route::group('/admin/dosen/topik', function () {
    Route::get('/', 'admin/AdminTopikDosen@index');
    Route::get('/create', 'admin/AdminTopikDosen@create');
    Route::post('/store', 'admin/AdminTopikDosen@store');

    Route::get('/{id}', 'admin/AdminTopikDosen@detail');
    Route::get('/{id}/detail', 'admin/AdminTopikDosen@detail');

    Route::get('/{id}/edit', 'admin/AdminTopikDosen@edit');
    Route::post('/{id}/update', 'admin/AdminTopikDosen@update');
    Route::post('/{id}/delete', 'admin/AdminTopikDosen@delete'); 
});

// ----------------------------------------------------------------------------
// 5. Modul Admin: Manajemen Akun Dosen (/admin/dosen)
// ----------------------------------------------------------------------------
Route::group('/admin/dosen', function () {
    Route::get('/', 'admin/Dosen@index');
    Route::get('/create', 'admin/Dosen@create');
    Route::post('/store', 'admin/Dosen@store');

    Route::get('/{id}', 'admin/Dosen@detail');
    Route::get('/{id}/detail', 'admin/Dosen@detail');

    Route::get('/{id}/edit', 'admin/Dosen@edit');
    Route::post('/{id}/update', 'admin/Dosen@update');
    Route::post('/{id}/delete', 'admin/Dosen@delete');
});

// ----------------------------------------------------------------------------
// 6. Modul Admin: Manajemen Akun Mahasiswa (/admin/mahasiswa)
// ----------------------------------------------------------------------------
Route::group('/admin/mahasiswa', function () {
    Route::get('/', 'admin/Mahasiswa@index');
    Route::get('/create', 'admin/Mahasiswa@create');
    Route::post('/store', 'admin/Mahasiswa@store');

    Route::get('/{id}', 'admin/Mahasiswa@detail');
    Route::get('/{id}/detail', 'admin/Mahasiswa@detail');

    Route::get('/{id}/edit', 'admin/Mahasiswa@edit');
    Route::post('/{id}/update', 'admin/Mahasiswa@update');
    Route::post('/{id}/delete', 'admin/Mahasiswa@delete');
});

// ----------------------------------------------------------------------------
// 7. Modul Admin: Pengajuan Judul (/admin/pengajuan-judul)
// ----------------------------------------------------------------------------
Route::group('/admin/pengajuan-judul', function () {
    Route::get('/', 'admin/PengajuanJudul@index');
    Route::get('/create', 'admin/PengajuanJudul@create');
    Route::post('/store', 'admin/PengajuanJudul@store');

    Route::get('/{id}', 'admin/PengajuanJudul@detail');
    Route::get('/{id}/edit', 'admin/PengajuanJudul@edit');
    Route::post('/{id}/update', 'admin/PengajuanJudul@update');
    Route::post('/{id}/delete', 'admin/PengajuanJudul@delete');
});

// ----------------------------------------------------------------------------
// 8. Modul Admin: Program Studi (/admin/prodi)
// ----------------------------------------------------------------------------
Route::group('/admin/prodi', function () {
    Route::get('/', 'admin/Prodi@index');
    Route::get('/create', 'admin/Prodi@create');
    Route::post('/store', 'admin/Prodi@store');

    Route::get('/{id}', 'admin/Prodi@detail');
    Route::get('/{id}/detail', 'admin/Prodi@detail');

    Route::get('/{id}/edit', 'admin/Prodi@edit');
    Route::post('/{id}/update', 'admin/Prodi@update');
    Route::post('/{id}/delete', 'admin/Prodi@delete');
});

// ----------------------------------------------------------------------------
// 9. Modul Admin: Rubrik Penilaian (/admin/rubrik)
// ----------------------------------------------------------------------------
Route::group('/admin/rubrik', function () {
    Route::get('/', 'admin/Rubrik@index');
    Route::get('/create', 'admin/Rubrik@create');
    Route::post('/store', 'admin/Rubrik@store');

    Route::get('/{id}', 'admin/Rubrik@detail');
    Route::get('/{id}/edit', 'admin/Rubrik@edit');
    Route::post('/{id}/update', 'admin/Rubrik@update');
    Route::post('/{id}/delete', 'admin/Rubrik@delete');

    Route::get('/{rubrikId}/komponen/create', 'admin/Rubrik@createComponent');
    Route::post('/{rubrikId}/komponen/store', 'admin/Rubrik@storeComponent');
    Route::get('/{rubrikId}/komponen/{id}/edit', 'admin/Rubrik@editComponent');
    Route::post('/{rubrikId}/komponen/{id}/update', 'admin/Rubrik@updateComponent');
    Route::post('/{rubrikId}/komponen/{id}/delete', 'admin/Rubrik@deleteComponent');
});

// ----------------------------------------------------------------------------
// 10. Modul Admin: Tahun Akademik (/admin/tahun-akademik)
// ----------------------------------------------------------------------------
Route::group('/admin/tahun-akademik', function () {
    Route::get('/', 'admin/TahunAkademik@index');
    Route::get('/create', 'admin/TahunAkademik@create');
    Route::post('/store', 'admin/TahunAkademik@store');

    Route::get('/{id}', 'admin/TahunAkademik@detail');
    Route::get('/{id}/detail', 'admin/TahunAkademik@detail');

    Route::get('/{id}/edit', 'admin/TahunAkademik@edit');
    Route::post('/{id}/update', 'admin/TahunAkademik@update');
    Route::post('/{id}/delete', 'admin/TahunAkademik@delete');
});

// ----------------------------------------------------------------------------
// 11. Modul Admin: Jejak Audit / Audit Trail (/admin/jejak-audit)
// ----------------------------------------------------------------------------
Route::group('/admin/jejak-audit', function () {
    Route::get('/', 'admin/AuditTrail@index');
    Route::get('/{id}/detail', 'admin/AuditTrail@detail');
    Route::get('/{id}', 'admin/AuditTrail@detail');
});


// ----------------------------------------------------------------------------
// 12. Halaman Khusus / Error System
// ----------------------------------------------------------------------------
Route::get('/forbidden', 'Forbidden@index');

