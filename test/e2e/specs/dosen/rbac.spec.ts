import { test, expect, expectNoServerLeak } from '../../fixtures/test';
import { USERS } from '../../fixtures/users';

const ADMIN_GET_PATHS = [
  '/admin/dosen',
  '/admin/mahasiswa',
  '/admin/prodi',
  '/admin/tahun-akademik',
  '/admin/dosen/topik',
  '/admin/lokasi',
  '/admin/sempro/penjadwalan',
  '/admin/skripsi/penjadwalan',
  '/admin/rubrik',
  '/admin/pengajuan-judul',
  '/admin/sempro/pendaftaran',
  '/admin/sempro/bimbingan',
  '/admin/sempro/penilaian',
  '/admin/hasil-seminar',
  '/admin/sempro/revisi',
  '/admin/skripsi/bimbingan',
  '/admin/skripsi/pendaftaran',
  '/admin/skripsi/penilaian',
  '/admin/skripsi/hasil',
  '/admin/skripsi/revisi',
  '/admin/jejak-audit',
];

const ADMIN_POST_PATHS = [
  '/admin/dosen/store',
  '/admin/mahasiswa/store',
  '/admin/prodi/store',
  '/admin/tahun-akademik/store',
  '/admin/dosen/topik/store',
  '/admin/lokasi/store',
  '/admin/sempro/penjadwalan/store',
  '/admin/skripsi/penjadwalan/store',
  '/admin/rubrik/store',
  '/admin/sempro/penilaian/store',
  '/admin/sempro/revisi/store',
  '/admin/skripsi/pendaftaran/store',
  '/admin/skripsi/penilaian/store',
  '/admin/skripsi/revisi/store',
];

test.describe('E2E-DSN — RBAC, IDOR, & Profil (sesi dosen)', () => {
  test('E2E-DSN-001: dosen dapat membuka /profil sendiri (HTTP 200)', async ({ page }) => {
    const response = await page.goto('/profil');
    expect(response?.status()).toBe(200);
    await expect(page).toHaveURL(/\/profil$/);
    await expectNoServerLeak(page);
  });

  for (const path of ADMIN_GET_PATHS) {
    test(`E2E-DSN-002: akses GET ${path} ditolak (403 Forbidden) untuk dosen`, async ({ page }) => {
      const response = await page.goto(path);
      expect(response?.status()).toBe(403);
      await expectNoServerLeak(page);
    });
  }

  for (const path of ADMIN_POST_PATHS) {
    test(`E2E-DSN-003: eskalasi vertikal POST ${path} ditolak (403 Forbidden) untuk dosen`, async ({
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

  test('E2E-DSN-005: akses lintas role POST /mahasiswa/skripsi/hasil/konfirmasi ditolak (403 Forbidden) untuk dosen', async ({
    request,
  }) => {
    const response = await request.post('/mahasiswa/skripsi/hasil/konfirmasi', {
      form: { action_type: 'terima', ta_id: '00000000-0000-0000-0000-000000000000' },
      maxRedirects: 0,
    });
    expect(response.status()).toBe(403);
  });
});
