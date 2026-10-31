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
// 4. Modul Admin: Topik Dosen (/admin/dosen/topik)
// Didefinisikan SEBELUM /admin/dosen/{id} agar tidak tertangkap oleh parameter wildcard dosen
// ----------------------------------------------------------------------------
Route::group('/admin/dosen/topik', function () {
    Route::get('/', 'admin/AdminTopikDosen@index');
    Route::get('/create', 'admin/AdminTopikDosen@create');
    Route::post('/store', 'admin/AdminTopikDosen@store');

    Route::get('/{id}', 'admin/AdminTopikDosen@detail');
    Route::get('/{id}/detail', 'admin/AdminTopikDosen@detail');

    Route::get('/{id}/edit', 'admin/AdminTopikDosen@edit');;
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
// 7. Modul Admin: Program Studi (/admin/prodi)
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
// 8. Modul Admin: Tahun Akademik (/admin/tahun-akademik)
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
// 9. Modul Admin: Jejak Audit / Audit Trail (/admin/jejak-audit)
// ----------------------------------------------------------------------------
Route::group('/admin/jejak-audit', function () {
    Route::get('/', 'admin/AuditTrail@index');
    Route::get('/{id}/detail', 'admin/AuditTrail@detail');
    Route::get('/{id}', 'admin/AuditTrail@detail');
});


// ----------------------------------------------------------------------------
// 10. Halaman Khusus / Error System
// ----------------------------------------------------------------------------
Route::get('/forbidden', 'Forbidden@index');

