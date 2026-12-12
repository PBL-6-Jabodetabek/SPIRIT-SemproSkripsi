import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { ADMIN_GET_PATHS, ADMIN_POST_PATHS, USERS } from '../../fixtures/users';

test.describe('E2E-MHS — RBAC, IDOR, & Profil (sesi mahasiswa)', () => {
  test('E2E-MHS-001: mahasiswa dapat membuka /profil sendiri (HTTP 200)', async ({ page }) => {
    const response = await page.goto('/profil');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/profil$/);
    await expectNoServerLeak(page);
  });

  for (const path of ADMIN_GET_PATHS) {
    test(`E2E-MHS-002 [GET ${path}]: ditolak (403 Forbidden) untuk mahasiswa`, async ({ page }) => {
      const response = await page.goto(path);
      expect(response?.status()).toBe(403);
      await expectNoServerLeak(page);
    });
  }

  for (const path of ADMIN_POST_PATHS) {
    test(`E2E-MHS-003 [POST ${path}]: eskalasi vertikal ditolak (403 Forbidden) untuk mahasiswa`, async ({
      request,
    }) => {
      const response = await request.post(path, {
        form: { nama: 'Percobaan Eskalasi Hak Akses' },
        maxRedirects: 0,
      });
      expect(response.status()).toBe(403);
    });
  }

  test('E2E-MHS-004: pencegahan IDOR pada /profil/edit/{id} — tetap menampilkan profil sesi mahasiswa sendiri', async ({
    page,
  }) => {
    const response = await page.goto('/profil/edit/00000000-0000-0000-0000-000000000000');
    expect(response?.status()).toBe(200);
    await expect(page.locator('input[name="email"]')).toHaveValue(USERS.mahasiswa.email);
    await expectNoServerLeak(page);
  });

  test('E2E-MHS-005: mahasiswa ditolak (403) mengakses halaman khusus dosen & verifikasi sertifikat admin', async ({
    page,
    request,
  }) => {
    for (const dosenPath of [
      '/dosen/topik',
      '/dosen/mahasiswa-bimbingan',
      '/dosen/sempro/bimbingan',
      '/dosen/skripsi/bimbingan',
      '/dosen/sempro/pengajuan',
    ]) {
      const res = await page.goto(dosenPath);
      expect(res?.status(), `GET ${dosenPath} harus ditolak 403 untuk mahasiswa`).toBe(403);
      await expectNoServerLeak(page);
    }

    const resVerif = await request.post('/admin/verifikasi/00000000-0000-4000-8000-000000000000/verifikasi-sertifikat', {
      form: { status: 'valid' },
      maxRedirects: 0,
    });
    expect(resVerif.status()).toBe(403);
  });
});
