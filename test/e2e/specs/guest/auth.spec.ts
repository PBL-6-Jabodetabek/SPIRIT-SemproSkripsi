import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { USERS, Role } from '../../fixtures/users';
import { LoginPage, logout } from '../../fixtures/pages';

test.describe('E2E-AUTH — Autentikasi & RBAC Guest', () => {
  test('E2E-AUTH-001: halaman login dapat diakses dan menampilkan form', async ({ page }) => {
    const login = new LoginPage(page);
    await login.goto();
    await login.expectOnLogin();
    await expectNoServerLeak(page);
  });

  for (const role of Object.keys(USERS) as Role[]) {
    test(`E2E-AUTH-002 [${role}]: login valid diarahkan ke /dashboard`, async ({ page }) => {
      const login = new LoginPage(page);
      await login.goto();
      await login.login(USERS[role].email, USERS[role].password);
      await expect(page).toHaveURL(/\/dashboard$/);
      await expectNoServerLeak(page);
    });
  }

  test('E2E-AUTH-003: password salah tetap di /login dan menampilkan pesan error', async ({ page }) => {
    const login = new LoginPage(page);
    await login.goto();
    await login.login(USERS.admin.email, 'password-salah');
    await login.expectOnLogin();
    await login.expectErrorMessage(/salah|tidak valid|gagal|terlalu banyak/i);
    await expectNoServerLeak(page);
  });

  test('E2E-AUTH-004: email tidak terdaftar ditolak', async ({ page }) => {
    const login = new LoginPage(page);
    await login.goto();
    await login.login('tidak.ada@spirit.ac.id', 'apapun#123');
    await login.expectOnLogin();
    await login.expectErrorMessage(/salah|tidak valid|gagal|terlalu banyak/i);
    await expectNoServerLeak(page);
  });

  test('E2E-AUTH-005: akses /dashboard tanpa login diarahkan ke /login', async ({ page }) => {
    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/login$/);
    await expectNoServerLeak(page);
  });

  test('E2E-AUTH-006: akses halaman terproteksi Sempro & Skripsi tanpa login diarahkan ke /login', async ({ page }) => {
    const protectedPaths = [
      '/admin/dosen',
      '/admin/mahasiswa',
      '/admin/prodi',
      '/admin/tahun-akademik',
      '/admin/dosen/topik',
      '/admin/rubrik',
      '/admin/pengajuan-judul',
      '/admin/jejak-audit',
      '/admin/sempro/bimbingan',
      '/admin/sempro/pendaftaran',
      '/admin/sempro/penilaian',
      '/admin/sempro/revisi',
      '/admin/skripsi/bimbingan',
      '/admin/skripsi/pendaftaran',
      '/admin/skripsi/penilaian',
      '/admin/skripsi/revisi',
      '/admin/verifikasi',
      '/dosen/mahasiswa-bimbingan',
      '/dosen/skripsi/pengajuan',
      '/dosen/sempro/revisi',
      '/dosen/skripsi/revisi',
      '/mahasiswa/skripsi/pendaftaran',
      '/mahasiswa/sempro/revisi',
      '/mahasiswa/skripsi/revisi',
      '/mahasiswa/skripsi/hasil',
    ];
    for (const path of protectedPaths) {
      await page.goto(path);
      await expect(page).toHaveURL(/\/login$/);
      await expectNoServerLeak(page);
    }
  });

  test('E2E-AUTH-007: logout menghancurkan sesi dan kembali ke /login', async ({ page }) => {
    const login = new LoginPage(page);
    await login.goto();
    await login.login(USERS.admin.email, USERS.admin.password);
    await expect(page).toHaveURL(/\/dashboard$/);

    await logout(page);
    await expect(page).toHaveURL(/\/login$/);
    await expectNoServerLeak(page);

    await page.goto('/dashboard');
    await expect(page).toHaveURL(/\/login$/);
    await expectNoServerLeak(page);
  });

  test('E2E-AUTH-008: halaman /forbidden dapat dimuat bersih tanpa kebocoran error server', async ({ page }) => {
    const response = await page.goto('/forbidden');
    expect([200, 403]).toContain(response?.status());
    await expectNoServerLeak(page);
  });
});
