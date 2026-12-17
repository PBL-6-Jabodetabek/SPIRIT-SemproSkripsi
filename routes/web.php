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
// Mendukung URL /profil langsung tanpa 404

// ----------------------------------------------------------------------------
Route::get('/profil', 'Profile@index');

Route::get('/profil/edit', 'Profile@edit');
Route::get('/profil/edit/{id}', 'Profile@edit');

Route::post('/profil/update', 'Profile@update');
Route::post('/profil/update/{id}', 'Profile@update');
Route::post('/profil/sertifikat/upload', 'Profile@uploadSertifikat');
Route::post('/profil/sertifikat/delete', 'Profile@deleteSertifikat');

// ----------------------------------------------------------------------------
// Pengajuan Judul Mahasiswa
// ----------------------------------------------------------------------------
Route::get('/mahasiswa/dosen/topik', 'mahasiswa/TopikDosen@index');
Route::get('/mahasiswa/dosen/topik/{id}', 'mahasiswa/TopikDosen@detail');
Route::get('/mahasiswa/pengajuan-judul', 'mahasiswa/PengajuanJudul@index');
Route::post('/mahasiswa/pengajuan-judul', 'mahasiswa/PengajuanJudul@store');
// ----------------------------------------------------------------------------
// Bimbingan Mahasiswa
// ----------------------------------------------------------------------------
// Alias lama yang digunakan menu mahasiswa.
Route::get('/pengajuan-judul', 'mahasiswa/PengajuanJudul@index');
Route::post('/pengajuan-judul', 'mahasiswa/PengajuanJudul@store');

// ----------------------------------------------------------------------------
// Bimbingan Mahasiswa (Sempro & Skripsi)
// ----------------------------------------------------------------------------
Route::group('/mahasiswa/sempro/pendaftaran', function () {
    Route::get('/', 'mahasiswa/PendaftaranSempro@index');
    Route::post('/upload-draft', 'mahasiswa/PendaftaranSempro@uploadDraft');
    Route::post('/ajukan', 'mahasiswa/PendaftaranSempro@ajukan');
    Route::post('/daftar', 'mahasiswa/PendaftaranSempro@daftar');
});
Route::get('/hasil-sempro', 'mahasiswa/HasilSempro@index');
Route::get('/mahasiswa/sempro/hasil', 'mahasiswa/HasilSempro@index');
Route::get('/mahasiswa/sempro/hasil/berita-acara', 'mahasiswa/HasilSempro@downloadBeritaAcara');
Route::get('/hasil-skripsi', 'mahasiswa/HasilSkripsi@index');
Route::get('/mahasiswa/skripsi/hasil', 'mahasiswa/HasilSkripsi@index');
Route::get('/mahasiswa/skripsi/hasil/sk', 'mahasiswa/HasilSkripsi@downloadSk');
Route::get('/mahasiswa/skripsi/hasil/berita-acara', 'mahasiswa/HasilSkripsi@downloadBeritaAcara');
Route::post('/mahasiswa/skripsi/hasil/konfirmasi', 'mahasiswa/HasilSkripsi@konfirmasi');

Route::get('/dosen/hasil-seminar', 'dosen/HasilPenilaianSempro@index');
Route::get('/dosen/sempro/hasil', 'dosen/HasilPenilaianSempro@index');
Route::get('/dosen/sempro/hasil/{id}/berita-acara', 'dosen/HasilPenilaianSempro@downloadBeritaAcara');
Route::get('/dosen/sempro/hasil/{id}', 'dosen/HasilPenilaianSempro@detail');
Route::get('/dosen/hasil-skripsi', 'dosen/HasilPenilaianSkripsi@index');
Route::get('/dosen/skripsi/hasil', 'dosen/HasilPenilaianSkripsi@index');
Route::get('/dosen/skripsi/hasil/{id}/berita-acara', 'dosen/HasilPenilaianSkripsi@downloadBeritaAcara');
Route::get('/dosen/skripsi/hasil/{id}', 'dosen/HasilPenilaianSkripsi@detail');

Route::get('/admin/hasil-seminar', 'admin/HasilPenilaianSempro@index');
Route::group('/admin/sempro/hasil', function () {
    Route::get('/', 'admin/HasilPenilaianSempro@index');
    Route::get('/export', 'admin/HasilPenilaianSempro@export');
    Route::get('/create', 'admin/HasilPenilaianSempro@create');
    Route::post('/store', 'admin/HasilPenilaianSempro@store');
    Route::get('/{id}/edit', 'admin/HasilPenilaianSempro@edit');
    Route::post('/{id}/update', 'admin/HasilPenilaianSempro@update');
    Route::post('/{id}/delete', 'admin/HasilPenilaianSempro@delete');
    Route::get('/{id}/berita-acara', 'admin/HasilPenilaianSempro@downloadBeritaAcara');
    Route::get('/{id}', 'admin/HasilPenilaianSempro@detail');
});

Route::get('/admin/hasil-skripsi', 'admin/HasilPenilaianSkripsi@index');
Route::group('/admin/skripsi/hasil', function () {
    Route::get('/', 'admin/HasilPenilaianSkripsi@index');
    Route::get('/export', 'admin/HasilPenilaianSkripsi@export');
    Route::get('/create', 'admin/HasilPenilaianSkripsi@create');
    Route::post('/store', 'admin/HasilPenilaianSkripsi@store');
    Route::get('/{id}/edit', 'admin/HasilPenilaianSkripsi@edit');
    Route::post('/{id}/update', 'admin/HasilPenilaianSkripsi@update');
    Route::post('/{id}/delete', 'admin/HasilPenilaianSkripsi@delete');
    Route::get('/{id}/sk', 'admin/HasilPenilaianSkripsi@downloadSk');
    Route::get('/{id}/berita-acara', 'admin/HasilPenilaianSkripsi@downloadBeritaAcara');
    Route::get('/{id}', 'admin/HasilPenilaianSkripsi@detail');
});

// Revisi Seminar Proposal Mahasiswa
Route::get('/mahasiswa/sempro/revisi', 'mahasiswa/RevisiSempro@index');
Route::post('/mahasiswa/sempro/revisi/ajukan', 'mahasiswa/RevisiSempro@ajukan');
Route::post('/mahasiswa/sempro/revisi/store', 'mahasiswa/RevisiSempro@ajukan');

// Revisi Sidang Skripsi Mahasiswa
Route::get('/mahasiswa/skripsi/revisi', 'mahasiswa/RevisiSkripsi@index');
Route::post('/mahasiswa/skripsi/revisi/ajukan', 'mahasiswa/RevisiSkripsi@ajukan');
Route::post('/mahasiswa/skripsi/revisi/store', 'mahasiswa/RevisiSkripsi@ajukan');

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

// Pendaftaran Sidang Skripsi untuk Mahasiswa
Route::group('/mahasiswa/skripsi/pendaftaran', function () {
    Route::get('/', 'mahasiswa/PendaftaranSkripsi@index');
    Route::post('/ajukan', 'mahasiswa/PendaftaranSkripsi@ajukan');
    Route::post('/daftar', 'mahasiswa/PendaftaranSkripsi@daftar');
});

// Pengajuan pembimbing untuk dosen
Route::get('/dosen/pengajuan-judul', 'dosen/PengajuanJudul@index');
Route::get('/dosen/pengajuan-judul/{id}', 'dosen/PengajuanJudul@detail');
Route::post('/dosen/pengajuan-judul/{id}/terima', 'dosen/PengajuanJudul@accept');
Route::post('/dosen/pengajuan-judul/{id}/tolak', 'dosen/PengajuanJudul@reject');

// Manajemen bimbingan oleh admin
Route::get('/admin/sempro/bimbingan', 'admin/BimbinganSempro@index');
Route::get('/admin/sempro/bimbingan/create', 'admin/BimbinganSempro@create');
Route::post('/admin/sempro/bimbingan/store', 'admin/BimbinganSempro@store');
Route::get('/admin/sempro/bimbingan/{id}/edit', 'admin/BimbinganSempro@edit');
Route::post('/admin/sempro/bimbingan/{id}/update', 'admin/BimbinganSempro@update');

Route::post('/admin/sempro/bimbingan/{id}/delete', 'admin/BimbinganSempro@delete');
Route::get('/admin/sempro/bimbingan/{id}', 'admin/BimbinganSempro@detail');

Route::get('/admin/skripsi/bimbingan', 'admin/BimbinganSkripsi@index');
Route::get('/admin/skripsi/bimbingan/create', 'admin/BimbinganSkripsi@create');
Route::post('/admin/skripsi/bimbingan/store', 'admin/BimbinganSkripsi@store');
Route::get('/admin/skripsi/bimbingan/{id}/edit', 'admin/BimbinganSkripsi@edit');
Route::post('/admin/skripsi/bimbingan/{id}/update', 'admin/BimbinganSkripsi@update');
Route::post('/admin/skripsi/bimbingan/{id}/delete', 'admin/BimbinganSkripsi@delete');
Route::get('/admin/skripsi/bimbingan/{id}', 'admin/BimbinganSkripsi@detail');

// Bimbingan Sempro dan Skripsi untuk dosen pembimbing
Route::get('/penilaian-sempro', 'dosen/PenilaianSempro@legacyRedirect');
Route::get('/dosen/penjadwalan', 'dosen/PenjadwalanSempro@index');
Route::get('/dosen/sempro/penjadwalan', 'dosen/PenjadwalanSempro@index');
Route::get('/dosen/sempro/penjadwalan/{id}/nilai', 'dosen/PenilaianSempro@index');
Route::get('/dosen/sempro/penjadwalan/{id}/nilai/status', 'dosen/PenilaianSempro@status');
Route::get('/dosen/sempro/penjadwalan/{id}/nilai/berita-acara/{taId}', 'dosen/PenilaianSempro@downloadBeritaAcara');
Route::post('/dosen/sempro/penjadwalan/{id}/nilai/mulai', 'dosen/PenilaianSempro@start');
Route::post('/dosen/sempro/penjadwalan/{id}/nilai/simpan', 'dosen/PenilaianSempro@saveDraft');
Route::post('/dosen/sempro/penjadwalan/{id}/nilai/tutup', 'dosen/PenilaianSempro@close');
Route::get('/dosen/skripsi/penjadwalan', 'dosen/PenjadwalanSkripsi@index');
Route::get('/penilaian-skripsi', 'dosen/PenilaianSkripsi@legacyRedirect');
Route::get('/dosen/skripsi/penjadwalan/{id}/nilai', 'dosen/PenilaianSkripsi@index');
Route::get('/dosen/skripsi/penjadwalan/{id}/nilai/draf', 'dosen/PenilaianSkripsi@draft');
Route::get('/dosen/skripsi/penjadwalan/{id}/nilai/status', 'dosen/PenilaianSkripsi@status');
Route::get('/dosen/skripsi/penjadwalan/{id}/nilai/sk/{taId}', 'dosen/PenilaianSkripsi@downloadSk');
Route::get('/dosen/skripsi/penjadwalan/{id}/nilai/berita-acara/{taId}', 'dosen/PenilaianSkripsi@downloadBeritaAcara');
Route::post('/dosen/skripsi/penjadwalan/{id}/nilai/mulai', 'dosen/PenilaianSkripsi@start');
Route::post('/dosen/skripsi/penjadwalan/{id}/nilai/simpan', 'dosen/PenilaianSkripsi@saveDraft');
Route::post('/dosen/skripsi/penjadwalan/{id}/nilai/kirim-draf', 'dosen/PenilaianSkripsi@sendDraft');
Route::post('/dosen/skripsi/penjadwalan/{id}/nilai/tutup', 'dosen/PenilaianSkripsi@close');

Route::get('/dosen/sempro/pengajuan', 'dosen/PengajuanSempro@index');
Route::get('/dosen/sempro/revisi', 'dosen/RevisiSempro@index');
Route::get('/dosen/sempro/revisi/{id}', 'dosen/RevisiSempro@detail');
Route::post('/dosen/sempro/revisi/{id}/terima', 'dosen/RevisiSempro@terima');
Route::post('/dosen/sempro/revisi/{id}/tolak', 'dosen/RevisiSempro@tolak');
Route::get('/dosen/skripsi/revisi', 'dosen/RevisiSkripsi@index');
Route::get('/dosen/skripsi/revisi/{id}', 'dosen/RevisiSkripsi@detail');
Route::post('/dosen/skripsi/revisi/{id}/terima', 'dosen/RevisiSkripsi@terima');
Route::post('/dosen/skripsi/revisi/{id}/tolak', 'dosen/RevisiSkripsi@tolak');
Route::get('/dosen/sempro/pengajuan/{id}', 'dosen/PengajuanSempro@detail');
Route::post('/dosen/sempro/pengajuan/{id}/setujui', 'dosen/PengajuanSempro@approve');
Route::post('/dosen/sempro/pengajuan/{id}/tolak', 'dosen/PengajuanSempro@reject');

Route::group('/dosen/skripsi/pengajuan', function () {
    Route::get('/', 'dosen/PengajuanSkripsi@index');
    Route::get('/{id}', 'dosen/PengajuanSkripsi@detail');
    Route::post('/{id}/setujui', 'dosen/PengajuanSkripsi@approve');
    Route::post('/{id}/tolak', 'dosen/PengajuanSkripsi@reject');
});

Route::get('/dosen/mahasiswa-bimbingan', 'dosen/MahasiswaBimbingan@index');
Route::get('/dosen/sempro/bimbingan', 'dosen/BimbinganSempro@index');
Route::get('/dosen/sempro/bimbingan/create', 'dosen/BimbinganSempro@create');
Route::post('/dosen/sempro/bimbingan/store', 'dosen/BimbinganSempro@store');
Route::get('/dosen/sempro/bimbingan/{id}/edit', 'dosen/BimbinganSempro@edit');
Route::post('/dosen/sempro/bimbingan/{id}/update', 'dosen/BimbinganSempro@update');
Route::get('/dosen/sempro/bimbingan/{id}', 'dosen/BimbinganSempro@detail');
Route::post('/dosen/sempro/bimbingan/{id}/delete', 'dosen/BimbinganSempro@delete');
Route::post('/dosen/sempro/bimbingan/{id}/terima', 'dosen/BimbinganSempro@accept');
Route::post('/dosen/sempro/bimbingan/{id}/tolak', 'dosen/BimbinganSempro@reject');
Route::get('/dosen/skripsi/bimbingan', 'dosen/BimbinganSkripsi@index');
Route::get('/dosen/skripsi/bimbingan/create', 'dosen/BimbinganSkripsi@create');
Route::post('/dosen/skripsi/bimbingan/store', 'dosen/BimbinganSkripsi@store');
Route::get('/dosen/skripsi/bimbingan/{id}/edit', 'dosen/BimbinganSkripsi@edit');
Route::post('/dosen/skripsi/bimbingan/{id}/update', 'dosen/BimbinganSkripsi@update');
Route::get('/dosen/skripsi/bimbingan/{id}', 'dosen/BimbinganSkripsi@detail');
Route::post('/dosen/skripsi/bimbingan/{id}/delete', 'dosen/BimbinganSkripsi@delete');
Route::post('/dosen/skripsi/bimbingan/{id}/terima', 'dosen/BimbinganSkripsi@accept');
Route::post('/dosen/skripsi/bimbingan/{id}/tolak', 'dosen/BimbinganSkripsi@reject');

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
    Route::get('/', 'admin/TopikDosen@index');
    Route::get('/create', 'admin/TopikDosen@create');
    Route::post('/store', 'admin/TopikDosen@store');

    Route::get('/{id}', 'admin/TopikDosen@detail');
    Route::get('/{id}/detail', 'admin/TopikDosen@detail');

    Route::get('/{id}/edit', 'admin/TopikDosen@edit');
    Route::post('/{id}/update', 'admin/TopikDosen@update');
    Route::post('/{id}/delete', 'admin/TopikDosen@delete'); 
});

// ----------------------------------------------------------------------------
// 5. Modul Admin: Manajemen Akun Dosen (/admin/dosen)
// ----------------------------------------------------------------------------
Route::group('/admin/dosen', function () {
    Route::get('/', 'admin/Dosen@index');
    Route::get('/create', 'admin/Dosen@create');
    Route::post('/store', 'admin/Dosen@store');
    Route::post('/import', 'admin/Dosen@importCsv');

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
    Route::post('/import', 'admin/Mahasiswa@importCsv');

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
    Route::post('/{id}/anggota/add', 'admin/PengajuanJudul@addMember');
    Route::post('/{id}/anggota/remove', 'admin/PengajuanJudul@removeMember');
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

// Modul Admin: Manajemen Lokasi (/admin/lokasi)
Route::group('/admin/lokasi', function () {
    Route::get('/', 'admin/Lokasi@index');
    Route::get('/create', 'admin/Lokasi@create');
    Route::post('/store', 'admin/Lokasi@store');

    Route::get('/{id}', 'admin/Lokasi@detail');
    Route::get('/{id}/detail', 'admin/Lokasi@detail');

    Route::get('/{id}/edit', 'admin/Lokasi@edit');
    Route::post('/{id}/update', 'admin/Lokasi@update');
    Route::post('/{id}/delete', 'admin/Lokasi@delete');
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
Route::group('/admin/sempro/pendaftaran', function () {
    Route::get('/', 'admin/PendaftaranSempro@index');
    Route::get('/create', 'admin/PendaftaranSempro@create');
    Route::post('/store', 'admin/PendaftaranSempro@store');
    Route::get('/{id}/edit', 'admin/PendaftaranSempro@edit');
    Route::post('/{id}/update', 'admin/PendaftaranSempro@update');
    Route::post('/{id}/delete', 'admin/PendaftaranSempro@delete');
    Route::get('/{id}/detail', 'admin/PendaftaranSempro@detail');
    Route::get('/{id}', 'admin/PendaftaranSempro@detail');
});

Route::group('/admin/sempro/penjadwalan', function () {
    Route::get('/', 'admin/PenjadwalanSempro@index');
    Route::post('/store', 'admin/PenjadwalanSempro@store');
    Route::get('/{id}/edit', 'admin/PenjadwalanSempro@edit');
    Route::post('/{id}/update', 'admin/PenjadwalanSempro@update');
    Route::post('/{id}/delete', 'admin/PenjadwalanSempro@delete');
    Route::get('/{id}/detail', 'admin/PenjadwalanSempro@detail');
    Route::get('/{id}', 'admin/PenjadwalanSempro@detail');
});

Route::group('/admin/sempro/penilaian', function () {
    Route::get('/', 'admin/PenilaianSempro@index');
    Route::get('/export', 'admin/PenilaianSempro@export');
    Route::get('/create', 'admin/PenilaianSempro@create');
    Route::post('/store', 'admin/PenilaianSempro@store');
    Route::get('/{id}/edit', 'admin/PenilaianSempro@edit');
    Route::post('/{id}/update', 'admin/PenilaianSempro@update');
    Route::post('/{id}/delete', 'admin/PenilaianSempro@delete');
    Route::get('/{id}/detail', 'admin/PenilaianSempro@detail');
    Route::get('/{id}', 'admin/PenilaianSempro@detail');
});


Route::group('/admin/sempro/revisi', function () {
    Route::get('/', 'admin/RevisiSempro@index');
    Route::get('/create', 'admin/RevisiSempro@create');
    Route::post('/store', 'admin/RevisiSempro@store');
    Route::get('/{id}/edit', 'admin/RevisiSempro@edit');
    Route::post('/{id}/update', 'admin/RevisiSempro@update');
    Route::post('/{id}/delete', 'admin/RevisiSempro@delete');
    Route::get('/{id}/detail', 'admin/RevisiSempro@detail');
    Route::get('/{id}', 'admin/RevisiSempro@detail');
});

Route::get('/revisi-skripsi', 'admin/RevisiSkripsi@legacyRedirect');
Route::group('/admin/skripsi/revisi', function () {
    Route::get('/', 'admin/RevisiSkripsi@index');
    Route::get('/create', 'admin/RevisiSkripsi@create');
    Route::post('/store', 'admin/RevisiSkripsi@store');
    Route::get('/{id}/edit', 'admin/RevisiSkripsi@edit');
    Route::post('/{id}/update', 'admin/RevisiSkripsi@update');
    Route::post('/{id}/delete', 'admin/RevisiSkripsi@delete');
    Route::get('/{id}/detail', 'admin/RevisiSkripsi@detail');
    Route::get('/{id}', 'admin/RevisiSkripsi@detail');
});

Route::redirect('/verifikasi', '/admin/verifikasi');
Route::group('/admin/verifikasi', function () {
    Route::get('/', 'admin/VerifikasiBerkas@index');
    Route::get('/create', 'admin/VerifikasiBerkas@create');
    Route::post('/store', 'admin/VerifikasiBerkas@store');
    Route::get('/{id}/detail', 'admin/VerifikasiBerkas@detail');
    Route::get('/{id}/edit', 'admin/VerifikasiBerkas@edit');
    Route::post('/{id}/update', 'admin/VerifikasiBerkas@update');
    Route::post('/{id}/delete', 'admin/VerifikasiBerkas@delete');
    Route::post('/{id}/verifikasi-sertifikat', 'admin/VerifikasiBerkas@verifySertifikat');
    Route::get('/{id}', 'admin/VerifikasiBerkas@detail');
});

Route::group('/admin/skripsi/pendaftaran', function () {
    Route::get('/', 'admin/PendaftaranSkripsi@index');
    Route::get('/create', 'admin/PendaftaranSkripsi@create');
    Route::post('/store', 'admin/PendaftaranSkripsi@store');
    Route::get('/{id}/edit', 'admin/PendaftaranSkripsi@edit');
    Route::post('/{id}/update', 'admin/PendaftaranSkripsi@update');
    Route::post('/{id}/delete', 'admin/PendaftaranSkripsi@delete');
    Route::get('/{id}/detail', 'admin/PendaftaranSkripsi@detail');
    Route::get('/{id}', 'admin/PendaftaranSkripsi@detail');
});

Route::group('/admin/skripsi/penjadwalan', function () {
    Route::get('/', 'admin/PenjadwalanSkripsi@index');
    Route::post('/store', 'admin/PenjadwalanSkripsi@store');
    Route::get('/{id}/edit', 'admin/PenjadwalanSkripsi@edit');
    Route::post('/{id}/update', 'admin/PenjadwalanSkripsi@update');
    Route::post('/{id}/delete', 'admin/PenjadwalanSkripsi@delete');
    Route::get('/{id}/detail', 'admin/PenjadwalanSkripsi@detail');
    Route::get('/{id}', 'admin/PenjadwalanSkripsi@detail');
});

Route::group('/admin/skripsi/penilaian', function () {
    Route::get('/', 'admin/PenilaianSkripsi@index');
    Route::get('/export', 'admin/PenilaianSkripsi@export');
    Route::get('/create', 'admin/PenilaianSkripsi@create');
    Route::post('/store', 'admin/PenilaianSkripsi@store');
    Route::get('/{id}/edit', 'admin/PenilaianSkripsi@edit');
    Route::post('/{id}/update', 'admin/PenilaianSkripsi@update');
    Route::post('/{id}/delete', 'admin/PenilaianSkripsi@delete');
    Route::get('/{id}/detail', 'admin/PenilaianSkripsi@detail');
    Route::get('/{id}', 'admin/PenilaianSkripsi@detail');
});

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




