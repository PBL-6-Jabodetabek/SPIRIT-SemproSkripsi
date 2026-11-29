import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { ADMIN_GET_PATHS, ADMIN_POST_PATHS, USERS } from '../../fixtures/users';

test.describe('E2E-DSN — RBAC, IDOR, & Profil (sesi dosen)', () => {
  test('E2E-DSN-001: dosen dapat membuka /profil sendiri (HTTP 200)', async ({ page }) => {
    const response = await page.goto('/profil');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/profil$/);
    await expectNoServerLeak(page);
  });

  for (const path of ADMIN_GET_PATHS) {
    test(`E2E-DSN-002 [GET ${path}]: ditolak (403 Forbidden) untuk dosen`, async ({ page }) => {
      const response = await page.goto(path);
      expect(response?.status()).toBe(403);
      await expectNoServerLeak(page);
    });
  }

  for (const path of ADMIN_POST_PATHS) {
    test(`E2E-DSN-003 [POST ${path}]: eskalasi vertikal ditolak (403 Forbidden) untuk dosen`, async ({
      request,
    }) => {
      const response = await request.post(path, {
        form: { nama: 'Percobaan Eskalasi Hak Akses' },
        maxRedirects: 0,
      });
      expect(response.status()).toBe(403);
    });
  }

  test('E2E-DSN-004: pencegahan IDOR pada /profil/edit/{id} — tetap menampilkan profil sesi dosen sendiri', async ({
    page,
  }) => {
    const response = await page.goto('/profil/edit/00000000-0000-0000-0000-000000000000');
    expect(response?.status()).toBe(200);
    await expect(page.locator('input[name="email"]')).toHaveValue(USERS.dosen.email);
    await expectNoServerLeak(page);
  });

  test('E2E-DSN-005: akses lintas role POST konfirmasi hasil skripsi & verifikasi sertifikat ditolak (403 Forbidden) untuk dosen', async ({
    request,
  }) => {
    const resKonfirmasi = await request.post('/mahasiswa/skripsi/hasil/konfirmasi', {
      form: { action_type: 'terima', ta_id: '00000000-0000-0000-0000-000000000000' },
      maxRedirects: 0,
    });
    expect(resKonfirmasi.status()).toBe(403);

    const resVerif = await request.post('/admin/skripsi/pendaftaran/00000000-0000-4000-8000-000000000000/verifikasi-sertifikat', {
      form: { status: 'valid' },
      maxRedirects: 0,
    });
    expect(resVerif.status()).toBe(403);
  });
});
