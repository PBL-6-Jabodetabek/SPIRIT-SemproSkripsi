<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/TestBootstrap.php';

/**
 * Kumpulan Test Case Backend: Kategori 3 — Mahasiswa Biodata View and Edit
 * Mengacu pada dokumen spesifikasi: test/unit-test/docs/TC_Mahasiswa_Biodata.md
 */
function getMahasiswaBiodataTestCases(): array
{
    return [
        [
            'id'       => 'TC-MHS-BIO-001',
            'group'    => 'mahasiswa-biodata',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Akses halaman biodata mahasiswa tanpa login diarahkan ke /login',
            'target'   => 'Profile::__construct()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $res = TestRuntime::run(function () {
                    new Profile();
                });

                BackendTestCase::assertEquals('/login', $res->redirectUrl);
                BackendTestCase::assertEquals('Silakan login terlebih dahulu.', Auth::pullFlash('login_error'));
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-002',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Melihat biodata lengkap mahasiswa aktif beserta informasi prodi',
            'target'   => 'ProfileModel::getProfile(), Profile::index(), Profile::edit()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $user = BackendTestCase::loginAs('mahasiswa');

                $model   = new ProfileModel();
                $profile = $model->getProfile($user['id']);

                BackendTestCase::assertTrue($profile !== null);
                BackendTestCase::assertEquals('mahasiswa', $profile['role']);
                BackendTestCase::assertEquals('2207411001', $profile['nim']);
                BackendTestCase::assertEquals('Ahmad Fauzi', $profile['nama_lengkap']);
                BackendTestCase::assertEquals('TI-6A', $profile['kelas']);
                BackendTestCase::assertEquals('2022', $profile['angkatan']);
                BackendTestCase::assertEquals('Sulaiman', $profile['nama_ortu']);
                BackendTestCase::assertEquals('081298765432', $profile['no_telp_ortu']);
                BackendTestCase::assertEquals('Teknik Informatika', $profile['nama_prodi']);

                $resIndex = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->index();
                });
                BackendTestCase::assertEquals(200, $resIndex->statusCode);
                BackendTestCase::assertContainsString('Ahmad Fauzi', $resIndex->body);
                BackendTestCase::assertContainsString('2207411001', $resIndex->body);
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-003',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Boundary',
            'priority' => 'P2',
            'title'    => 'Melihat biodata mahasiswa yang belum memiliki baris di tabel mahasiswa (Fallback)',
            'target'   => 'ProfileModel::getProfile() [unlinked mahasiswa fallback]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $unlinkedUid = '22222222-2222-4222-8222-222222222209';

                $model   = new ProfileModel();
                $profile = $model->getProfile($unlinkedUid);

                BackendTestCase::assertTrue($profile !== null);
                BackendTestCase::assertEquals(null, $profile['mahasiswa_id']);
                BackendTestCase::assertEquals('Mahasiswa', $profile['nama_lengkap']);
                BackendTestCase::assertEquals('', $profile['nim']);
                BackendTestCase::assertEquals('-', $profile['nama_prodi']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-004',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'ProfileModel::getProfile() mengembalikan null jika UUID tidak valid atau user dihapus',
            'target'   => 'ProfileModel::getProfile(), Profile::index()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $model = new ProfileModel();

                BackendTestCase::assertEquals(null, $model->getProfile('bukan-uuid'));
                BackendTestCase::assertEquals(null, $model->getProfile('22222222-2222-4222-8222-222222222207'));

                $_SESSION['auth'] = [
                    'id'    => '22222222-2222-4222-8222-222222222207',
                    'email' => 'deleted@spirit.ac.id',
                    'role'  => 'mahasiswa',
                ];
                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->index();
                });
                BackendTestCase::assertEquals('/login', $res->redirectUrl);
                BackendTestCase::assertContainsString('login', $res->redirectUrl);
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-005',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Memperbarui biodata mahasiswa (NIM, nama, kelas, angkatan, ortu, email) tanpa ubah password',
            'target'   => 'Profile::update(), ProfileModel::updateProfile()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $user = BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'from_page'             => 'edit',
                    'email'                 => 'ahmad.fauzi@spirit.ac.id',
                    'password'              => '',
                    'password_confirmation' => '',
                    'nama_lengkap'          => 'Ahmad Fauzi Pratama',
                    'nim'                   => '2207411099',
                    'kelas'                 => 'TI-6B',
                    'angkatan'              => '2022',
                    'nama_ortu'             => 'H. Sulaiman',
                    'no_telp_ortu'          => '081200001111',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil', $res->redirectUrl);
                BackendTestCase::assertEquals('Profil berhasil diperbarui.', Auth::pullFlash('success'));

                $model   = new ProfileModel();
                $updated = $model->getProfile($user['id']);
                BackendTestCase::assertEquals('Ahmad Fauzi Pratama', $updated['nama_lengkap']);
                BackendTestCase::assertEquals('2207411001', $updated['nim'], 'NIM bersifat read-only dan tidak boleh berubah lewat profil mandiri');
                BackendTestCase::assertEquals('TI-6A', $updated['kelas'], 'Kelas bersifat read-only pada profil mandiri');
                BackendTestCase::assertEquals('H. Sulaiman', $updated['nama_ortu']);
                BackendTestCase::assertEquals('081200001111', $updated['no_telp_ortu']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-006',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Positif',
            'priority' => 'P0',
            'title'    => 'Memperbarui biodata mahasiswa sekaligus mengganti password baru (>= 6 karakter)',
            'target'   => 'Profile::update(), ProfileModel::updateProfile()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'from_page'             => 'edit',
                    'email'                 => 'mahasiswa@spirit.ac.id',
                    'password'              => 'mhsPass6!',
                    'password_confirmation' => 'mhsPass6!',
                    'nama_lengkap'          => 'Ahmad Fauzi',
                    'nim'                   => '2207411001',
                    'kelas'                 => 'TI-6A',
                    'angkatan'              => '2022',
                    'nama_ortu'             => 'Sulaiman',
                    'no_telp_ortu'          => '081298765432',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil', $res->redirectUrl);
                $loginModel = new LoginModel();
                $userRow    = $loginModel->findActiveUserByEmail('mahasiswa@spirit.ac.id');
                BackendTestCase::assertTrue(password_verify('mhsPass6!', $userRow['password_hash']));
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-007',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Positif',
            'priority' => 'P1',
            'title'    => 'Sinkronisasi otomatis $_SESSION["auth"]["email"] setelah mahasiswa mengubah email',
            'target'   => 'Profile::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'from_page'             => 'edit',
                    'email'                 => 'mahasiswa.baru@spirit.ac.id',
                    'password'              => '',
                    'password_confirmation' => '',
                    'nama_lengkap'          => 'Ahmad Fauzi',
                    'nim'                   => '2207411001',
                    'kelas'                 => 'TI-6A',
                    'angkatan'              => '2022',
                    'nama_ortu'             => 'Sulaiman',
                    'no_telp_ortu'          => '081298765432',
                ];

                TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('mahasiswa.baru@spirit.ac.id', Auth::user()['email'] ?? null);
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-008',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal memperbarui biodata mahasiswa jika field wajib dikosongkan',
            'target'   => 'Profile::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'from_page'             => 'edit',
                    'email'                 => '',
                    'nama_lengkap'          => '',
                    'password'              => 'RahasiaLama!',
                    'password_confirmation' => 'RahasiaLama!',
                    'current_password'      => 'PasswordSaatIni!',
                    'nim'                   => '',
                    'kelas'                 => '',
                    'angkatan'              => '',
                    'nama_ortu'             => '',
                    'no_telp_ortu'          => '',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil/edit', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                $old    = json_decode((string)Auth::pullFlash('old'), true) ?: [];

                BackendTestCase::assertInArray('Email wajib diisi.', $errors);
                BackendTestCase::assertInArray('Nama lengkap wajib diisi.', $errors);
                BackendTestCase::assertInArray('Nama orang tua wajib diisi.', $errors);
                BackendTestCase::assertInArray('Nomor telepon orang tua wajib diisi.', $errors);
                BackendTestCase::assertFalse(array_key_exists('password', $old), 'Password tidak boleh masuk flash old');
                BackendTestCase::assertFalse(array_key_exists('password_confirmation', $old), 'Password confirmation tidak boleh masuk flash old');
                BackendTestCase::assertFalse(array_key_exists('current_password', $old), 'Current password tidak boleh masuk flash old');
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-009',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'Imutabilitas NIM mahasiswa saat mengirimkan NIM milik mahasiswa lain di Profile::update()',
            'target'   => 'Profile::update(), ProfileModel::updateProfile()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $user = BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'from_page'    => 'edit',
                    'email'        => 'mahasiswa@spirit.ac.id',
                    'nama_lengkap' => 'Ahmad Fauzi',
                    'nim'          => '2207421002', // Milik Dewi Lestari — harus diabaikan
                    'nama_ortu'    => 'Sulaiman',
                    'no_telp_ortu' => '081298765432',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil', $res->redirectUrl);
                $updated = (new ProfileModel())->getProfile($user['id']);
                BackendTestCase::assertEquals('2207411001', $updated['nim']);
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-010',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Negatif',
            'priority' => 'P0',
            'title'    => 'Gagal memperbarui biodata mahasiswa jika Email sudah digunakan akun lain',
            'target'   => 'ProfileModel::isEmailExists(), Profile::update()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'from_page'    => 'edit',
                    'email'        => 'ADMIN@SPIRIT.AC.ID',
                    'nama_lengkap' => 'Ahmad Fauzi',
                    'nim'          => '2207411001',
                    'kelas'        => 'TI-6A',
                    'angkatan'     => '2022',
                    'nama_ortu'    => 'Sulaiman',
                    'no_telp_ortu' => '081298765432',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil/edit', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Email sudah digunakan oleh akun lain.', $errors);
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-011',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Gagal memperbarui biodata mahasiswa jika panjang karakter melebihi batas maksimum',
            'target'   => 'Profile::update() [max-length checks]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'from_page'    => 'edit',
                    'email'        => 'mahasiswa@spirit.ac.id',
                    'nama_lengkap' => str_repeat('N', 151),
                    'nim'          => str_repeat('1', 21),
                    'kelas'        => str_repeat('K', 21),
                    'angkatan'     => str_repeat('A', 21),
                    'nama_ortu'    => str_repeat('O', 151),
                    'no_telp_ortu' => str_repeat('8', 21),
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil/edit', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];

                BackendTestCase::assertInArray('Nama lengkap maksimal 150 karakter.', $errors);
                BackendTestCase::assertInArray('Nama orang tua maksimal 150 karakter.', $errors);
                BackendTestCase::assertInArray('Nomor telepon orang tua maksimal 20 karakter.', $errors);
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-012',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Negatif',
            'priority' => 'P1',
            'title'    => 'Gagal memperbarui password mahasiswa jika password < 6 karakter atau konfirmasi tidak cocok',
            'target'   => 'Profile::update() [password validation]',
            'run'      => function (): void {
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'from_page'             => 'edit',
                    'email'                 => 'mahasiswa@spirit.ac.id',
                    'password'              => '12345',
                    'password_confirmation' => '54321',
                    'nama_lengkap'          => 'Ahmad Fauzi',
                    'nim'                   => '2207411001',
                    'kelas'                 => 'TI-6A',
                    'angkatan'              => '2022',
                    'nama_ortu'             => 'Sulaiman',
                    'no_telp_ortu'          => '081298765432',
                ];

                $res = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil/edit', $res->redirectUrl);
                $errors = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray('Password baru minimal terdiri dari 6 karakter.', $errors);
                BackendTestCase::assertInArray('Konfirmasi password baru tidak cocok.', $errors);
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-013',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Boundary',
            'priority' => 'P1',
            'title'    => 'Pengujian celah validasi password_confirmation kosong saat password baru diisi (dan sebaliknya)',
            'target'   => 'Profile::update() [controllers/Profile.php#L119-L131]',
            'run'      => function (): void {
                // Sub-skenario A: password diisi, password_confirmation dikosongkan
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'from_page'             => 'edit',
                    'email'                 => 'mahasiswa@spirit.ac.id',
                    'password'              => 'passwordBaruTanpaKonfirmasi',
                    'password_confirmation' => '', // Dikosongkan!
                    'nama_lengkap'          => 'Ahmad Fauzi',
                    'nim'                   => '2207411001',
                    'kelas'                 => 'TI-6A',
                    'angkatan'              => '2022',
                    'nama_ortu'             => 'Sulaiman',
                    'no_telp_ortu'          => '081298765432',
                ];

                $resA = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil/edit', $resA->redirectUrl);
                $errorsA = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                $hasEmptyConfirmError = in_array('Konfirmasi password baru wajib diisi.', $errorsA, true)
                    || in_array('Konfirmasi password baru tidak cocok.', $errorsA, true);
                BackendTestCase::assertTrue(
                    $hasEmptyConfirmError,
                    'Harus menolak password_confirmation kosong saat password diisi. Errors aktual: ' . json_encode($errorsA)
                );

                // Sub-skenario B: password dikosongkan, password_confirmation diisi
                BackendTestCase::resetState();
                BackendTestCase::loginAs('mahasiswa');

                $_POST = [
                    'from_page'             => 'edit',
                    'email'                 => 'mahasiswa@spirit.ac.id',
                    'password'              => '', // Dikosongkan!
                    'password_confirmation' => 'konfirmasiTanpaPasswordBaru',
                    'nama_lengkap'          => 'Ahmad Fauzi',
                    'nim'                   => '2207411001',
                    'kelas'                 => 'TI-6A',
                    'angkatan'              => '2022',
                    'nama_ortu'             => 'Sulaiman',
                    'no_telp_ortu'          => '081298765432',
                ];

                $resB = TestRuntime::run(function () {
                    $ctrl = new Profile();
                    $ctrl->update();
                });

                BackendTestCase::assertEquals('/profil/edit', $resB->redirectUrl);
                $errorsB = json_decode((string)Auth::pullFlash('errors'), true) ?: [];
                BackendTestCase::assertInArray(
                    'Password baru wajib diisi jika konfirmasi password diisi.',
                    $errorsB,
                    'Harus menolak password kosong saat password_confirmation diisi'
                );
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-014',
            'group'    => 'mahasiswa-biodata',
            'category' => 'RBAC',
            'priority' => 'P0',
            'title'    => 'Proteksi kepemilikan biodata (Anti-IDOR) dan imutabilitas prodi_id oleh mahasiswa',
            'target'   => 'Profile::update(), ProfileModel::updateProfile()',
            'run'      => function (): void {
                BackendTestCase::resetState();
                $userMhs1 = BackendTestCase::loginAs('mahasiswa');
                $idMhs2User = '22222222-2222-4222-8222-222222222205';

                $_POST = [
                    'from_page'    => 'edit',
                    'email'        => 'mahasiswa@spirit.ac.id',
                    'nama_lengkap' => 'Ahmad Fauzi',
                    'nim'          => '2207411001',
                    'kelas'        => 'TI-6A',
                    'angkatan'     => '2022',
                    'nama_ortu'    => 'Sulaiman',
                    'no_telp_ortu' => '081298765432',
                    'prodi_id'     => '11111111-1111-4111-8111-111111111105', // Mencoba injeksi prodi TKJ
                ];

                TestRuntime::run(function () use ($idMhs2User) {
                    $ctrl = new Profile();
                    $ctrl->update($idMhs2User);
                });

                $model = new ProfileModel();
                $mhs1  = $model->getProfile($userMhs1['id']);
                $mhs2  = $model->getProfile($idMhs2User);

                BackendTestCase::assertEquals('Dewi Lestari', $mhs2['nama_lengkap'], 'Biodata Mahasiswa 2 tidak boleh berubah (Anti-IDOR)');
                BackendTestCase::assertEquals('11111111-1111-4111-8111-111111111101', $mhs1['prodi_id'], 'prodi_id mahasiswa tidak boleh berubah melalui form profil');
            },
        ],
        [
            'id'       => 'TC-MHS-BIO-015',
            'group'    => 'mahasiswa-biodata',
            'category' => 'Keamanan',
            'priority' => 'P0',
            'title'    => 'Menghapus presigned URL S3 ephemeral (url / X-Amz-Signature) sebelum menyimpan mahasiswa.sertifikat',
            'target'   => 'Profile::update(), ProfileModel::updateProfile()',
            'run'      => function (): void {
                global $conn;
                BackendTestCase::resetState();
                $user = BackendTestCase::loginAs('mahasiswa');
                $mhsId = '55555555-5555-4555-8555-555555555501';

                // 1) Model langsung: updateProfile() harus membuang key ephemeral 'url' dari payload sertifikat
                $model = new ProfileModel();
                $ok = $model->updateProfile($user['id'], [
                    'email'        => 'mahasiswa@spirit.ac.id',
                    'password'     => '',
                    'nama_lengkap' => 'Ahmad Fauzi',
                    'alamat'       => 'Jl. Margonda Raya No. 100, Depok',
                    'no_telp'      => '081234567890',
                    'nama_ortu'    => 'Sulaiman',
                    'no_telp_ortu' => '081298765432',
                    'sertifikat'   => [
                        [
                            'key'         => 'mahasiswa/sertifikat/clean.pdf',
                            'name'        => 'clean.pdf',
                            'size'        => 20480,
                            'mime'        => 'application/pdf',
                            'status'      => 'pending',
                            'uploaded_at' => '2026-12-10 09:00:00',
                            'url'         => 'https://s3.example.test/bucket/mahasiswa/sertifikat/clean.pdf?X-Amz-Signature=secret123',
                        ],
                    ],
                ]);
                BackendTestCase::assertTrue($ok);

                $rawModelJson = (string) ($conn->tables['mahasiswa'][$mhsId]['sertifikat'] ?? '');
                BackendTestCase::assertFalse(str_contains($rawModelJson, 'X-Amz-Signature'), 'Presigned query signature tidak boleh tersimpan di DB');
                $decodedModel = json_decode($rawModelJson, true) ?: [];
                BackendTestCase::assertEquals(1, count($decodedModel));
                BackendTestCase::assertEquals('mahasiswa/sertifikat/clean.pdf', $decodedModel[0]['key'] ?? null);
                BackendTestCase::assertEquals('clean.pdf', $decodedModel[0]['name'] ?? null);
                BackendTestCase::assertFalse(array_key_exists('url', $decodedModel[0]), 'Key ephemeral url harus dihapus oleh ProfileModel::updateProfile()');

                // 2) Controller Profile::update(): pertahankan sertifikat eksisting tanpa menyimpan url presigned
                $conn->tables['mahasiswa'][$mhsId]['sertifikat'] = json_encode([
                    [
                        'key'         => 'mahasiswa/sertifikat/existing.pdf',
                        'name'        => 'existing.pdf',
                        'size'        => 12345,
                        'mime'        => 'application/pdf',
                        'status'      => 'valid',
                        'uploaded_at' => '2026-12-09 08:00:00',
                        'url'         => 'https://s3.example.test/bucket/existing.pdf?X-Amz-Signature=ephemeral999',
                    ],
                ]);

                $_POST = [
                    'from_page'    => 'edit',
                    'email'        => 'mahasiswa@spirit.ac.id',
                    'nama_lengkap' => 'Ahmad Fauzi',
                    'nama_ortu'    => 'Sulaiman',
                    'no_telp_ortu' => '081298765432',
                ];

                $res = TestRuntime::run(function () {
                    (new Profile())->update();
                });

                BackendTestCase::assertEquals('/profil', $res->redirectUrl);
                BackendTestCase::assertEquals('Profil berhasil diperbarui.', Auth::pullFlash('success'));

                $rawCtrlJson = (string) ($conn->tables['mahasiswa'][$mhsId]['sertifikat'] ?? '');
                BackendTestCase::assertFalse(str_contains($rawCtrlJson, 'X-Amz-Signature'), 'Controller Profile::update() tidak boleh meneruskan signature S3 ke DB');
                $decodedCtrl = json_decode($rawCtrlJson, true) ?: [];
                BackendTestCase::assertEquals(1, count($decodedCtrl));
                BackendTestCase::assertEquals('mahasiswa/sertifikat/existing.pdf', $decodedCtrl[0]['key'] ?? null);
                BackendTestCase::assertEquals('valid', $decodedCtrl[0]['status'] ?? null);
                BackendTestCase::assertFalse(array_key_exists('url', $decodedCtrl[0]), 'Key ephemeral url tidak boleh tersimpan lewat Profile::update()');
            },
        ],
    ];
}

if (realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    $_SERVER['argv'][] = '--group=mahasiswa-biodata';
    require dirname(__DIR__) . '/run.php';
}
